import { CAD_FONT_FAMILY } from '../../../shared/svg-map-viewport.js';
import { populateCalloutGroup } from '../../shared/callout-renderer.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

export function createSvgEl(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, String(v)));
    return el;
}

export function getRouteLabelAnchor(route) {
    if (route.label_pos_x !== null && route.label_pos_x !== undefined && route.label_pos_y !== null && route.label_pos_y !== undefined) {
        return { x: parseFloat(route.label_pos_x), y: parseFloat(route.label_pos_y), manual: true };
    }
    const wps = Array.isArray(route.waypoints) ? route.waypoints : [];
    if (wps.length === 0) return { x: 0, y: 0, manual: false };
    const mid = wps[Math.floor(wps.length / 2)];
    return { x: parseFloat(mid.x) || 0, y: parseFloat(mid.y) || 0, manual: false };
}

export function createLogisticsRenderer(ctx, hooks) {
    function ensureLayers() {
        const svg = ctx.dom.svgContainer.querySelector('svg');
        if (!svg) return null;
        svg.setAttribute('shape-rendering', 'geometricPrecision');
        svg.setAttribute('text-rendering', 'geometricPrecision');

        let root = svg.querySelector('#logistics-route-map-layer');
        if (!root) {
            root = createSvgEl('g', { id: 'logistics-route-map-layer' });
            svg.appendChild(root);
            [
                'layer-booth-reference',
                'layer-logistics-routes',
                'layer-logistics-points',
                'layer-logistics-route-labels',
                'layer-logistics-callouts',
                'layer-logistics-overlays',
            ].forEach((id) => root.appendChild(createSvgEl('g', { id })));
        }

        return {
            booths: root.querySelector('#layer-booth-reference'),
            routes: root.querySelector('#layer-logistics-routes'),
            points: root.querySelector('#layer-logistics-points'),
            labels: root.querySelector('#layer-logistics-route-labels'),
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
            'stroke-linejoin': 'round',
            'paint-order': 'stroke fill',
            'pointer-events': 'none',
        });
        text.textContent = textStr;
        return text;
    }

    function drawArrowHead(g, p1, p2, colorHex, size, opacity = '1') {
        const dx = p2.x - p1.x;
        const dy = p2.y - p1.y;
        const len = Math.hypot(dx, dy);
        if (len < 0.5) return;
        const ux = dx / len;
        const uy = dy / len;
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
                opacity,
            }),
        );
    }

    /**
     * DOM インプレース更新で経路線・矢印・頂点ハンドルを描画
     */
    function renderRoutes(layer) {
        const filterPhase = ctx.state.activePhaseFilter;
        const existingById = new Map();
        layer.querySelectorAll('g.logistics-route-node[data-route-id]').forEach((el) => {
            existingById.set(Number(el.dataset.routeId), el);
        });

        const activeIds = new Set(ctx.state.routes.map((r) => r.id));
        existingById.forEach((el, id) => {
            if (!activeIds.has(id)) el.remove();
        });

        ctx.state.routes.forEach((route) => {
            const wps = Array.isArray(route.waypoints) ? route.waypoints : [];
            if (wps.length < 2) return;

            const isSelected = ctx.state.selected?.kind === 'route' && ctx.state.selected.id === route.id;
            const phaseMatch = filterPhase === 'all' || route.day_phase === filterPhase || isSelected;
            const colorHex = route.color_hex || '#2563eb';
            const sw = Math.max(1, parseFloat(route.stroke_width) || 2.5);
            const ptsStr = wps.map((w) => `${w.x},${w.y}`).join(' ');

            let g = existingById.get(route.id);
            if (!g) {
                const rid = route.id;
                const resolveCurrent = () => ctx.state.routes.find((it) => it.id === rid) || route;
                g = createSvgEl('g', {
                    class: 'logistics-route-node cursor-pointer',
                    'data-route-id': rid,
                });
                g.addEventListener('mousedown', (e) => {
                    const roleEl = e.target?.closest?.('[data-route-role]');
                    const role = roleEl?.dataset?.routeRole;
                    const current = resolveCurrent();
                    if (role === 'vertex') {
                        const vIdx = parseInt(roleEl.dataset.vertexIdx || '0', 10);
                        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
                        e.stopPropagation();
                        hooks.onVertexMouseDown?.(e, current, vIdx);
                    } else if (role === 'segment') {
                        // click で挿入する
                    } else {
                        hooks.onRouteMouseDown?.(e, current);
                    }
                });
                g.addEventListener('click', (e) => {
                    const roleEl = e.target?.closest?.('[data-route-role]');
                    if (roleEl?.dataset?.routeRole === 'segment') {
                        if (ctx.state.toolMode !== 'select') return;
                        e.stopPropagation();
                        const segIdx = parseInt(roleEl.dataset.segIdx || '0', 10);
                        hooks.onSegmentInsertVertex?.(e, resolveCurrent(), segIdx);
                    }
                });
                g.addEventListener('dblclick', (e) => {
                    const roleEl = e.target?.closest?.('[data-route-role]');
                    if (roleEl?.dataset?.routeRole === 'vertex') {
                        e.stopPropagation();
                        const vIdx = parseInt(roleEl.dataset.vertexIdx || '0', 10);
                        hooks.onVertexDblClick?.(e, resolveCurrent(), vIdx);
                    }
                });
                g.addEventListener('mouseenter', (e) => hooks.onRouteHover?.(e, resolveCurrent()));
                g.addEventListener('mousemove', (e) => hooks.onRouteHover?.(e, resolveCurrent()));
                g.addEventListener('mouseleave', () => hooks.onHoverLeave?.());
                layer.appendChild(g);
            }

            g.setAttribute('opacity', phaseMatch ? '1' : '0.18');
            g.setAttribute('pointer-events', phaseMatch ? 'auto' : 'none');

            const frag = document.createDocumentFragment();

            // 当たり判定用太め透明線
            frag.appendChild(
                createSvgEl('polyline', {
                    points: ptsStr,
                    fill: 'none',
                    stroke: 'rgba(255,255,255,0.01)',
                    'stroke-width': String(Math.max(11, sw + 8)),
                    'stroke-linejoin': 'round',
                    'stroke-linecap': 'round',
                }),
            );

            // 選択リングまたは白ハロー
            frag.appendChild(
                createSvgEl('polyline', {
                    points: ptsStr,
                    fill: 'none',
                    stroke: isSelected ? '#4f46e5' : '#ffffff',
                    'stroke-width': String(sw + (isSelected ? 4.4 : 2.2)),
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
            else if (route.stroke_style === 'dotted') lineAttrs['stroke-dasharray'] = '1.8 3.2';
            frag.appendChild(createSvgEl('polyline', lineAttrs));

            // 長区間の中間矢印
            for (let i = 0; i < wps.length - 1; i++) {
                const p1 = wps[i];
                const p2 = wps[i + 1];
                if (Math.hypot(p2.x - p1.x, p2.y - p1.y) >= 56 && i < wps.length - 2) {
                    drawArrowHead(frag, p1, { x: (p1.x + p2.x) / 2, y: (p1.y + p2.y) / 2 }, colorHex, sw + 2.2);
                }
            }

            // 終端矢印
            drawArrowHead(frag, wps[wps.length - 2], wps[wps.length - 1], colorHex, Math.max(6.2, sw * 2.5));

            // 選択中の線分・頂点ハンドル
            if (isSelected) {
                for (let i = 0; i < wps.length - 1; i++) {
                    frag.appendChild(
                        createSvgEl('line', {
                            x1: wps[i].x,
                            y1: wps[i].y,
                            x2: wps[i + 1].x,
                            y2: wps[i + 1].y,
                            stroke: 'rgba(99,102,241,0.01)',
                            'stroke-width': '10',
                            class: 'cursor-copy',
                            'data-route-role': 'segment',
                            'data-seg-idx': i,
                        }),
                    );
                }

                wps.forEach((wp, idx) => {
                    frag.appendChild(
                        createSvgEl('circle', {
                            cx: wp.x,
                            cy: wp.y,
                            r: '4.1',
                            fill: idx === 0 ? '#10b981' : idx === wps.length - 1 ? colorHex : '#ffffff',
                            stroke: '#4f46e5',
                            'stroke-width': '1.6',
                            class: 'cursor-move',
                            'data-route-role': 'vertex',
                            'data-vertex-idx': idx,
                        }),
                    );
                });
            }

            g.replaceChildren(frag);
        });
    }

    /**
     * 経路ラベル・丸番号バッジ・機材バッジ（手動ドラッグ位置対応・インプレース更新）
     */
    function renderRouteLabels(layer) {
        const filterPhase = ctx.state.activePhaseFilter;
        const existingById = new Map();
        layer.querySelectorAll('g.logistics-route-label-node[data-route-id]').forEach((el) => {
            existingById.set(Number(el.dataset.routeId), el);
        });

        const activeIds = new Set(ctx.state.routes.map((r) => r.id));
        existingById.forEach((el, id) => {
            if (!activeIds.has(id)) el.remove();
        });

        ctx.state.routes.forEach((route) => {
            const wps = Array.isArray(route.waypoints) ? route.waypoints : [];
            if (wps.length < 2) return;

            const isSelected = ctx.state.selected?.kind === 'route' && ctx.state.selected.id === route.id;
            const phaseMatch = filterPhase === 'all' || route.day_phase === filterPhase || isSelected;
            const colorHex = route.color_hex || '#2563eb';
            const anchor = getRouteLabelAnchor(route);
            const bx = anchor.x;
            const by = anchor.y;

            let g = existingById.get(route.id);
            if (!g) {
                const rid = route.id;
                const resolveCurrent = () => ctx.state.routes.find((it) => it.id === rid) || route;
                g = createSvgEl('g', {
                    class: 'logistics-route-label-node cursor-move select-none',
                    'data-route-id': rid,
                    'data-route-role': 'label',
                });
                g.addEventListener('mousedown', (e) => {
                    if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
                    e.stopPropagation();
                    hooks.onRouteLabelMouseDown?.(e, resolveCurrent());
                });
                g.addEventListener('dblclick', (e) => {
                    e.stopPropagation();
                    hooks.onRouteLabelDblClick?.(e, resolveCurrent());
                });
                g.addEventListener('mouseenter', (e) => hooks.onRouteHover?.(e, resolveCurrent()));
                g.addEventListener('mousemove', (e) => hooks.onRouteHover?.(e, resolveCurrent()));
                g.addEventListener('mouseleave', () => hooks.onHoverLeave?.());
                layer.appendChild(g);
            }

            g.setAttribute('opacity', phaseMatch ? '1' : '0.18');
            g.setAttribute('pointer-events', phaseMatch ? 'auto' : 'none');

            const frag = document.createDocumentFragment();

            // 手動移動時は経路中点との薄い引出線を描画
            if (anchor.manual) {
                const mid = wps[Math.floor(wps.length / 2)];
                frag.appendChild(
                    createSvgEl('line', {
                        x1: mid.x,
                        y1: mid.y,
                        x2: bx,
                        y2: by,
                        stroke: colorHex,
                        'stroke-width': '0.7',
                        'stroke-dasharray': '2 2',
                        opacity: '0.65',
                        'pointer-events': 'none',
                    }),
                );
            }

            // 丸番号バッジ
            frag.appendChild(
                createSvgEl('circle', {
                    cx: bx,
                    cy: by,
                    r: '6.6',
                    fill: colorHex,
                    stroke: isSelected ? '#4f46e5' : '#ffffff',
                    'stroke-width': isSelected ? '2.0' : '1.4',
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
            frag.appendChild(numTxt);

            // 情報ラベル（白背景ピル）
            const timeRange = [route.start_time, route.end_time].filter(Boolean).join('-');
            const opTag = route.operator_label ? ` [${route.operator_label}]` : '';
            const line1 = `${route.day_phase_short_label || ''} ${timeRange} ${route.title || ''}${opTag}`.replace(/\s+/g, ' ').trim();
            frag.appendChild(createHaloText(bx, by - 9, line1, { fontSize: '5.5', fill: '#0f172a', haloWidth: '2.4' }));

            if (ctx.state.showEqBadges && Array.isArray(route.equipments) && route.equipments.length > 0) {
                const eqText = route.equipments
                    .slice(0, 2)
                    .map((eq) => `${eq.equipment_name}×${eq.quantity}`)
                    .join(' / ');
                const suffix = route.equipments.length > 2 ? ` 他${route.equipments.length - 2}件` : '';
                frag.appendChild(createHaloText(bx, by + 13.5, `📦 ${eqText}${suffix}`, { fontSize: '4.9', fill: '#312e81', haloWidth: '2.4' }));
            }

            g.replaceChildren(frag);
        });
    }

    /**
     * 拠点ポイント描画（インプレース更新）
     */
    function renderPoints(layer) {
        const existingById = new Map();
        layer.querySelectorAll('g.logistics-point-node[data-point-id]').forEach((el) => {
            existingById.set(Number(el.dataset.pointId), el);
        });

        const activeIds = new Set(ctx.state.points.map((p) => p.id));
        existingById.forEach((el, id) => {
            if (!activeIds.has(id)) el.remove();
        });

        ctx.state.points.forEach((pt) => {
            const x = parseFloat(pt.pos_x) || 0;
            const y = parseFloat(pt.pos_y) || 0;
            const col = pt.color_hex || '#d97706';
            const isSelected = ctx.state.selected?.kind === 'point' && ctx.state.selected.id === pt.id;

            let g = existingById.get(pt.id);
            if (!g) {
                const pid = pt.id;
                const resolveCurrent = () => ctx.state.points.find((it) => it.id === pid) || pt;
                g = createSvgEl('g', {
                    class: 'logistics-point-node cursor-move',
                    'data-point-id': pid,
                });
                g.addEventListener('mousedown', (e) => hooks.onPointMouseDown?.(e, resolveCurrent()));
                g.addEventListener('mouseenter', (e) => hooks.onPointHover?.(e, resolveCurrent()));
                g.addEventListener('mousemove', (e) => hooks.onPointHover?.(e, resolveCurrent()));
                g.addEventListener('mouseleave', () => hooks.onHoverLeave?.());
                layer.appendChild(g);
            }

            const frag = document.createDocumentFragment();
            if (isSelected) {
                frag.appendChild(createSvgEl('circle', { cx: x, cy: y, r: '10', fill: 'none', stroke: '#4f46e5', 'stroke-width': '1.6', 'stroke-dasharray': '2.5 1.5' }));
            }
            frag.appendChild(createSvgEl('circle', { cx: x, cy: y, r: '6.2', fill: col, stroke: '#ffffff', 'stroke-width': '1.5' }));
            frag.appendChild(createSvgEl('circle', { cx: x, cy: y, r: '2.1', fill: '#ffffff', 'pointer-events': 'none' }));
            const prefix = pt.point_type_short_label ? `[${pt.point_type_short_label}] ` : '';
            frag.appendChild(createHaloText(x, y - 9.5, `${prefix}${pt.label || '拠点'}`, { fontSize: '5.8', fill: '#0f172a', haloWidth: '2.4' }));
            g.replaceChildren(frag);
        });
    }

    function renderCallouts(layer) {
        const existingById = new Map();
        layer.querySelectorAll('g.logistics-callout-node[data-callout-id]').forEach((el) => {
            existingById.set(Number(el.dataset.calloutId), el);
        });

        const activeIds = new Set(ctx.state.callouts.map((c) => c.id));
        existingById.forEach((el, id) => {
            if (!activeIds.has(id)) el.remove();
        });

        ctx.state.callouts.forEach((c) => {
            const isSelected = ctx.state.selected?.kind === 'callout' && ctx.state.selected.id === c.id;
            let g = existingById.get(c.id);
            if (!g) {
                const cid = c.id;
                const resolveCurrent = () => ctx.state.callouts.find((item) => item.id === cid) || c;
                g = createSvgEl('g', {
                    class: 'logistics-callout-node cursor-move select-none',
                    'data-callout-id': cid,
                });
                g.addEventListener('mousedown', (e) => {
                    const role = e.target?.closest?.('[data-callout-role]')?.dataset?.calloutRole;
                    const current = resolveCurrent();
                    if (role === 'anchor') {
                        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
                        e.stopPropagation();
                        hooks.onCalloutAnchorMouseDown?.(e, current);
                    } else if (role === 'resize') {
                        if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
                        e.stopPropagation();
                        hooks.onCalloutResizeMouseDown?.(e, current);
                    } else {
                        hooks.onCalloutMouseDown?.(e, current);
                    }
                });
                g.addEventListener('dblclick', (e) => hooks.onCalloutDblClick?.(e, resolveCurrent()));
                layer.appendChild(g);
            }
            populateCalloutGroup(g, c, isSelected, { showHandles: isSelected, interactive: true });
        });
    }

    function renderDraftOverlay(previewEnd = null, snapHint = null, angleGuideOrigin = null) {
        const layers = ensureLayers();
        if (!layers) return;
        layers.overlays.replaceChildren();

        const wps = ctx.state.drawingWaypoints || [];

        if (angleGuideOrigin && previewEnd) {
            layers.overlays.appendChild(
                createSvgEl('line', {
                    x1: angleGuideOrigin.x,
                    y1: angleGuideOrigin.y,
                    x2: previewEnd.x,
                    y2: previewEnd.y,
                    stroke: '#06b6d4',
                    'stroke-width': '1.2',
                    'stroke-dasharray': '3 2',
                    'pointer-events': 'none',
                }),
            );
        }

        if (wps.length > 0) {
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
                drawArrowHead(layers.overlays, allPts[allPts.length - 2], allPts[allPts.length - 1], '#4f46e5', 6.5, '0.85');
            }

            wps.forEach((p, idx) => {
                layers.overlays.appendChild(
                    createSvgEl('circle', {
                        cx: p.x,
                        cy: p.y,
                        r: idx === 0 ? '4.6' : '3.5',
                        fill: idx === 0 ? '#10b981' : '#4f46e5',
                        stroke: '#ffffff',
                        'stroke-width': '1.2',
                        'pointer-events': 'none',
                    }),
                );
            });
        }

        if (snapHint) {
            const sx = parseFloat(snapHint.pos_x) || 0;
            const sy = parseFloat(snapHint.pos_y) || 0;
            layers.overlays.appendChild(
                createSvgEl('circle', {
                    cx: sx,
                    cy: sy,
                    r: '11.5',
                    fill: 'rgba(6,182,212,0.16)',
                    stroke: '#06b6d4',
                    'stroke-width': '1.8',
                    'pointer-events': 'none',
                }),
            );
            layers.overlays.appendChild(createHaloText(sx, sy + 16, `🧲 ${snapHint.label || '拠点'}`, { fontSize: '5.2', fill: '#0e7490' }));
        }
    }

    function renderAll() {
        const layers = ensureLayers();
        if (!layers) return;
        renderBoothReference(layers.booths);
        renderRoutes(layers.routes);
        renderPoints(layers.points);
        renderRouteLabels(layers.labels);
        renderCallouts(layers.callouts);
        renderDraftOverlay();
    }

    return {
        renderAll,
        renderDraftOverlay,
    };
}
