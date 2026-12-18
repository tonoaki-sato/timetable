import { CAD_FONT_FAMILY } from '../../../shared/svg-map-viewport.js';
import { populateCalloutGroup } from '../../shared/callout-renderer.js';
import { COLOR_MAP, resolvePlacementColor } from './constants.js';
import { itemKey } from './context.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

export function createSvgEl(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    for (const [k, v] of Object.entries(attrs)) {
        if (v !== null && v !== undefined) el.setAttribute(k, String(v));
    }
    return el;
}

export function getTargetLayerFor(placement, layers) {
    if (placement.shape === 'free_area') return layers.areas;
    if (['water_supply', 'toilet_paid', 'toilet_free', 'nursing_room'].includes(placement.shape)) {
        return layers.facilities;
    }
    return layers.booths;
}

function ensureNursingRoomSvgDefs(svg) {
    let defs = svg.querySelector('defs[data-site-map-defs="1"]');
    if (!defs) {
        defs = createSvgEl('defs', { 'data-site-map-defs': '1' });
        svg.insertBefore(defs, svg.firstChild);
    }

    if (!defs.querySelector('#site-map-nursing-room-bg')) {
        const grad = createSvgEl('radialGradient', {
            id: 'site-map-nursing-room-bg',
            cx: '50%',
            cy: '45%',
            r: '55%',
        });
        grad.appendChild(createSvgEl('stop', { offset: '0%', 'stop-color': '#5eb7f4' }));
        grad.appendChild(createSvgEl('stop', { offset: '100%', 'stop-color': '#2782d8' }));
        defs.appendChild(grad);
    }

    if (!defs.querySelector('#site-map-nursing-room-bottle-mask')) {
        const mask = createSvgEl('mask', { id: 'site-map-nursing-room-bottle-mask' });
        mask.appendChild(createSvgEl('rect', { x: 0, y: 0, width: 100, height: 100, fill: '#ffffff' }));
        [49.5, 57.5, 65.5, 73.5].forEach((yLine) => {
            mask.appendChild(
                createSvgEl('line', {
                    x1: 35,
                    y1: yLine,
                    x2: 47,
                    y2: yLine,
                    stroke: '#000000',
                    'stroke-width': 3.2,
                    'stroke-linecap': 'round',
                }),
            );
        });
        defs.appendChild(mask);
    }
}

export function ensureLayers(ctx) {
    const svg = ctx.dom.svgContainer.querySelector('svg');
    if (!svg) return null;

    ensureNursingRoomSvgDefs(svg);

    let hygiene = svg.querySelector('#layer-hygiene');
    if (!hygiene) {
        hygiene = createSvgEl('g', { id: 'layer-hygiene' });
        svg.appendChild(hygiene);
    }
    let areas = svg.querySelector('#layer-areas');
    if (!areas) {
        areas = createSvgEl('g', { id: 'layer-areas' });
        svg.appendChild(areas);
    }
    let booths = svg.querySelector('#layer-booths');
    if (!booths) {
        booths = createSvgEl('g', { id: 'layer-booths' });
        svg.appendChild(booths);
    }
    let facilities = svg.querySelector('#layer-facilities');
    if (!facilities) {
        facilities = createSvgEl('g', { id: 'layer-facilities' });
        svg.appendChild(facilities);
    }
    let callouts = svg.querySelector('#layer-callouts');
    if (!callouts) {
        callouts = createSvgEl('g', { id: 'layer-callouts' });
        svg.appendChild(callouts);
    }
    let overlays = svg.querySelector('#layer-overlays');
    if (!overlays) {
        overlays = createSvgEl('g', { id: 'layer-overlays' });
        svg.appendChild(overlays);
    }
    return { svg, hygiene, areas, booths, facilities, callouts, overlays };
}

export function findPlacementNodeElement(ctx, id) {
    const svg = ctx.dom.svgContainer.querySelector('svg');
    return svg ? svg.querySelector(`g.site-map-node[data-placement-id="${id}"]`) : null;
}

export function findCalloutNodeElement(ctx, id) {
    const svg = ctx.dom.svgContainer.querySelector('svg');
    return svg ? svg.querySelector(`g.booth-callout-node[data-callout-id="${id}"]`) : null;
}

