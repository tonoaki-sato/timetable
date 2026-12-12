import { createSvgEl, ensureLayers } from './svg-renderer.js';

/**
 * 半径20m給水衛生チェック円のベクター描画と屋外調理ブース距離・三方幕監査
 * 半径は白地図の scaleRatio × 20m で動的算出する
 */
export function renderHygieneCirclesAndCheck(ctx) {
    const layers = ensureLayers(ctx);
    if (!layers) return;

    layers.hygiene.replaceChildren();
    const placements = ctx.state.placements;
    const hygieneRadius = (ctx.config.scaleRatio || 6.9) * 20;

    const waterSupplies = placements.filter((p) => Boolean(p.has_hygiene_circle) && p.show_hygiene_circle !== false);
    const outdoorCookBooths = placements.filter((p) => Boolean(p.is_hygiene_target));

    if (ctx.state.showHygiene) {
        waterSupplies.forEach((ws) => {
            const cx = parseFloat(ws.pos_x) + parseFloat(ws.width) / 2;
            const cy = parseFloat(ws.pos_y) + parseFloat(ws.height) / 2;
            let startDeg = parseInt(ws.arc_start_angle, 10) || 0;
            let endDeg = parseInt(ws.arc_end_angle, 10) || 360;
            if (endDeg <= startDeg) endDeg = startDeg + 360;

            if (endDeg - startDeg >= 360) {
                layers.hygiene.appendChild(
                    createSvgEl('circle', {
                        cx,
                        cy,
                        r: hygieneRadius,
                        fill: 'rgba(59, 130, 246, 0.05)',
                        stroke: '#2563eb',
                        'stroke-width': '0.9',
                        'stroke-dasharray': '3.5 2',
                        'pointer-events': 'none',
                    }),
                );
            } else {
                const a1 = ((startDeg - 90) * Math.PI) / 180;
                const a2 = ((endDeg - 90) * Math.PI) / 180;
                const x1 = cx + hygieneRadius * Math.cos(a1);
                const y1 = cy + hygieneRadius * Math.sin(a1);
                const x2 = cx + hygieneRadius * Math.cos(a2);
                const y2 = cy + hygieneRadius * Math.sin(a2);
                const largeArc = endDeg - startDeg > 180 ? 1 : 0;
                const d = `M ${cx} ${cy} L ${x1} ${y1} A ${hygieneRadius} ${hygieneRadius} 0 ${largeArc} 1 ${x2} ${y2} Z`;
                layers.hygiene.appendChild(
                    createSvgEl('path', {
                        d,
                        fill: 'rgba(59, 130, 246, 0.06)',
                        stroke: '#2563eb',
                        'stroke-width': '0.9',
                        'stroke-dasharray': '3.5 2',
                        'pointer-events': 'none',
                    }),
                );
            }
        });
    }

    const outOfRange = [];
    const missingScreen = [];

    outdoorCookBooths.forEach((b) => {
        const bx = parseFloat(b.pos_x) + parseFloat(b.width) / 2;
        const by = parseFloat(b.pos_y) + parseFloat(b.height) / 2;
        const gozaApp = b.booth_facility_master?.goza_application || null;
        const hasHandwashException = Boolean(gozaApp?.has_in_store_handwash);

        if (!hasHandwashException) {
            const covered = waterSupplies.some((ws) => {
                const wx = parseFloat(ws.pos_x) + parseFloat(ws.width) / 2;
                const wy = parseFloat(ws.pos_y) + parseFloat(ws.height) / 2;
                return Math.hypot(bx - wx, by - wy) <= hygieneRadius;
            });
            if (!covered) outOfRange.push(b);
        }

        if (gozaApp && gozaApp.needs_three_side_screen && !gozaApp.brings_own_screen) {
            const rentedScreen = (gozaApp.equipments || []).some((eq) => {
                return Number(eq.requested_qty) > 0 && eq.rental_item?.item_role === 'screen';
            });
            if (!rentedScreen) {
                missingScreen.push(b);
            }
        }
    });

    if (ctx.state.showHygiene) {
        outOfRange.forEach((b) => {
            const bx = parseFloat(b.pos_x);
            const by = parseFloat(b.pos_y);
            const bw = parseFloat(b.width);
            const bh = parseFloat(b.height);
            layers.hygiene.appendChild(
                createSvgEl('rect', {
                    x: bx - 1.5,
                    y: by - 1.5,
                    width: bw + 3,
                    height: bh + 3,
                    fill: 'none',
                    stroke: '#dc2626',
                    'stroke-width': '1.2',
                    'stroke-dasharray': '2 1',
                    'pointer-events': 'none',
                }),
            );
        });
    }

    const { hygieneStatusPill, hygieneAlertsList } = ctx.dom;
    if (hygieneStatusPill && hygieneAlertsList) {
        hygieneAlertsList.replaceChildren();
        const totalIssues = outOfRange.length + missingScreen.length;
        if (totalIssues === 0) {
            hygieneStatusPill.textContent = `OK (${outdoorCookBooths.length}件)`;
            hygieneStatusPill.className = 'px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono text-[10px]';
            const okEl = document.createElement('div');
            okEl.className = 'text-emerald-700 font-bold';
            okEl.textContent = '✓ 配置済みの屋外調理ブースはすべて20m圏内・三方幕条件を満たしています';
            hygieneAlertsList.appendChild(okEl);
        } else {
            hygieneStatusPill.textContent = `要確認 ${totalIssues}件`;
            hygieneStatusPill.className = 'px-1.5 py-0.5 rounded bg-red-50 text-red-700 border border-red-200 font-mono text-[10px] font-bold';
            outOfRange.forEach((b) => {
                const item = document.createElement('div');
                item.className = 'text-red-700 truncate';
                item.textContent = `• [20m圏外] ${b.display_text || '無題'} (X:${Math.round(b.pos_x)}, Y:${Math.round(b.pos_y)})`;
                hygieneAlertsList.appendChild(item);
            });
            missingScreen.forEach((b) => {
                const item = document.createElement('div');
                item.className = 'text-amber-700 truncate';
                item.textContent = `• [三方幕不足] ${b.display_text || '無題'}`;
                hygieneAlertsList.appendChild(item);
            });
        }
    }
}
