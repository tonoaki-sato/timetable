import { renderPreviewCallouts } from '../site-map-editor/shared/callout-renderer.js';
import { CAD_FONT_FAMILY, createSvgEl } from '../site-map-editor/shared/svg-dom.js';
import { escapeHtml } from '../utils/html.js';

export function renderViewerOverlay(svg, mapType, data, scaleRatio) {
    if (!svg) return;
    let overlay = svg.querySelector('#viewer-overlay-layer');
    if (overlay) overlay.remove();
    overlay = createSvgEl('g', { id: 'viewer-overlay-layer', 'pointer-events': 'none' });
    svg.appendChild(overlay);

    if (mapType === 'booth_facility') {
        renderBoothFacilityOverlay(overlay, data, scaleRatio);
    } else if (mapType === 'cone') {
        renderConeOverlay(overlay, data, scaleRatio);
    } else if (mapType === 'logistics_route') {
        renderLogisticsOverlay(overlay, data);
    }
}

function renderBoothFacilityOverlay(overlay, data, scaleRatio) {
    const placements = Array.isArray(data.placements) ? data.placements : [];
    const colors = {
        red: { fill: '#fef2f2', stroke: '#dc2626' },
        green: { fill: '#f0fdf4', stroke: '#16a34a' },
        black: { fill: '#f8fafc', stroke: '#0f172a' },
        cyan: { fill: '#ecfeff', stroke: '#06b6d4' },
        orange: { fill: '#fff7ed', stroke: '#f97316' },
        blue: { fill: '#eff6ff', stroke: '#2563eb' },
    };
    const resolvePreviewColor = (colorTheme) => {
        if (colorTheme && colors[colorTheme]) {
            return colors[colorTheme];
        }
        if (typeof colorTheme === 'string' && /^#[0-9a-fA-F]{6}$/.test(colorTheme)) {
            return { fill: '#ffffff', stroke: colorTheme.toLowerCase() };
        }
        return colors.black;
    };

    placements.forEach((p) => {
        const x = parseFloat(p.pos_x) || 0;
        const y = parseFloat(p.pos_y) || 0;
        const w = parseFloat(p.width) || 12;
        const h = parseFloat(p.height) || 12;
        const rot = parseInt(p.rotation, 10) || 0;
        const theme = resolvePreviewColor(p.color_theme);
        const g = createSvgEl('g');
        if (rot !== 0) {
            g.setAttribute('transform', `rotate(${rot} ${x + w / 2} ${y + h / 2})`);
        }
        if (p.has_hygiene_circle && p.show_hygiene_circle !== false) {
            g.appendChild(
                createSvgEl('circle', {
                    cx: x + w / 2,
                    cy: y + h / 2,
                    r: 20 * scaleRatio,
                    fill: 'rgba(14, 165, 233, 0.08)',
                    stroke: '#0284c7',
                    'stroke-width': '0.6',
                    'stroke-dasharray': '2 2',
                }),
            );
        }
        g.appendChild(
            createSvgEl('rect', {
                x,
                y,
                width: w,
                height: h,
                rx: '1',
                fill: theme.fill,
                stroke: theme.stroke,
                'stroke-width': '0.8',
            }),
        );
        if (p.display_text) {
            g.appendChild(
                createSvgEl(
                    'text',
                    {
                        x: x + w / 2,
                        y: y + h / 2 + 1.5,
                        'text-anchor': 'middle',
                        'font-family': CAD_FONT_FAMILY,
                        'font-size': p.font_size || 4.5,
                        'font-weight': '700',
                        fill: '#0f172a',
                        stroke: '#ffffff',
                        'stroke-width': '1.2',
                        'paint-order': 'stroke fill',
                    },
                    p.display_text,
                ),
            );
        }
        overlay.appendChild(g);
    });

    const callouts = Array.isArray(data.callouts) ? data.callouts : [];
    if (callouts.length > 0) {
        renderPreviewCallouts(overlay, callouts);
    }
}