function buildDiagonalHatchPath(x, y, w, h, step) {
    const parts = [];
    for (let d = -h; d <= w; d += step) {
        let x1 = x + d;
        let y1 = y + h;
        let x2 = x + d + h;
        let y2 = y;
        if (x1 < x) {
            y1 -= x - x1;
            x1 = x;
        }
        if (x2 > x + w) {
            y2 += x2 - (x + w);
            x2 = x + w;
        }
        if (x1 <= x + w && x2 >= x && y1 >= y && y2 <= y + h) {
            parts.push(`M ${x1.toFixed(2)} ${y1.toFixed(2)} L ${x2.toFixed(2)} ${y2.toFixed(2)}`);
        }
    }
    return parts.join(' ');
}

export function renderTextWithMask(g, placement, x, y, w, h, colorHex) {
    const text = (placement.display_text || '').trim();
    if (!text) return;

    const lines = text.split('\n');
    const isBoothCode = /^[AB]\d+(?:-\d+)?$/i.test(text);
    let fs = placement.font_size
        ? parseFloat(placement.font_size)
        : isBoothCode
            ? 6.2
            : Math.min(5.5, Math.max(3.4, (w - 2) / Math.max(1, ...lines.map((l) => l.length * 0.7))));
    if (!placement.font_size && lines.length > 1) {
        fs = Math.min(fs, (h - 2) / (lines.length * 1.25));
    }

    const lh = fs * 1.18;
    const totalH = lh * lines.length;
    const estMaxW = Math.max(...lines.map((l) => l.length * fs * (/[A-Za-z0-9]/.test(l) ? 0.62 : 0.92)));
    const maskW = Math.min(w - 1.4, estMaxW + 1.6);
    const maskH = Math.min(h - 1.4, totalH + 1.0);

    g.appendChild(
        createSvgEl('rect', {
            x: x + (w - maskW) / 2,
            y: y + (h - maskH) / 2,
            width: Math.max(1, maskW),
            height: Math.max(1, maskH),
            fill: '#ffffff',
            'pointer-events': 'none',
        }),
    );

    const startY = y + (h - totalH) / 2 + fs * 0.85;
    lines.forEach((line, idx) => {
        const tEl = createSvgEl('text', {
            x: x + w / 2,
            y: startY + idx * lh,
            'text-anchor': 'middle',
            'font-family': CAD_FONT_FAMILY,
            'font-size': `${fs.toFixed(1)}px`,
            'font-weight': 'bold',
            'text-rendering': 'geometricPrecision',
            'paint-order': 'stroke fill',
            stroke: '#ffffff',
            'stroke-width': '0.65',
            'stroke-linejoin': 'round',
            fill: colorHex,
            'pointer-events': 'none',
        });
        tEl.textContent = line;
        g.appendChild(tEl);
    });
}

