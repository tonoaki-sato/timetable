import { requestJson } from './api.js';
import { PIN_RADIUS, computeSnappedPosition } from './snapping.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

function svgEl(tag, attrs = {}, text = null) {
    const node = document.createElementNS(SVG_NS, tag);
    Object.entries(attrs).forEach(([k, v]) => {
        if (v !== null && v !== undefined) {
            node.setAttribute(k, String(v));
        }
    });
    if (text !== null) {
        node.textContent = String(text);
    }
    return node;
}

/**
 * ネイティブSVGベクターキャンバス
 * - DPR整数スナップ・ネイティブwidth/heightズーム
 * - DOMインプレース更新（<g>再利用によりポインタ操作中のDOM破棄を防止）
 * - 磁気吸着ガイド＆重なり自動回避・引き出し線追従・楽観的座標更新
 */
export function initEditorCanvas(state, setStatus) {
    const viewport = document.getElementById('visitor-canvas-viewport');
    const svg = document.getElementById('visitor-editor-svg');
    const layerBase = document.getElementById('layer-base-map');
    const layerGuides = document.getElementById('layer-guides');
    const layerLines = document.getElementById('layer-leader-lines');
    const layerFacilities = document.getElementById('layer-facilities');
    const layerSpots = document.getElementById('layer-spots');
    const zoomReadout = document.getElementById('zoom-readout');
    const coordReadout = document.getElementById('canvas-coord-readout');
    const bannerEl = document.getElementById('canvas-mode-banner');
    const inspSpotCoords = document.getElementById('insp-spot-coords');
    const inspFacCoords = document.getElementById('insp-fac-coords');

    if (!svg || !layerBase || !layerGuides || !layerLines || !layerFacilities || !layerSpots) {
        return;
    }

    let loadedBaseUrl = '';
    let renderedSection = null;
    let dragState = null;

    // インプレース更新用 DOM マップ
    const spotNodes = new Map();
    const facilityNodes = new Map();
    const leaderLineNodes = new Map();
    const labelNodes = new Map();

    const getViewBox = () => state.data.map?.viewbox || { minX: 0, minY: 0, width: 960, height: 330 };

    const computeFitZoom = () => {
        const vb = getViewBox();
        const avail = Math.max(480, (viewport?.clientWidth || 980) - 20);
        return Math.round(Math.min(1.2, Math.max(0.75, avail / vb.width)) * 100) / 100;
    };

    state.zoom = computeFitZoom();

    const applyCanvasSize = () => {
        const vb = getViewBox();
        const dpr = window.devicePixelRatio || 1;
        const targetW = Math.round((vb.width * state.zoom) * dpr) / dpr;
        const targetH = Math.round((vb.height * state.zoom) * dpr) / dpr;
        svg.setAttribute('viewBox', `${vb.minX} ${vb.minY} ${vb.width} ${vb.height}`);
        svg.setAttribute('width', String(targetW));
        svg.setAttribute('height', String(targetH));
        if (zoomReadout) {
            zoomReadout.textContent = `${Math.round(state.zoom * 100)}%`;
        }
    };

    const syncBaseMapLayer = () => {
        const vb = getViewBox();
        const url = state.activeSection === 'south'
            ? state.data.map?.south_base_map_url
            : state.data.map?.north_base_map_url;

        if (!url || url === loadedBaseUrl) {
            return;
        }
        loadedBaseUrl = url;
        layerBase.innerHTML = '';
        layerBase.appendChild(svgEl('image', {
            href: url,
            x: vb.minX,
            y: vb.minY,
            width: vb.width,
            height: vb.height,
            preserveAspectRatio: 'none',
        }));
    };

    const clientToSvgCoords = (clientX, clientY) => {
        const rect = svg.getBoundingClientRect();
        const vb = getViewBox();
        const x = vb.minX + ((clientX - rect.left) / Math.max(1, rect.width)) * vb.width;
        const y = vb.minY + ((clientY - rect.top) / Math.max(1, rect.height)) * vb.height;
        return {
            x: Math.round(x * 100) / 100,
            y: Math.round(y * 100) / 100,
        };
    };

    const clearGuides = () => {
        layerGuides.innerHTML = '';
    };

    const renderGuides = (snapped) => {
        layerGuides.innerHTML = '';
        if (!snapped) {
            return;
        }
        const vb = getViewBox();
        const x0 = Number(vb.minX || 0) + 16;
        const x1 = Number(vb.minX || 0) + Number(vb.width || 960) - 16;
        const y0 = Number(vb.minY || 0) + 12;
        const y1 = Number(vb.minY || 0) + Number(vb.height || 330) - 12;

        if (snapped.guideY !== null) {
            layerGuides.appendChild(svgEl('line', {
                x1: x0,
                y1: snapped.guideY,
                x2: x1,
                y2: snapped.guideY,
                stroke: snapped.displaced ? '#D97706' : '#4F46E5',
                'stroke-width': 1.6,
                'stroke-dasharray': '6 4',
                'stroke-opacity': 0.85,
            }));

            const pillText = snapped.displaced
                ? `${snapped.guideLabel || '横列'}（重なり回避）`
                : (snapped.guideLabel || '水平揃え');
            const pw = Math.max(96, pillText.length * 9.5 + 18);
            const pillX = Math.min(x1 - pw - 4, Math.max(x0 + 4, snapped.x - pw / 2));
            const pillY = snapped.guideY < 60 ? snapped.guideY + 18 : snapped.guideY - 22;

            layerGuides.appendChild(svgEl('rect', {
                x: pillX,
                y: pillY - 11,
                width: pw,
                height: 18,
                rx: 9,
                fill: snapped.displaced ? '#FEF3C7' : '#EEF2FF',
                stroke: snapped.displaced ? '#D97706' : '#4F46E5',
                'stroke-width': 1,
            }));
            layerGuides.appendChild(svgEl('text', {
                x: pillX + pw / 2,
                y: pillY + 1.5,
                'text-anchor': 'middle',
                'font-size': 9.5,
                'font-weight': '800',
                fill: snapped.displaced ? '#92400E' : '#3730A3',
            }, pillText));
        }

        if (snapped.guideX !== null) {
            layerGuides.appendChild(svgEl('line', {
                x1: snapped.guideX,
                y1: y0,
                x2: snapped.guideX,
                y2: y1,
                stroke: '#0D9488',
                'stroke-width': 1.4,
                'stroke-dasharray': '4 3',
                'stroke-opacity': 0.8,
            }));
        }

        if (snapped.displaced && snapped.collidedObstacle) {
            layerGuides.appendChild(svgEl('circle', {
                cx: snapped.collidedObstacle.x,
                cy: snapped.collidedObstacle.y,
                r: PIN_RADIUS + 4,
                fill: 'none',
                stroke: '#F59E0B',
                'stroke-width': 2,
                'stroke-dasharray': '3 2',
            }));
        }
    };

    const applyGrabVisuals = (node, type, active) => {
        if (!node) return;
        const grabRing = node.querySelector('.js-grab-ring');
        const bodyGroup = node.querySelector('.js-pin-body');
        if (grabRing) {
            grabRing.setAttribute('display', active ? 'inline' : 'none');
        }
        if (bodyGroup) {
            bodyGroup.setAttribute('transform', active ? 'scale(1.12)' : 'scale(1)');
        }
        if (active) {
            svg.classList.add('cursor-grabbing');
            if (node.parentNode) {
                node.parentNode.appendChild(node);
            }
        } else {
            svg.classList.remove('cursor-grabbing');
        }
    };

    const createFacilityNode = (facId) => {
        const g = svgEl('g', { 'data-fac-id': facId });
        g.style.touchAction = 'none';

        const selectRect = svgEl('rect', {
            class: 'js-select-ring',
            rx: 7,
            fill: 'none',
            stroke: '#4F46E5',
            'stroke-width': 2.5,
            'stroke-dasharray': '4 2',
            display: 'none',
        });
        const grabRect = svgEl('rect', {
            class: 'js-grab-ring',
            rx: 8,
            fill: 'rgba(79, 70, 229, 0.14)',
            stroke: '#4F46E5',
            'stroke-width': 1.5,
            display: 'none',
        });
        const bodyGroup = svgEl('g', { class: 'js-pin-body' });
        const boxRect = svgEl('rect', {
            class: 'js-fac-box',
            rx: 5,
            stroke: '#FFFFFF',
            'stroke-width': 1.8,
        });
        const txt = svgEl('text', {
            class: 'js-fac-text',
            x: 0,
            y: 4.5,
            'text-anchor': 'middle',
            'font-size': 11.5,
            'font-weight': '800',
            fill: '#FFFFFF',
        });
        bodyGroup.appendChild(boxRect);
        bodyGroup.appendChild(txt);
        g.appendChild(grabRect);
        g.appendChild(selectRect);
        g.appendChild(bodyGroup);

        g.addEventListener('pointerdown', (e) => {
            const fac = (state.data.facilities || []).find((f) => f.id === facId);
            if (!fac) return;

            e.preventDefault();
            e.stopPropagation();

            state.selectedSpotId = null;
            state.selectedFacilityId = fac.id;
            state.notify('selection');

            if (!state.canEdit) {
                return;
            }
            const pt = clientToSvgCoords(e.clientX, e.clientY);
            dragState = {
                type: 'facility',
                id: fac.id,
                pointerId: e.pointerId,
                startMouseX: pt.x,
                startMouseY: pt.y,
                origX: Number(fac.pos_x),
                origY: Number(fac.pos_y),
                curX: Number(fac.pos_x),
                curY: Number(fac.pos_y),
                scale: Number(fac.scale || 1),
                moved: false,
                node: g,
            };

            try {
                svg.setPointerCapture(e.pointerId);
            } catch {
                // キャプチャ未対応ブラウザ時はwindowリスナーで継続
            }
            applyGrabVisuals(g, 'facility', true);
        });

        return g;
    };

    const createSpotNode = (spotId) => {
        const g = svgEl('g', { 'data-spot-id': spotId });
        g.style.touchAction = 'none';

        const grabCircle = svgEl('circle', {
            class: 'js-grab-ring',
            cx: 0,
            cy: 0,
            r: PIN_RADIUS + 6.5,
            fill: 'rgba(79, 70, 229, 0.16)',
            stroke: '#4F46E5',
            'stroke-width': 1.6,
            display: 'none',
        });
        const selectCircle = svgEl('circle', {
            class: 'js-select-ring',
            cx: 0,
            cy: 0,
            r: PIN_RADIUS + 4.2,
            fill: 'none',
            stroke: '#4F46E5',
            'stroke-width': 2.8,
            display: 'none',
        });
        const bodyGroup = svgEl('g', { class: 'js-pin-body' });
        const mainCircle = svgEl('circle', {
            class: 'js-pin-circle',
            cx: 0,
            cy: 0,
            r: PIN_RADIUS,
            stroke: '#FFFFFF',
            'stroke-width': 2.2,
        });
        const txt = svgEl('text', {
            class: 'js-pin-text',
            x: 0,
            y: 4.8,
            'text-anchor': 'middle',
            'font-weight': '800',
            fill: '#FFFFFF',
        });
        bodyGroup.appendChild(mainCircle);
        bodyGroup.appendChild(txt);
        g.appendChild(grabCircle);
        g.appendChild(selectCircle);
        g.appendChild(bodyGroup);

        g.addEventListener('pointerdown', async (e) => {
            const spot = (state.data.spots || []).find((s) => s.id === spotId);
            if (!spot) return;

            e.preventDefault();
            e.stopPropagation();

            if (state.swapMode && state.canEdit) {
                if (!state.swapFirstSpotId) {
                    state.swapFirstSpotId = spot.id;
                    if (bannerEl) {
                        bannerEl.textContent = `入替元 #${spot.pin_number} を選択済み — 入替先のピンをクリックしてください`;
                    }
                    state.notify('swap-select');
                    return;
                }
                if (state.swapFirstSpotId !== spot.id) {
                    const firstId = state.swapFirstSpotId;
                    state.swapFirstSpotId = null;
                    state.swapMode = false;
                    try {
                        setStatus('位置入替中...');
                        const res = await requestJson(state.routes.spotsSwap, 'POST', {
                            first_spot_id: firstId,
                            second_spot_id: spot.id,
                        });
                        state.pushUndo({ type: 'swap', first_spot_id: firstId, second_spot_id: spot.id });
                        state.setData(res.data, 'swap-done');
                        setStatus(res.message || '位置を入れ替えました');
                    } catch (err) {
                        setStatus(err.message, true);
                    }
                }
                return;
            }

            state.selectedFacilityId = null;
            state.selectedSpotId = spot.id;
            state.notify('selection');

            if (!state.canEdit) {
                return;
            }

            const pt = clientToSvgCoords(e.clientX, e.clientY);
            const curPx = Number(spot.pin_x);
            const curPy = Number(spot.pin_y);

            dragState = {
                type: 'spot',
                id: spot.id,
                pointerId: e.pointerId,
                startMouseX: pt.x,
                startMouseY: pt.y,
                origX: curPx,
                origY: curPy,
                curX: curPx,
                curY: curPy,
                moved: false,
                node: g,
            };

            try {
                svg.setPointerCapture(e.pointerId);
            } catch {
                // キャプチャ未対応ブラウザ時はwindowリスナーで継続
            }
            applyGrabVisuals(g, 'spot', true);
        });

        return g;
    };

    const createLabelNode = (spotId) => {
        const lblGroup = svgEl('g', { 'data-label-spot-id': spotId });
        lblGroup.style.touchAction = 'none';

        const rect = svgEl('rect', {
            class: 'js-lbl-rect',
            y: -11,
            height: 22,
            rx: 5,
            fill: '#FFFDF8',
            'stroke-width': 1.3,
        });
        const txt = svgEl('text', {
            class: 'js-lbl-text',
            x: 0,
            y: 4,
            'text-anchor': 'middle',
            'font-size': 10.5,
            'font-weight': '700',
            fill: '#1E293B',
        });
        lblGroup.appendChild(rect);
        lblGroup.appendChild(txt);

        lblGroup.addEventListener('pointerdown', (e) => {
            const spot = (state.data.spots || []).find((s) => s.id === spotId);
            if (!spot || !state.canEdit || spot.label_x === null || spot.label_y === null) {
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            const lx = Number(spot.label_x);
            const ly = Number(spot.label_y);
            const pt = clientToSvgCoords(e.clientX, e.clientY);
            dragState = {
                type: 'label',
                id: spot.id,
                pointerId: e.pointerId,
                startMouseX: pt.x,
                startMouseY: pt.y,
                origX: lx,
                origY: ly,
                curX: lx,
                curY: ly,
                moved: false,
                node: lblGroup,
            };
            try {
                svg.setPointerCapture(e.pointerId);
            } catch {
                // Fallback
            }
        });

        return lblGroup;
    };

    const resetSectionDomMaps = () => {
        layerLines.innerHTML = '';
        layerFacilities.innerHTML = '';
        layerSpots.innerHTML = '';
        clearGuides();
        spotNodes.clear();
        facilityNodes.clear();
        leaderLineNodes.clear();
        labelNodes.clear();
    };

    const renderOverlays = () => {
        syncBaseMapLayer();
        applyCanvasSize();

        if (renderedSection !== state.activeSection) {
            resetSectionDomMaps();
            renderedSection = state.activeSection;
        }

        const facilities = (state.data.facilities || []).filter((f) => f.map_section === state.activeSection);
        const spots = (state.data.spots || []).filter((s) => s.map_section === state.activeSection && s.show_on_map);

        // 1. 施設アイコン インプレース同期
        const seenFacIds = new Set();
        facilities.forEach((fac) => {
            seenFacIds.add(fac.id);
            let g = facilityNodes.get(fac.id);
            if (!g) {
                g = createFacilityNode(fac.id);
                facilityNodes.set(fac.id, g);
                layerFacilities.appendChild(g);
            }

            const isDraggingThis = dragState?.type === 'facility' && dragState.id === fac.id;
            const scale = fac.scale || 1;
            if (!isDraggingThis) {
                g.setAttribute('transform', `translate(${fac.pos_x}, ${fac.pos_y}) scale(${scale})`);
            }
            g.setAttribute('class', state.canEdit ? 'cursor-grab' : 'cursor-pointer');

            const badge = fac.short_badge || '施設';
            const w = badge.length >= 2 ? 32 : 24;
            const isSelected = state.selectedFacilityId === fac.id;

            const selectRect = g.querySelector('.js-select-ring');
            if (selectRect) {
                selectRect.setAttribute('x', String(-w / 2 - 4));
                selectRect.setAttribute('y', '-16');
                selectRect.setAttribute('width', String(w + 8));
                selectRect.setAttribute('height', '32');
                selectRect.setAttribute('display', isSelected ? 'inline' : 'none');
            }
            const grabRect = g.querySelector('.js-grab-ring');
            if (grabRect) {
                grabRect.setAttribute('x', String(-w / 2 - 6));
                grabRect.setAttribute('y', '-18');
                grabRect.setAttribute('width', String(w + 12));
                grabRect.setAttribute('height', '36');
            }
            const boxRect = g.querySelector('.js-fac-box');
            if (boxRect) {
                boxRect.setAttribute('x', String(-w / 2));
                boxRect.setAttribute('y', '-12');
                boxRect.setAttribute('width', String(w));
                boxRect.setAttribute('height', '24');
                boxRect.setAttribute('fill', fac.color_hex || '#0F766E');
            }
            const txt = g.querySelector('.js-fac-text');
            if (txt) {
                txt.textContent = badge;
            }
        });

        facilityNodes.forEach((node, id) => {
            if (!seenFacIds.has(id)) {
                node.remove();
                facilityNodes.delete(id);
            }
        });

        // 2. スポット丸ピン・引き出し線 インプレース同期
        const seenSpotIds = new Set();
        const seenLeaderIds = new Set();

        spots.forEach((spot) => {
            if (spot.pin_x === null || spot.pin_y === null) {
                return;
            }
            seenSpotIds.add(spot.id);
            const px = Number(spot.pin_x);
            const py = Number(spot.pin_y);
            const color = spot.is_cancelled ? '#94A3B8' : (spot.category_color || '#D9532F');
            const isSelected = state.selectedSpotId === spot.id;
            const isSwapFirst = state.swapMode && state.swapFirstSpotId === spot.id;
            const isDraggingSpot = dragState?.type === 'spot' && dragState.id === spot.id;
            const isDraggingLabel = dragState?.type === 'label' && dragState.id === spot.id;

            // 引き出し線・独立ラベル
            if (spot.show_leader_line && spot.label_x !== null && spot.label_y !== null) {
                seenLeaderIds.add(spot.id);
                const lx = Number(spot.label_x);
                const ly = Number(spot.label_y);

                let line = leaderLineNodes.get(spot.id);
                if (!line) {
                    line = svgEl('line', { 'stroke-width': 1.5 });
                    leaderLineNodes.set(spot.id, line);
                    layerLines.appendChild(line);
                }
                if (!isDraggingSpot) {
                    line.setAttribute('x1', String(px));
                    line.setAttribute('y1', String(py));
                }
                if (!isDraggingLabel) {
                    line.setAttribute('x2', String(lx));
                    line.setAttribute('y2', String(ly));
                }
                line.setAttribute('stroke', color);

                let lblGroup = labelNodes.get(spot.id);
                if (!lblGroup) {
                    lblGroup = createLabelNode(spot.id);
                    labelNodes.set(spot.id, lblGroup);
                    layerLines.appendChild(lblGroup);
                }
                if (!isDraggingLabel) {
                    lblGroup.setAttribute('transform', `translate(${lx}, ${ly})`);
                }
                lblGroup.setAttribute('class', state.canEdit ? 'cursor-grab' : 'cursor-pointer');
                const lblText = spot.effective_label || spot.name || '';
                const bw = Math.max(54, Math.min(130, lblText.length * 10 + 14));
                const lblRect = lblGroup.querySelector('.js-lbl-rect');
                if (lblRect) {
                    lblRect.setAttribute('x', String(-bw / 2));
                    lblRect.setAttribute('width', String(bw));
                    lblRect.setAttribute('stroke', color);
                }
                const lblTxt = lblGroup.querySelector('.js-lbl-text');
                if (lblTxt) {
                    lblTxt.textContent = lblText.slice(0, 14);
                }
            }

            let g = spotNodes.get(spot.id);
            if (!g) {
                g = createSpotNode(spot.id);
                spotNodes.set(spot.id, g);
                layerSpots.appendChild(g);
            }

            if (!isDraggingSpot) {
                g.setAttribute('transform', `translate(${px}, ${py})`);
            }
            g.setAttribute('class', state.swapMode ? 'cursor-crosshair' : (state.canEdit ? 'cursor-grab' : 'cursor-pointer'));

            const selectCircle = g.querySelector('.js-select-ring');
            if (selectCircle) {
                if (isSelected || isSwapFirst) {
                    selectCircle.setAttribute('display', 'inline');
                    selectCircle.setAttribute('stroke', isSwapFirst ? '#D97706' : '#4F46E5');
                    if (isSwapFirst) {
                        selectCircle.setAttribute('stroke-dasharray', '3 2');
                    } else {
                        selectCircle.removeAttribute('stroke-dasharray');
                    }
                } else {
                    selectCircle.setAttribute('display', 'none');
                }
            }

            const mainCircle = g.querySelector('.js-pin-circle');
            if (mainCircle) {
                mainCircle.setAttribute('fill', color);
            }
            const txt = g.querySelector('.js-pin-text');
            if (txt) {
                txt.setAttribute('font-size', spot.pin_number >= 10 ? '13' : '14');
                txt.textContent = String(spot.pin_number);
            }
        });

        spotNodes.forEach((node, id) => {
            if (!seenSpotIds.has(id)) {
                node.remove();
                spotNodes.delete(id);
            }
        });

        leaderLineNodes.forEach((node, id) => {
            if (!seenLeaderIds.has(id)) {
                node.remove();
                leaderLineNodes.delete(id);
            }
        });

        labelNodes.forEach((node, id) => {
            if (!seenLeaderIds.has(id)) {
                node.remove();
                labelNodes.delete(id);
            }
        });
    };

    const handlePointerMove = (e) => {
        const pt = clientToSvgCoords(e.clientX, e.clientY);
        if (coordReadout) {
            coordReadout.textContent = `X: ${pt.x.toFixed(1)} / Y: ${pt.y.toFixed(1)}`;
        }
        if (!dragState) {
            return;
        }
        const dx = pt.x - dragState.startMouseX;
        const dy = pt.y - dragState.startMouseY;
        if (Math.hypot(dx, dy) > 1.5) {
            dragState.moved = true;
        }

        const rawX = dragState.origX + dx;
        const rawY = dragState.origY + dy;

        if (dragState.type === 'spot' || dragState.type === 'facility') {
            const useSnap = state.snapEnabled && !e.altKey;
            const snapped = computeSnappedPosition({
                x: rawX,
                y: rawY,
                section: state.activeSection,
                type: dragState.type,
                itemId: dragState.id,
                spots: state.data.spots,
                facilities: state.data.facilities,
                snapEnabled: useSnap,
                avoidOverlap: useSnap,
                viewbox: getViewBox(),
            });
            dragState.curX = snapped.x;
            dragState.curY = snapped.y;
            renderGuides(useSnap ? snapped : null);

            if (dragState.type === 'facility') {
                dragState.node.setAttribute('transform', `translate(${snapped.x}, ${snapped.y}) scale(${dragState.scale || 1})`);
                if (inspFacCoords) {
                    inspFacCoords.textContent = `X: ${snapped.x.toFixed(1)} / Y: ${snapped.y.toFixed(1)}`;
                }
            } else {
                dragState.node.setAttribute('transform', `translate(${snapped.x}, ${snapped.y})`);
                const line = leaderLineNodes.get(dragState.id);
                if (line) {
                    line.setAttribute('x1', String(snapped.x));
                    line.setAttribute('y1', String(snapped.y));
                }
                if (inspSpotCoords) {
                    inspSpotCoords.textContent = `X: ${snapped.x.toFixed(1)} / Y: ${snapped.y.toFixed(1)}`;
                }
            }
        } else {
            dragState.curX = Math.round(rawX * 100) / 100;
            dragState.curY = Math.round(rawY * 100) / 100;
            dragState.node.setAttribute('transform', `translate(${dragState.curX}, ${dragState.curY})`);
            const line = leaderLineNodes.get(dragState.id);
            if (line) {
                line.setAttribute('x2', String(dragState.curX));
                line.setAttribute('y2', String(dragState.curY));
            }
        }
    };

    const finishDrag = async (e, cancelled = false) => {
        if (!dragState) {
            return;
        }
        const finished = dragState;
        dragState = null;

        try {
            if (e?.pointerId !== undefined && svg.hasPointerCapture?.(e.pointerId)) {
                svg.releasePointerCapture(e.pointerId);
            }
        } catch {
            // 無視
        }

        clearGuides();
        applyGrabVisuals(finished.node, finished.type, false);

        if (cancelled || !finished.moved) {
            renderOverlays();
            return;
        }

        // 楽観的ローカル座標反映（通信中の元の位置への戻りを防止）
        const targetSpot = (finished.type === 'spot' || finished.type === 'label')
            ? (state.data.spots || []).find((s) => s.id === finished.id)
            : null;
        const targetFac = finished.type === 'facility'
            ? (state.data.facilities || []).find((f) => f.id === finished.id)
            : null;

        if (finished.type === 'spot' && targetSpot) {
            targetSpot.pin_x = finished.curX;
            targetSpot.pin_y = finished.curY;
        } else if (finished.type === 'label' && targetSpot) {
            targetSpot.label_x = finished.curX;
            targetSpot.label_y = finished.curY;
        } else if (finished.type === 'facility' && targetFac) {
            targetFac.pos_x = finished.curX;
            targetFac.pos_y = finished.curY;
        }

        try {
            setStatus('座標保存中...');
            if (finished.type === 'spot') {
                const res = await requestJson(`${state.routes.spotsBaseUrl}/${finished.id}`, 'PUT', {
                    pin_x: finished.curX,
                    pin_y: finished.curY,
                });
                state.pushUndo({
                    type: 'move-spot',
                    id: finished.id,
                    pin_x: finished.origX,
                    pin_y: finished.origY,
                });
                state.setData(res.data, 'spot-moved');
            } else if (finished.type === 'label') {
                const res = await requestJson(`${state.routes.spotsBaseUrl}/${finished.id}`, 'PUT', {
                    label_x: finished.curX,
                    label_y: finished.curY,
                });
                state.setData(res.data, 'label-moved');
            } else if (finished.type === 'facility') {
                const res = await requestJson(`${state.routes.facilitiesBaseUrl}/${finished.id}`, 'PUT', {
                    pos_x: finished.curX,
                    pos_y: finished.curY,
                });
                state.pushUndo({
                    type: 'move-facility',
                    id: finished.id,
                    pos_x: finished.origX,
                    pos_y: finished.origY,
                });
                state.setData(res.data, 'facility-moved');
            }
            setStatus('保存しました');
        } catch (err) {
            // 失敗時は元の座標へロールバック
            if (finished.type === 'spot' && targetSpot) {
                targetSpot.pin_x = finished.origX;
                targetSpot.pin_y = finished.origY;
            } else if (finished.type === 'label' && targetSpot) {
                targetSpot.label_x = finished.origX;
                targetSpot.label_y = finished.origY;
            } else if (finished.type === 'facility' && targetFac) {
                targetFac.pos_x = finished.origX;
                targetFac.pos_y = finished.origY;
            }
            setStatus(err.message, true);
            renderOverlays();
        }
    };

    window.addEventListener('pointermove', handlePointerMove);
    window.addEventListener('pointerup', (e) => finishDrag(e, false));
    window.addEventListener('pointercancel', (e) => finishDrag(e, true));

    // ズームボタン
    document.getElementById('btn-zoom-in')?.addEventListener('click', () => {
        state.zoom = Math.min(2.2, Math.round((state.zoom + 0.15) * 100) / 100);
        applyCanvasSize();
    });
    document.getElementById('btn-zoom-out')?.addEventListener('click', () => {
        state.zoom = Math.max(0.6, Math.round((state.zoom - 0.15) * 100) / 100);
        applyCanvasSize();
    });
    document.getElementById('btn-zoom-reset')?.addEventListener('click', () => {
        state.zoom = computeFitZoom();
        applyCanvasSize();
        if (viewport) {
            viewport.scrollTo({ left: 0, top: 0 });
        }
    });

    // キーボード矢印微調整 & Ctrl+Z Undo
    window.addEventListener('keydown', async (e) => {
        const tag = (e.target?.tagName || '').toUpperCase();
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || !state.canEdit) {
            return;
        }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
            e.preventDefault();
            document.getElementById('btn-undo-action')?.click();
            return;
        }

        const step = e.shiftKey ? 10 : 2;
        let dx = 0;
        let dy = 0;
        if (e.key === 'ArrowLeft') dx = -step;
        else if (e.key === 'ArrowRight') dx = step;
        else if (e.key === 'ArrowUp') dy = -step;
        else if (e.key === 'ArrowDown') dy = step;
        else return;

        const spot = state.getSelectedSpot();
        if (spot) {
            e.preventDefault();
            const nx = Math.round((Number(spot.pin_x || 0) + dx) * 100) / 100;
            const ny = Math.round((Number(spot.pin_y || 0) + dy) * 100) / 100;
            try {
                const res = await requestJson(`${state.routes.spotsBaseUrl}/${spot.id}`, 'PUT', { pin_x: nx, pin_y: ny });
                state.setData(res.data, 'spot-nudge');
                setStatus('微調整を保存');
            } catch (err) {
                setStatus(err.message, true);
            }
        }
    });

    state.subscribe(() => renderOverlays());
    renderOverlays();
}
