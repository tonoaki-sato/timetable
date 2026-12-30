import { requestJson } from '../utils/api.js';
import { computeSnappedPosition } from './snapping.js';
import { createSvgEl as svgEl } from '../site-map-editor/shared/svg-dom.js';
import { clearGuides as clearLayerGuides, renderGuides as renderLayerGuides } from './canvas-guides.js';
import { applyGrabVisuals, createCanvasNodeFactories } from './canvas-nodes.js';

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
        layerBase.replaceChildren();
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

    const clearGuides = () => clearLayerGuides(layerGuides);
    const renderGuides = (snapped) => renderLayerGuides(layerGuides, getViewBox(), snapped);

    const { createFacilityNode, createSpotNode, createLabelNode } = createCanvasNodeFactories({
        state,
        svg,
        bannerEl,
        setStatus,
        clientToSvgCoords,
        onStartDrag: (nextDragState) => {
            dragState = nextDragState;
        },
    });

    const resetSectionDomMaps = () => {
        layerLines.replaceChildren();
        layerFacilities.replaceChildren();
        layerSpots.replaceChildren();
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
        applyGrabVisuals(svg, finished.node, finished.type, false);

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
                const res = await requestJson(`${state.routes.spotsBaseUrl}/${finished.id}`, {
                    method: 'PUT',
                    body: {
                        pin_x: finished.curX,
                        pin_y: finished.curY,
                    },
                });
                state.pushUndo({
                    type: 'move-spot',
                    id: finished.id,
                    pin_x: finished.origX,
                    pin_y: finished.origY,
                });
                state.setData(res.data, 'spot-moved');
            } else if (finished.type === 'label') {
                const res = await requestJson(`${state.routes.spotsBaseUrl}/${finished.id}`, {
                    method: 'PUT',
                    body: {
                        label_x: finished.curX,
                        label_y: finished.curY,
                    },
                });
                state.setData(res.data, 'label-moved');
            } else if (finished.type === 'facility') {
                const res = await requestJson(`${state.routes.facilitiesBaseUrl}/${finished.id}`, {
                    method: 'PUT',
                    body: {
                        pos_x: finished.curX,
                        pos_y: finished.curY,
                    },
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
                const res = await requestJson(`${state.routes.spotsBaseUrl}/${spot.id}`, {
                    method: 'PUT',
                    body: { pin_x: nx, pin_y: ny },
                });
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