function renderToiletSvg(g, x, y, w, h, isPaid) {
    const size = Math.min(w, h);
    const ox = x + (w - size) / 2;
    const oy = y + (h - size) / 2;
    const s = size / 100;

    const wrap = createSvgEl('g', {
        transform: `translate(${ox} ${oy}) scale(${s})`,
        'shape-rendering': 'geometricPrecision',
        'pointer-events': 'none',
    });

    wrap.appendChild(
        createSvgEl('circle', {
            cx: 50,
            cy: 50,
            r: 46.5,
            fill: '#ffffff',
            stroke: '#385a7c',
            'stroke-width': 4.2,
        }),
    );

    const pictoGroup = isPaid
        ? createSvgEl('g')
        : createSvgEl('g', { transform: 'translate(50 50) scale(1.32) translate(-50 -34.4)' });

    pictoGroup.appendChild(createSvgEl('circle', { cx: 35.5, cy: 19.8, r: 3.5, fill: '#c42525' }));
    pictoGroup.appendChild(createSvgEl('line', { x1: 31.4, y1: 26.2, x2: 27.8, y2: 36.8, stroke: '#c42525', 'stroke-width': 2.2, 'stroke-linecap': 'round' }));
    pictoGroup.appendChild(createSvgEl('line', { x1: 39.6, y1: 26.2, x2: 43.2, y2: 36.8, stroke: '#c42525', 'stroke-width': 2.2, 'stroke-linecap': 'round' }));
    pictoGroup.appendChild(createSvgEl('polygon', { points: '32,25 39,25 42.5,43.2 28.5,43.2', fill: '#c42525' }));
    pictoGroup.appendChild(createSvgEl('line', { x1: 33.4, y1: 43.2, x2: 33.4, y2: 51.6, stroke: '#c42525', 'stroke-width': 2.3, 'stroke-linecap': 'round' }));
    pictoGroup.appendChild(createSvgEl('line', { x1: 37.6, y1: 43.2, x2: 37.6, y2: 51.6, stroke: '#c42525', 'stroke-width': 2.3, 'stroke-linecap': 'round' }));

    pictoGroup.appendChild(createSvgEl('rect', { x: 48.9, y: 16, width: 2.2, height: 36.8, fill: '#111111' }));

    pictoGroup.appendChild(createSvgEl('circle', { cx: 64.5, cy: 19.8, r: 3.5, fill: '#242068' }));
    pictoGroup.appendChild(createSvgEl('line', { x1: 59.4, y1: 26.2, x2: 69.6, y2: 26.2, stroke: '#242068', 'stroke-width': 2.2, 'stroke-linecap': 'round' }));
    pictoGroup.appendChild(createSvgEl('line', { x1: 59.0, y1: 26.4, x2: 59.0, y2: 38.2, stroke: '#242068', 'stroke-width': 2.1, 'stroke-linecap': 'round' }));
    pictoGroup.appendChild(createSvgEl('line', { x1: 70.0, y1: 26.4, x2: 70.0, y2: 38.2, stroke: '#242068', 'stroke-width': 2.1, 'stroke-linecap': 'round' }));
    pictoGroup.appendChild(createSvgEl('rect', { x: 60.8, y: 25.1, width: 7.4, height: 15.1, fill: '#242068' }));
    pictoGroup.appendChild(createSvgEl('line', { x1: 62.4, y1: 40.0, x2: 62.4, y2: 51.6, stroke: '#242068', 'stroke-width': 2.6, 'stroke-linecap': 'round' }));
    pictoGroup.appendChild(createSvgEl('line', { x1: 66.6, y1: 40.0, x2: 66.6, y2: 51.6, stroke: '#242068', 'stroke-width': 2.6, 'stroke-linecap': 'round' }));

    wrap.appendChild(pictoGroup);

    if (isPaid) {
        wrap.appendChild(
            createSvgEl('path', {
                d: 'M 22.8 60.8 H 29.4 V 82.6',
                fill: 'none',
                stroke: '#385a7c',
                'stroke-width': 4.4,
                'stroke-linecap': 'round',
                'stroke-linejoin': 'round',
            }),
        );
        wrap.appendChild(createSvgEl('circle', { cx: 44.5, cy: 71.8, r: 11.2, fill: 'none', stroke: '#385a7c', 'stroke-width': 4.4 }));
        wrap.appendChild(createSvgEl('circle', { cx: 66.8, cy: 71.8, r: 11.2, fill: 'none', stroke: '#385a7c', 'stroke-width': 4.4 }));
    }

    g.appendChild(wrap);
}

function renderNursingRoomSvg(g, x, y, w, h) {
    const size = Math.min(w, h);
    const ox = x + (w - size) / 2;
    const oy = y + (h - size) / 2;
    const s = size / 100;

    const wrap = createSvgEl('g', {
        transform: `translate(${ox} ${oy}) scale(${s})`,
        'shape-rendering': 'geometricPrecision',
        'pointer-events': 'none',
    });

    wrap.appendChild(
        createSvgEl('circle', {
            cx: 50,
            cy: 50,
            r: 47,
            fill: 'url(#site-map-nursing-room-bg)',
        }),
    );

    const bottleGroup = createSvgEl('g', { transform: 'rotate(33 50 50)' });
    bottleGroup.appendChild(createSvgEl('circle', { cx: 50, cy: 17.6, r: 3.8, fill: '#ffffff' }));
    bottleGroup.appendChild(
        createSvgEl('path', {
            d: 'M 46.3 18.2 H 53.7 C 53.4 22.2 55.2 26.2 59.8 30.8 H 40.2 C 44.8 26.2 46.6 22.2 46.3 18.2 Z',
            fill: '#ffffff',
        }),
    );
    bottleGroup.appendChild(createSvgEl('rect', { x: 37.0, y: 33.4, width: 26.0, height: 7.2, rx: 3.6, fill: '#ffffff' }));
    bottleGroup.appendChild(
        createSvgEl('path', {
            d: 'M 35.0 48.6 Q 35.0 43.2 40.4 43.2 H 59.6 Q 65.0 43.2 65.0 48.6 V 74.2 Q 65.0 82.6 56.6 82.6 H 43.4 Q 35.0 82.6 35.0 74.2 Z',
            fill: '#ffffff',
            mask: 'url(#site-map-nursing-room-bottle-mask)',
        }),
    );
    wrap.appendChild(bottleGroup);

    g.appendChild(wrap);
}