function renderConeOverlay(overlay, data, scaleRatio) {
    const cones = Array.isArray(data.cones) ? data.cones : [];
    const bars = Array.isArray(data.bars) ? data.bars : [];
    const barricades = Array.isArray(data.barricades) ? data.barricades : [];
    const callouts = Array.isArray(data.callouts) ? data.callouts : [];
    const conesById = new Map(cones.map((c) => [c.id, c]));
    const colorHex = {
        red: '#dc2626',
        yellow: '#eab308',
        blue: '#2563eb',
        green: '#16a34a',
        orange: '#f97316',
    };

    bars.forEach((b) => {
        const s = conesById.get(b.start_cone_id);
        const e = conesById.get(b.end_cone_id);
        if (!s || !e) return;
        overlay.appendChild(
            createSvgEl('line', {
                x1: s.pos_x,
                y1: s.pos_y,
                x2: e.pos_x,
                y2: e.pos_y,
                stroke: b.bar_style === 'red_white' ? '#dc2626' : b.bar_style === 'blue_white' ? '#2563eb' : b.bar_style === 'green_white' ? '#16a34a' : '#eab308',
                'stroke-width': '2.4',
                'stroke-linecap': 'round',
            }),
        );
    });

    barricades.forEach((b) => {
        const x = parseFloat(b.pos_x) || 0;
        const y = parseFloat(b.pos_y) || 0;
        const w = Math.max(8, 1.2 * scaleRatio);
        const h = Math.max(3.5, 0.5 * scaleRatio);
        const rot = parseInt(b.rotation, 10) || 0;
        const g = createSvgEl('g');
        if (rot !== 0) g.setAttribute('transform', `rotate(${rot} ${x} ${y})`);
        g.appendChild(
            createSvgEl('rect', {
                x: x - w / 2,
                y: y - h / 2,
                width: w,
                height: h,
                rx: '0.8',
                fill: b.barricade_type === 'resin_pipe' ? '#dcfce7' : '#ffedd5',
                stroke: b.barricade_type === 'resin_pipe' ? '#16a34a' : '#ea580c',
                'stroke-width': '1',
            }),
        );
        overlay.appendChild(g);
    });

    cones.forEach((c) => {
        const r = Math.max(2.6, 0.2 * scaleRatio);
        overlay.appendChild(
            createSvgEl('circle', {
                cx: parseFloat(c.pos_x) || 0,
                cy: parseFloat(c.pos_y) || 0,
                r,
                fill: colorHex[c.color] || '#dc2626',
                stroke: '#ffffff',
                'stroke-width': '0.9',
            }),
        );
    });

    renderPreviewCallouts(overlay, callouts);
}

