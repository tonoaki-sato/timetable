import { CAD_FONT_FAMILY } from '../../../shared/svg-map-viewport.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

const CALLOUT_THEMES = {
    amber: { border: '#d97706', bg: '#fffbeb', text: '#78350f' },
    red: { border: '#dc2626', bg: '#fef2f2', text: '#7f1d1d' },
    blue: { border: '#2563eb', bg: '#eff6ff', text: '#1e3a8a' },
    slate: { border: '#475569', bg: '#f8fafc', text: '#0f172a' },
};

export function createSvgEl(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, String(v)));
    return el;
}

export function createLogisticsRenderer(ctx, hooks) {
    function ensureLayers() {
        const svg = ctx.dom.svgContainer.querySelector('svg');
        if (!svg) return null;

        let root = svg.querySelector('#logistics-route-map-layer');
        if (!root) {
            root = createSvgEl('g', { id: 'logistics-route-map-layer' });
            svg.appendChild(root);
            [
                'layer-booth-reference',
                'layer-logistics-routes',
                'layer-logistics-points',
                'layer-logistics-callouts',
                'layer-logistics-overlays',
            ].forEach((id) => root.appendChild(createSvgEl('g', { id })));
        }

        return {
            booths: root.querySelector('#layer-booth-reference'),
            routes: root.querySelector('#layer-logistics-routes'),
            points: root.querySelector('#layer-logistics-points'),
            callouts: root.querySelector('#layer-logistics-callouts'),
            overlays: root.querySelector('#layer-logistics-overlays'),
        };
    }

    function renderBoothReference(layer) {
        layer.replaceChildren();
        if (!ctx.state.showBooths) return;

        ctx.state.boothPlacements.forEach((p) => {
            const x = parseFloat(p.pos_x) || 0;
            const y = parseFloat(p.pos_y) || 0;
            const w = parseFloat(p.width) || 13.86;
            const h = parseFloat(p.height) || 13.86;
            const rot = parseInt(p.rotation, 10) || 0;

            const g = createSvgEl('g', { 'pointer-events': 'none', opacity: '0.45' });
            if (rot !== 0) g.setAttribute('transform', `rotate(${rot} ${x + w / 2} ${y + h / 2})`);
            g.appendChild(createSvgEl('rect', { x, y, width: w, height: h, fill: '#e2e8f0', stroke: '#94a3b8', 'stroke-width': '0.4' }));
            if (p.display_text) {
                const t = createSvgEl('text', {
                    x: x + w / 2,
                    y: y + h / 2 + 1.5,
                    'text-anchor': 'middle',
                    'font-family': CAD_FONT_FAMILY,
                    'font-size': '4',
                    fill: '#64748b',
                });
                t.textContent = p.display_text;
                g.appendChild(t);
            }
            layer.appendChild(g);
        });
    }

    function createHaloText(x, y, textStr, opts = {}) {
        const text = createSvgEl('text', {
            x,
            y,
            'text-anchor': opts.anchor || 'middle',
            'font-family': CAD_FONT_FAMILY,
            'font-size': opts.fontSize || '6',
            'font-weight': opts.fontWeight || '700',
            fill: opts.fill || '#0f172a',
            stroke: opts.halo || '#ffffff',
            'stroke-width': opts.haloWidth || '2',
            'paint-order': 'stroke fill',
            'pointer-events': 'none',
        });
        text.textContent = textStr;
        return text;
    }

    function drawArrowHead(g, p1, p2, colorHex, strokeW) {
        const dx = p2.x - p1.x;
        const dy = p2.y - p1.y;
        const len = Math.hypot(dx, dy);
        if (len < 0.5) return;
        const ux = dx / len;
        const uy = dy / len;
        const size = Math.max(5.5, strokeW * 2.4);
        const wing = size * 0.55;
        const baseX = p2.x - ux * size;
        const baseY = p2.y - uy * size;
        const leftX = baseX - uy * wing;
        const leftY = baseY + ux * wing;
        const rightX = baseX + uy * wing;
        const rightY = baseY - ux * wing;

        g.appendChild(
            createSvgEl('polygon', {
                points: `${p2.x},${p2.y} ${leftX},${leftY} ${rightX},${rightY}`,
                fill: colorHex,
                stroke: '#ffffff',
                'stroke-width': '0.9',
            }),
        );
    }

    function renderRoutes(layer) {
        layer.replaceChildren();
        const filterPhase = ctx.state.activePhaseFilter;

        ctx.state.routes.forEach((route) => {
            const wps = Array.isArray(route.waypoints) ? route.waypoints : [];
            if (wps.length < 2) return;

            const isSelected = ctx.state.selected?.kind === 'route' && ctx.state.selected.id === route.id;
            const phaseMatch = filterPhase === 'all' || route.day_phase === filterPhase || isSelected;
            const colorHex = route.color_hex || '#2563eb';
            const sw = Math.max(1, parseFloat(route.stroke_width) || 2.5);
            const ptsStr = wps.map((w) => `${w.x},${w.y}`).join(' ');

            const g = createSvgEl('g', {
                class: 'logistics-route-node cursor-pointer',
                'data-route-id': route.id,
                opacity: phaseMatch ? '1' : '0.18',
                'pointer-events': phaseMatch ? 'auto' : 'none',
            });

            // 当たり判定用太め透明線
            const hitLine = createSvgEl('polyline', {
                points: ptsStr,
                fill: 'none',
                stroke: 'rgba(255,255,255,0.01)',
                'stroke-width': String(Math.max(10, sw + 8)),
                'stroke-linejoin': 'round',
                'stroke-linecap': 'round',
            });
            g.appendChild(hitLine);

            // 選択リングまたは白ハロー
            g.appendChild(
                createSvgEl('polyline', {
                    points: ptsStr,
                    fill: 'none',
                    stroke: isSelected ? '#4f46e5' : '#ffffff',
                    'stroke-width': String(sw + (isSelected ? 4 : 2.2)),
                    'stroke-linejoin': 'round',
                    'stroke-linecap': 'round',
                    opacity: isSelected ? '0.35' : '0.95',
                }),
            );

            // 本線
            const lineAttrs = {
                points: ptsStr,
                fill: 'none',
                stroke: colorHex,
                'stroke-width': String(sw),
                'stroke-linejoin': 'round',
                'stroke-linecap': 'round',
            };
            if (route.stroke_style === 'dashed') lineAttrs['stroke-dasharray'] = '6 4';
            else if (route.stroke_style === 'dotted') lineAttrs['stroke-dasharray'] = '1.5 3';
            g.appendChild(createSvgEl('polyline', lineAttrs));

            drawArrowHead(g, wps[wps.length - 2], wps[wps.length - 1], colorHex, sw);

            // ステップ番号バッジ & タイミング・経路ラベル（中央点）
            const mid = wps[Math.floor(wps.length / 2)];
            const bx = parseFloat(mid.x) || 0;
            const by = parseFloat(mid.y) || 0;
            g.appendChild(
                createSvgEl('circle', {
                    cx: bx,
                    cy: by,
                    r: '6.5',
                    fill: colorHex,
                    stroke: '#ffffff',
                    'stroke-width': '1.3',
                }),
            );
            const numTxt = createSvgEl('text', {
                x: bx,
                y: by + 2.3,
                'text-anchor': 'middle',
                'font-family': CAD_FONT_FAMILY,
                'font-size': '6.8',
                'font-weight': '700',
                fill: '#ffffff',
                'pointer-events': 'none',
            });
            numTxt.textContent = String(route.step_number || '');
            g.appendChild(numTxt);

            const timeRange = [route.start_time, route.end_time].filter(Boolean).join('〜');
            const labelText = [route.day_phase_short_label, timeRange, route.title].filter(Boolean).join(' ');
            g.appendChild(createHaloText(bx, by - 9, labelText, { fontSize: '5.5', fill: '#0f172a' }));

            if (ctx.state.showEqBadges && Array.isArray(route.equipments) && route.equipments.length > 0) {
                const eqText = route.equipments
                    .slice(0, 2)
                    .map((eq) => `${eq.equipment_name}×${eq.quantity}`)
                    .join(' / ');
                const suffix = route.equipments.length > 2 ? ` 他${route.equipments.length - 2}件` : '';
                g.appendChild(createHaloText(bx, by + 13, `📦 ${eqText}${suffix}`, { fontSize: '4.8', fill: '#312e81' }));
            }

            // 選択中の頂点ハンドル（ドラッグ移動・ダブルクリック削除・線分クリック挿入）
            if (isSelected) {
                for (let i = 0; i < wps.length - 1; i++) {
                    const seg = createSvgEl('line', {
                        x1: wps[i].x,
                        y1: wps[i].y,
                        x2: wps[i + 1].x,
                        y2: wps[i + 1].y,
                        stroke: 'rgba(99,102,241,0.01)',
                        'stroke-width': '9',
                        class: 'cursor-copy',
                    });
                    seg.addEventListener('click', (e) => {
                        if (ctx.state.toolMode !== 'select') return;
                        e.stopPropagation();
                        hooks.onSegmentInsertVertex?.(e, route, i);
                    });
                    g.appendChild(seg);
                }

                wps.forEach((wp, idx) => {
                    const handle = createSvgEl('circle', {
                        cx: wp.x,
                        cy: wp.y,
                        r: '3.8',
                        fill: '#ffffff',
                        stroke: '#4f46e5',
                        'stroke-width': '1.6',
                        class: 'cursor-move',
                    });
                    handle.addEventListener('mousedown', (e) => {
                        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
                        e.stopPropagation();
                        hooks.onVertexMouseDown?.(e, route, idx);
                    });
                    handle.addEventListener('dblclick', (e) => {
                        e.stopPropagation();
                        hooks.onVertexDblClick?.(e, route, idx);
                    });
                    g.appendChild(handle);
                });
            }

            g.addEventListener('mousedown', (e) => hooks.onRouteMouseDown?.(e, route));
            layer.appendChild(g);
        });
    }

    function renderPoints(layer) {
        layer.replaceChildren();
        ctx.state.points.forEach((pt) => {
            const x = parseFloat(pt.pos_x) || 0;
            const y = parseFloat(pt.pos_y) || 0;
            const col = pt.color_hex || '#d97706';
            const isSelected = ctx.state.selected?.kind === 'point' && ctx.state.selected.id === pt.id;

            const g = createSvgEl('g', {
                class: 'logistics-point-node cursor-move',
                'data-point-id': pt.id,
            });
            if (isSelected) {
                g.appendChild(createSvgEl('circle', { cx: x, cy: y, r: '9.5', fill: 'none', stroke: '#4f46e5', 'stroke-width': '1.5', 'stroke-dasharray': '2 1.5' }));
            }
            g.appendChild(createSvgEl('circle', { cx: x, cy: y, r: '6', fill: col, stroke: '#ffffff', 'stroke-width': '1.4' }));
            g.appendChild(createHaloText(x, y - 9, pt.label || '拠点', { fontSize: '6', fill: '#0f172a' }));
            g.addEventListener('mousedown', (e) => hooks.onPointMouseDown?.(e, pt));
            layer.appendChild(g);
        });
    }

    function renderCallouts(layer) {
        layer.replaceChildren();
        ctx.state.callouts.forEach((c) => {
            const theme = CALLOUT_THEMES[c.color_theme] || CALLOUT_THEMES.amber;
            const ax = parseFloat(c.anchor_x) || 0;
            const ay = parseFloat(c.anchor_y) || 0;
            const bx = parseFloat(c.box_x) || 0;
            const by = parseFloat(c.box_y) || 0;
            const bw = parseFloat(c.box_width) || 64;
            const bh = parseFloat(c.box_height) || 24;
            const isSelected = ctx.state.selected?.kind === 'callout' && ctx.state.selected.id === c.id;

            const g = createSvgEl('g', {
                class: 'logistics-callout-node cursor-move',
                'data-callout-id': c.id,
            });

            g.appendChild(
                createSvgEl('line', {
                    x1: ax,
                    y1: ay,
                    x2: bx + bw / 2,
                    y2: by + bh / 2,
                    stroke: theme.border,
                    'stroke-width': '1.3',
                }),
            );

            g.appendChild(
                createSvgEl('rect', {
                    x: bx,
                    y: by,
                    width: bw,
                    height: bh,
                    rx: '3',
                    fill: theme.bg,
                    stroke: isSelected ? '#4f46e5' : theme.border,
                    'stroke-width': isSelected ? '1.8' : '1.2',
                }),
            );

            const fontSize = parseFloat(c.font_size) || 5.5;
            if (c.title) {
                const titleEl = createSvgEl('text', {
                    x: bx + 4,
                    y: by + fontSize + 2,
                    'font-family': CAD_FONT_FAMILY,
                    'font-size': String(fontSize),
                    'font-weight': '700',
                    fill: theme.text,
                    'pointer-events': 'none',
                });
                titleEl.textContent = c.title;
                g.appendChild(titleEl);
            }

            const lines = String(c.body || '').split('\n').slice(0, 3);
            lines.forEach((line, idx) => {
                const yOff = (c.title ? fontSize * 2 + 3 : fontSize + 3) + idx * (fontSize + 1.5);
                const lineEl = createSvgEl('text', {
                    x: bx + 4,
                    y: by + yOff,
                    'font-family': CAD_FONT_FAMILY,
                    'font-size': String(Math.max(4, fontSize - 0.5)),
                    fill: theme.text,
                    'pointer-events': 'none',
                });
                lineEl.textContent = line;
                g.appendChild(lineEl);
            });

            const anchorHandle = createSvgEl('circle', {
                cx: ax,
                cy: ay,
                r: isSelected ? '3.5' : '2.2',
                fill: theme.border,
                stroke: '#ffffff',
                'stroke-width': '0.9',
                class: 'cursor-crosshair',
            });
            anchorHandle.addEventListener('mousedown', (e) => {
                if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
                e.stopPropagation();
                hooks.onCalloutAnchorMouseDown?.(e, c);
            });
            g.appendChild(anchorHandle);

            g.addEventListener('mousedown', (e) => hooks.onCalloutMouseDown?.(e, c));
            layer.appendChild(g);
        });
    }

    function renderDraftOverlay(previewEnd = null) {
        const layers = ensureLayers();
        if (!layers) return;
        layers.overlays.replaceChildren();

        const wps = ctx.state.drawingWaypoints || [];
        if (wps.length === 0) return;

        const allPts = previewEnd ? [...wps, previewEnd] : wps;
        if (allPts.length >= 2) {
            layers.overlays.appendChild(
                createSvgEl('polyline', {
                    points: allPts.map((p) => `${p.x},${p.y}`).join(' '),
                    fill: 'none',
                    stroke: '#4f46e5',
                    'stroke-width': '2.4',
                    'stroke-dasharray': '4 3',
                    'pointer-events': 'none',
                }),
            );
        }

        wps.forEach((p, idx) => {
            layers.overlays.appendChild(
                createSvgEl('circle', {
                    cx: p.x,
                    cy: p.y,
                    r: idx === 0 ? '4.5' : '3.5',
                    fill: idx === 0 ? '#10b981' : '#4f46e5',
                    stroke: '#ffffff',
                    'stroke-width': '1.2',
                    'pointer-events': 'none',
                }),
            );
        });
    }

    function renderAll() {
        const layers = ensureLayers();
        if (!layers) return;
        renderBoothReference(layers.booths);
        renderRoutes(layers.routes);
        renderPoints(layers.points);
        renderCallouts(layers.callouts);
        renderDraftOverlay();
    }

    return {
        renderAll,
        renderDraftOverlay,
    };
}