export function populatePlacementSvgGroup(ctx, g, placement) {
    g.replaceChildren();

    const x = parseFloat(placement.pos_x) || 0;
    const y = parseFloat(placement.pos_y) || 0;
    const w = parseFloat(placement.width) || 13.86;
    const h = parseFloat(placement.height) || 13.86;
    const rot = parseInt(placement.rotation, 10) || 0;
    const shape = placement.shape;
    const col = resolvePlacementColor(placement.color_theme);
    const isSelected = ctx.state.selectedItems.has(itemKey('placement', placement.id));

    if (rot !== 0) {
        g.setAttribute('transform', `rotate(${rot} ${x + w / 2} ${y + h / 2})`);
    } else {
        g.removeAttribute('transform');
    }

    // 透明ヒットエリア（クリック選択を安定化）
    g.appendChild(
        createSvgEl('rect', {
            x,
            y,
            width: w,
            height: h,
            fill: 'rgba(255,255,255,0.001)',
            stroke: 'none',
        }),
    );

    if (shape === 'water_supply') {
        const blue = COLOR_MAP.blue.stroke;
        g.appendChild(createSvgEl('rect', { x, y, width: w, height: h, fill: '#ffffff', stroke: blue, 'stroke-width': '0.55', 'pointer-events': 'none' }));
        g.appendChild(createSvgEl('rect', { x: x + 1.1, y: y + 1.1, width: Math.max(1, w - 2.2), height: Math.max(1, h - 2.2), fill: 'none', stroke: blue, 'stroke-width': '0.4', 'pointer-events': 'none' }));
        g.appendChild(createSvgEl('line', { x1: x + w / 2, y1: y + 1.1, x2: x + w / 2, y2: y + h - 1.1, stroke: blue, 'stroke-width': '0.4', 'pointer-events': 'none' }));
        g.appendChild(createSvgEl('line', { x1: x + 1.1, y1: y + h / 2, x2: x + w - 1.1, y2: y + h / 2, stroke: blue, 'stroke-width': '0.4', 'pointer-events': 'none' }));
    } else if (shape === 'toilet_paid' || shape === 'toilet_free') {
        renderToiletSvg(g, x, y, w, h, shape === 'toilet_paid');
    } else if (shape === 'nursing_room') {
        renderNursingRoomSvg(g, x, y, w, h);
    } else if (shape === 'free_area') {
        g.appendChild(createSvgEl('rect', { x, y, width: w, height: h, fill: 'rgba(255,255,255,0.85)', stroke: col.stroke, 'stroke-width': '0.5', 'stroke-dasharray': '2 1.2', 'pointer-events': 'none' }));
        g.appendChild(createSvgEl('path', { d: buildDiagonalHatchPath(x, y, w, h, 3.0), stroke: col.stroke, 'stroke-width': '0.28', opacity: '0.42', fill: 'none', 'pointer-events': 'none' }));
        renderTextWithMask(g, placement, x, y, w, h, col.text);
    } else if (shape === 'kitchen_car') {
        g.appendChild(createSvgEl('rect', { x, y, width: w, height: h, rx: '1.8', fill: 'rgba(255,255,255,0.92)', stroke: col.stroke, 'stroke-width': '0.6', 'pointer-events': 'none' }));
        const cw = Math.min(w * 0.18, 4.5);
        g.appendChild(createSvgEl('line', { x1: x + w - cw, y1: y + 0.6, x2: x + w - cw, y2: y + h - 0.6, stroke: col.stroke, 'stroke-width': '0.4', 'pointer-events': 'none' }));
        renderTextWithMask(g, placement, x, y, w - cw * 0.5, h, col.text);
    } else {
        // CAD テント・ブース記号
        g.appendChild(createSvgEl('rect', { x, y, width: w, height: h, fill: 'rgba(255,255,255,0.92)', stroke: col.stroke, 'stroke-width': '0.55', 'pointer-events': 'none' }));
        g.appendChild(createSvgEl('path', { d: buildDiagonalHatchPath(x, y, w, h, 2.4), stroke: col.stroke, 'stroke-width': '0.26', opacity: '0.45', fill: 'none', 'pointer-events': 'none' }));

        const ridge = Math.min(w, h) * 0.35;
        if (w >= h) {
            g.appendChild(createSvgEl('line', { x1: x, y1: y, x2: x + ridge, y2: y + h / 2, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
            g.appendChild(createSvgEl('line', { x1: x, y1: y + h, x2: x + ridge, y2: y + h / 2, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
            g.appendChild(createSvgEl('line', { x1: x + w, y1: y, x2: x + w - ridge, y2: y + h / 2, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
            g.appendChild(createSvgEl('line', { x1: x + w, y1: y + h, x2: x + w - ridge, y2: y + h / 2, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
            g.appendChild(createSvgEl('line', { x1: x + ridge, y1: y + h / 2, x2: x + w - ridge, y2: y + h / 2, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
        } else {
            g.appendChild(createSvgEl('line', { x1: x, y1: y, x2: x + w / 2, y2: y + ridge, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
            g.appendChild(createSvgEl('line', { x1: x + w, y1: y, x2: x + w / 2, y2: y + ridge, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
            g.appendChild(createSvgEl('line', { x1: x, y1: y + h, x2: x + w / 2, y2: y + h - ridge, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
            g.appendChild(createSvgEl('line', { x1: x + w, y1: y + h, x2: x + w / 2, y2: y + h - ridge, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
            g.appendChild(createSvgEl('line', { x1: x + w / 2, y1: y + ridge, x2: x + w / 2, y2: y + h - ridge, stroke: col.stroke, 'stroke-width': '0.32', 'pointer-events': 'none' }));
        }

        [
            [x, y],
            [x + w, y],
            [x, y + h],
            [x + w, y + h],
        ].forEach(([px, py]) => {
            g.appendChild(createSvgEl('circle', { cx: px, cy: py, r: 0.55, fill: col.stroke, 'pointer-events': 'none' }));
        });

        renderTextWithMask(g, placement, x, y, w, h, col.text);
    }

    if (isSelected) {
        g.appendChild(
            createSvgEl('rect', {
                x: x - 1,
                y: y - 1,
                width: w + 2,
                height: h + 2,
                fill: 'none',
                stroke: '#4f46e5',
                'stroke-width': '0.85',
                'stroke-dasharray': '2 1',
                'pointer-events': 'none',
            }),
        );

        const shapeMeta = ctx.shapesMeta?.[shape];
        const isResizable = Boolean(shapeMeta?.is_resizable);
        const corners = [
            { type: 'nw', cx: x - 1, cy: y - 1, cursor: 'nwse-resize' },
            { type: 'ne', cx: x + w + 1, cy: y - 1, cursor: 'nesw-resize' },
            { type: 'se', cx: x + w + 1, cy: y + h + 1, cursor: 'nwse-resize' },
            { type: 'sw', cx: x - 1, cy: y + h + 1, cursor: 'nesw-resize' },
        ];
        corners.forEach((c) => {
            const handle = createSvgEl('circle', {
                cx: c.cx,
                cy: c.cy,
                r: isResizable ? 1.8 : 1.2,
                fill: isResizable ? '#4f46e5' : '#94a3b8',
                stroke: '#ffffff',
                'stroke-width': '0.5',
                'data-resize-handle': c.type,
            });
            if (isResizable) {
                handle.style.cursor = c.cursor;
                handle.addEventListener('mousedown', (e) => {
                    if (e.button !== 0 || ctx.state.spacePressed) return;
                    e.stopPropagation();
                    ctx.state.isResizing = true;
                    ctx.state.resizeHandle = c.type;
                    ctx.state.resizeId = placement.id;
                    const sc = ctx.getSvgCoords(e.clientX, e.clientY);
                    ctx.state.resizeStartSvgX = sc.x;
                    ctx.state.resizeStartSvgY = sc.y;
                    ctx.state.resizeOrig = { x, y, w, h, rot };
                });
            } else {
                handle.setAttribute('pointer-events', 'none');
            }
            g.appendChild(handle);
        });
    }
}

export function createSvgRenderer(ctx, hooks) {
    function renderPlacementNode(placement) {
        const layers = ensureLayers(ctx);
        if (!layers) return;
        const targetLayer = getTargetLayerFor(placement, layers);

        const existing = findPlacementNodeElement(ctx, placement.id);
        if (existing) {
            if (existing.parentNode !== targetLayer) targetLayer.appendChild(existing);
            populatePlacementSvgGroup(ctx, existing, placement);
            return;
        }

        const pid = placement.id;
        const resolveCurrent = () => ctx.state.placements.find((item) => item.id === pid) || placement;

        const g = createSvgEl('g', {
            class: 'site-map-node cursor-pointer select-none',
            'data-placement-id': pid,
        });
        populatePlacementSvgGroup(ctx, g, placement);

        g.addEventListener('mousedown', (e) => hooks.onNodeMouseDown(e, resolveCurrent()));
        g.addEventListener('dblclick', (e) => hooks.onNodeDblClick(e, resolveCurrent()));
        g.addEventListener('mouseenter', (e) => hooks.onNodeMouseEnter(e, resolveCurrent()));
        g.addEventListener('mousemove', (e) => hooks.onNodeMouseMove(e));
        g.addEventListener('mouseleave', () => hooks.onNodeMouseLeave());

        targetLayer.appendChild(g);
    }

    function renderCalloutNode(callout) {
        const layers = ensureLayers(ctx);
        if (!layers) return;

        const isSelected = ctx.state.selectedItems.has(itemKey('callout', callout.id));
        const showHandles = isSelected && ctx.state.selectedItems.size === 1;
        const existing = findCalloutNodeElement(ctx, callout.id);
        if (existing) {
            if (existing.parentNode !== layers.callouts) layers.callouts.appendChild(existing);
            populateCalloutGroup(existing, callout, isSelected, { showHandles, interactive: true });
            return;
        }

        const cid = callout.id;
        const resolveCurrent = () => ctx.state.callouts.find((c) => c.id === cid) || callout;

        const g = createSvgEl('g', {
            class: 'booth-callout-node cursor-pointer select-none',
            'data-callout-id': cid,
        });
        populateCalloutGroup(g, callout, isSelected, { showHandles, interactive: true });

        g.addEventListener('mousedown', (e) => {
            const role = e.target?.closest?.('[data-callout-role]')?.dataset?.calloutRole;
            const current = resolveCurrent();
            if (role === 'anchor') {
                hooks.onCalloutAnchorMouseDown?.(e, current);
            } else if (role === 'resize') {
                hooks.onCalloutResizeMouseDown?.(e, current);
            } else {
                hooks.onCalloutMouseDown?.(e, current);
            }
        });
        g.addEventListener('dblclick', (e) => hooks.onCalloutDblClick?.(e, resolveCurrent()));
        g.addEventListener('mouseenter', (e) => hooks.onCalloutMouseEnter?.(e, resolveCurrent()));
        g.addEventListener('mousemove', (e) => hooks.onNodeMouseMove(e));
        g.addEventListener('mouseleave', () => hooks.onNodeMouseLeave());

        layers.callouts.appendChild(g);
    }

    function renderAllPlacements() {
        const layers = ensureLayers(ctx);
        if (!layers) return;
        layers.areas.replaceChildren();
        layers.booths.replaceChildren();
        layers.facilities.replaceChildren();
        layers.callouts.replaceChildren();
        ctx.state.placements.forEach((p) => renderPlacementNode(p));
        ctx.state.callouts.forEach((c) => renderCalloutNode(c));
        hooks.onAfterRenderAll();
    }

    return {
        renderPlacementNode,
        renderCalloutNode,
        renderAllPlacements,
    };
}