function renderLogisticsOverlay(overlay, data) {
    const points = Array.isArray(data.points) ? data.points : [];
    const routes = Array.isArray(data.routes) ? data.routes : [];
    const callouts = Array.isArray(data.callouts) ? data.callouts : [];

    points.forEach((pt) => {
        const x = parseFloat(pt.pos_x) || 0;
        const y = parseFloat(pt.pos_y) || 0;
        const col = pt.color_hex || '#d97706';
        overlay.appendChild(createSvgEl('circle', { cx: x, cy: y, r: '4.5', fill: col, stroke: '#ffffff', 'stroke-width': '1.2' }));
        if (pt.label) {
            overlay.appendChild(
                createSvgEl(
                    'text',
                    {
                        x,
                        y: y - 7,
                        'text-anchor': 'middle',
                        'font-family': CAD_FONT_FAMILY,
                        'font-size': '6',
                        'font-weight': '700',
                        fill: '#0f172a',
                        stroke: '#ffffff',
                        'stroke-width': '2',
                        'paint-order': 'stroke fill',
                    },
                    pt.label,
                ),
            );
        }
    });

    routes.forEach((route) => {
        const wps = Array.isArray(route.waypoints) ? route.waypoints : [];
        if (wps.length < 2) return;
        const col = route.color_hex || '#2563eb';
        const sw = Math.max(1.5, parseFloat(route.stroke_width) || 2.5);
        const ptsStr = wps.map((w) => `${w.x},${w.y}`).join(' ');

        overlay.appendChild(
            createSvgEl('polyline', {
                points: ptsStr,
                fill: 'none',
                stroke: '#ffffff',
                'stroke-width': String(sw + 1.8),
                'stroke-linejoin': 'round',
                'stroke-linecap': 'round',
            }),
        );
        const lineAttrs = {
            points: ptsStr,
            fill: 'none',
            stroke: col,
            'stroke-width': String(sw),
            'stroke-linejoin': 'round',
            'stroke-linecap': 'round',
        };
        if (route.stroke_style === 'dashed') lineAttrs['stroke-dasharray'] = '6 4';
        if (route.stroke_style === 'dotted') lineAttrs['stroke-dasharray'] = '1.8 3.2';
        overlay.appendChild(createSvgEl('polyline', lineAttrs));

        const prev = wps[wps.length - 2];
        const end = wps[wps.length - 1];
        const dx = end.x - prev.x;
        const dy = end.y - prev.y;
        const len = Math.hypot(dx, dy);
        if (len > 0.5) {
            const ux = dx / len;
            const uy = dy / len;
            const size = Math.max(6, sw * 2.4);
            const wing = size * 0.55;
            const bx = end.x - ux * size;
            const by = end.y - uy * size;
            overlay.appendChild(
                createSvgEl('polygon', {
                    points: `${end.x},${end.y} ${bx - uy * wing},${by + ux * wing} ${bx + uy * wing},${by - ux * wing}`,
                    fill: col,
                    stroke: '#ffffff',
                    'stroke-width': '0.9',
                }),
            );
        }

        const mid = wps[Math.floor(wps.length / 2)];
        const hasManual = route.label_pos_x !== null && route.label_pos_x !== undefined && route.label_pos_y !== null && route.label_pos_y !== undefined;
        const badgeX = hasManual ? parseFloat(route.label_pos_x) : parseFloat(mid.x) || 0;
        const badgeY = hasManual ? parseFloat(route.label_pos_y) : parseFloat(mid.y) || 0;

        if (hasManual) {
            overlay.appendChild(
                createSvgEl('line', {
                    x1: mid.x,
                    y1: mid.y,
                    x2: badgeX,
                    y2: badgeY,
                    stroke: col,
                    'stroke-width': '0.7',
                    'stroke-dasharray': '2 2',
                    opacity: '0.65',
                }),
            );
        }

        overlay.appendChild(createSvgEl('circle', { cx: badgeX, cy: badgeY, r: '6', fill: col, stroke: '#ffffff', 'stroke-width': '1.2' }));
        overlay.appendChild(
            createSvgEl(
                'text',
                {
                    x: badgeX,
                    y: badgeY + 2.2,
                    'text-anchor': 'middle',
                    'font-family': CAD_FONT_FAMILY,
                    'font-size': '6.5',
                    'font-weight': '700',
                    fill: '#ffffff',
                },
                String(route.step_number || ''),
            ),
        );

        const timeStr = [route.start_time, route.end_time].filter(Boolean).join('-');
        const opTag = route.operator_label ? ` [${route.operator_label}]` : '';
        const label = `${route.day_phase_short_label || ''} ${timeStr} ${route.title || ''}${opTag}`.replace(/\s+/g, ' ').trim();
        if (label) {
            overlay.appendChild(
                createSvgEl(
                    'text',
                    {
                        x: badgeX,
                        y: badgeY - 8.5,
                        'text-anchor': 'middle',
                        'font-family': CAD_FONT_FAMILY,
                        'font-size': '5.2',
                        'font-weight': '700',
                        fill: '#0f172a',
                        stroke: '#ffffff',
                        'stroke-width': '2',
                        'stroke-linejoin': 'round',
                        'paint-order': 'stroke fill',
                    },
                    label,
                ),
            );
        }
        if (Array.isArray(route.equipments) && route.equipments.length > 0) {
            const eqStr = route.equipments.slice(0, 2).map((eq) => `${eq.equipment_name}×${eq.quantity}`).join(' / ');
            const suffix = route.equipments.length > 2 ? ` 他${route.equipments.length - 2}件` : '';
            overlay.appendChild(
                createSvgEl(
                    'text',
                    {
                        x: badgeX,
                        y: badgeY + 12.5,
                        'text-anchor': 'middle',
                        'font-family': CAD_FONT_FAMILY,
                        'font-size': '4.6',
                        'font-weight': '700',
                        fill: '#312e81',
                        stroke: '#ffffff',
                        'stroke-width': '2',
                        'stroke-linejoin': 'round',
                        'paint-order': 'stroke fill',
                    },
                    `📦 ${eqStr}${suffix}`,
                ),
            );
        }
    });

    renderPreviewCallouts(overlay, callouts);
}

