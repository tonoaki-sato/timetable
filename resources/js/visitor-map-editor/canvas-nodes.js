import { createSvgEl as svgEl } from '../site-map-editor/shared/svg-dom.js';
import { requestJson } from '../utils/api.js';
import { PIN_RADIUS } from './snapping.js';

/**
 * 来場者マップエディタ インプレース SVG ノード生成（ピン・施設・引き出しラベル）
 */
export function applyGrabVisuals(svg, node, type, active) {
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
}

export function createCanvasNodeFactories({ state, svg, bannerEl, setStatus, clientToSvgCoords, onStartDrag }) {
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
            onStartDrag({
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
            });

            try {
                svg.setPointerCapture(e.pointerId);
            } catch {
                // キャプチャ未対応ブラウザ時はwindowリスナーで継続
            }
            applyGrabVisuals(svg, g, 'facility', true);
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
                        const res = await requestJson(state.routes.spotsSwap, {
                            method: 'POST',
                            body: {
                                first_spot_id: firstId,
                                second_spot_id: spot.id,
                            },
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

            onStartDrag({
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
            });

            try {
                svg.setPointerCapture(e.pointerId);
            } catch {
                // キャプチャ未対応ブラウザ時はwindowリスナーで継続
            }
            applyGrabVisuals(svg, g, 'spot', true);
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
            onStartDrag({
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
            });
            try {
                svg.setPointerCapture(e.pointerId);
            } catch {
                // Fallback
            }
        });

        return lblGroup;
    };

    return {
        createFacilityNode,
        createSpotNode,
        createLabelNode,
    };
}