export function renderViewerLegend(container, mapType, data) {
    if (!container) return;
    const sum = data.summary || {};

    if (mapType === 'booth_facility') {
        const calloutsRow =
            (sum.callouts_count ?? 0) > 0
                ? `<div class="flex justify-between"><span>💬 吹き出し・メモ</span><span class="font-bold font-mono">${sum.callouts_count}件</span></div>`
                : '';
        container.innerHTML = `
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="flex justify-between"><span>合計配置数</span><span class="font-bold font-mono">${sum.total_placements ?? 0}件</span></div>
                <div class="flex justify-between"><span>🎪 ブース</span><span class="font-bold font-mono">${sum.booth_count ?? 0}件</span></div>
                <div class="flex justify-between"><span>🛠️ 設備・拠点</span><span class="font-bold font-mono">${sum.facility_count ?? 0}件</span></div>
                <div class="flex justify-between"><span>💧 給水設備</span><span class="font-bold font-mono">${sum.water_supply_count ?? 0}件</span></div>
                ${calloutsRow}
            </div>
        `;
        return;
    }

    if (mapType === 'cone') {
        container.innerHTML = `
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="flex justify-between"><span>🔺 カラーコーン</span><span class="font-bold font-mono">${sum.cones_count ?? 0}個</span></div>
                <div class="flex justify-between"><span>⚖️ ウェイト</span><span class="font-bold font-mono">${sum.weights_count ?? 0}個</span></div>
                <div class="flex justify-between"><span>➖ コーンバー</span><span class="font-bold font-mono">${sum.bars_count ?? 0}本</span></div>
                <div class="flex justify-between"><span>🟧 A型バリケード</span><span class="font-bold font-mono">${sum.barricades_type_a_count ?? 0}台</span></div>
                <div class="flex justify-between"><span>🟩 樹脂製バリケード</span><span class="font-bold font-mono">${sum.barricades_resin_pipe_count ?? 0}台</span></div>
                <div class="flex justify-between"><span>💬 吹き出し</span><span class="font-bold font-mono">${sum.callouts_count ?? 0}件</span></div>
            </div>
        `;
        return;
    }

    if (mapType === 'logistics_route') {
        const routes = Array.isArray(data.routes) ? data.routes : [];
        const routeItemsHtml = routes
            .map((r) => {
                const eqList = (r.equipments || [])
                    .map((eq) => `${escapeHtml(eq.equipment_name)} ×${eq.quantity}${escapeHtml(eq.equipment_unit || '')}`)
                    .join('、');
                const timeStr = [r.start_time, r.end_time].filter(Boolean).join('-');
                const opTag = r.operator_label ? ` [${escapeHtml(r.operator_label)}]` : '';
                const ftLine = r.from_point_label || r.to_point_label
                    ? `<div class="text-[10px] text-slate-600">📍 ${escapeHtml(r.from_point_label || '（始点）')} → ${escapeHtml(r.to_point_label || '（終点）')}</div>`
                    : '';
                return `
                    <div class="p-2 bg-white border border-slate-200 rounded-lg space-y-1">
                        <div class="flex items-center space-x-1.5 font-bold text-slate-800">
                            <span class="viewer-step-badge inline-flex items-center justify-center w-5 h-5 rounded-full text-white text-[10px] font-mono shrink-0" data-color-hex="${escapeHtml(r.color_hex || '#2563eb')}">${escapeHtml(String(r.step_number || ''))}</span>
                            <span class="truncate">${escapeHtml(r.title || '')}</span>
                        </div>
                        <div class="text-[10px] text-slate-500">${escapeHtml(r.day_phase_short_label || '')} ${escapeHtml(timeStr)} / ${escapeHtml(r.direction_short_label || '')}${opTag}</div>
                        ${ftLine}
                        ${eqList ? `<div class="text-[10px] text-indigo-700 font-bold">📦 ${eqList}</div>` : ''}
                    </div>
                `;
            })
            .join('');

        container.innerHTML = `
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
                <div class="flex justify-between"><span>🛣️ 登録経路数</span><span class="font-bold font-mono">${sum.routes_count ?? 0}本</span></div>
                <div class="flex justify-between"><span>📍 拠点ポイント</span><span class="font-bold font-mono">${sum.points_count ?? 0}箇所</span></div>
                <div class="flex justify-between"><span>💬 吹き出し</span><span class="font-bold font-mono">${sum.callouts_count ?? 0}件</span></div>
                <div class="flex justify-between"><span>📦 割当機材明細</span><span class="font-bold font-mono">${sum.assigned_equipment_lines_count ?? 0}件</span></div>
            </div>
            <div class="space-y-1.5">${routeItemsHtml || '<p class="text-slate-400">登録された経路はありません。</p>'}</div>
        `;
        container.querySelectorAll('.viewer-step-badge').forEach((el) => {
            if (el.dataset.colorHex) {
                el.style.backgroundColor = el.dataset.colorHex;
            }
        });
    }
}
