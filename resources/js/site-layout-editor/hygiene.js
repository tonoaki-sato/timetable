import { CAD_FONT_FAMILY, HYGIENE_RADIUS_PT } from './constants.js';
import { createSvgEl, ensureLayers } from './svg-renderer.js';

/**
 * 20m 衛生サークル描画 & 赤枠ブース圏外・店内手洗い例外・三方幕不足・消火器ラベル描画を実行する
 */
export function renderHygieneCirclesAndCheck(ctx) {
    const layers = ensureLayers(ctx);
    if (!layers) return;
    layers.hygiene.replaceChildren();

    const { placements, showHygiene } = ctx.state;
    const { iconDefinitions } = ctx;
    const { hygieneStatus, hygieneWarningList } = ctx.dom;

    const waters = placements.filter((p) => {
        const def = iconDefinitions[p.shape_type];
        return p.shape_type === 'water_supply' || (def && def.has_hygiene_circle);
    });
    const redBooths = placements.filter((p) => {
        if (p.layout_item) {
            return p.layout_item.category === 'goza_outdoor_cooking';
        }
        const def = iconDefinitions[p.shape_type];
        return p.color_theme === 'red' && p.shape_type !== 'area_note' && (!def || def.is_hygiene_target !== false);
    });

    if (showHygiene) {
        waters.forEach((w) => {
            if (w.show_hygiene_circle === false) return;
            const cx = parseFloat(w.pos_x) + parseFloat(w.width) / 2;
            const cy = parseFloat(w.pos_y) + parseFloat(w.height) / 2;
            const startDeg = parseInt(w.arc_start_angle ?? 0, 10);
            let endDeg = parseInt(w.arc_end_angle ?? 360, 10);
            if (endDeg <= startDeg) endDeg = startDeg + 360;

            if (endDeg - startDeg >= 360) {
                layers.hygiene.appendChild(
                    createSvgEl('circle', {
                        cx,
                        cy,
                        r: HYGIENE_RADIUS_PT,
                        fill: 'rgba(37, 99, 235, 0.04)',
                        stroke: '#2563eb',
                        'stroke-width': '0.5',
                        'stroke-dasharray': '3 2',
                        'pointer-events': 'none',
                    }),
                );
            } else {
                const rad1 = ((startDeg - 90) * Math.PI) / 180;
                const rad2 = ((endDeg - 90) * Math.PI) / 180;
                const x1 = cx + HYGIENE_RADIUS_PT * Math.cos(rad1);
                const y1 = cy + HYGIENE_RADIUS_PT * Math.sin(rad1);
                const x2 = cx + HYGIENE_RADIUS_PT * Math.cos(rad2);
                const y2 = cy + HYGIENE_RADIUS_PT * Math.sin(rad2);
                const largeArc = endDeg - startDeg > 180 ? 1 : 0;
                layers.hygiene.appendChild(
                    createSvgEl('path', {
                        d: `M ${x1.toFixed(2)} ${y1.toFixed(2)} A ${HYGIENE_RADIUS_PT} ${HYGIENE_RADIUS_PT} 0 ${largeArc} 1 ${x2.toFixed(2)} ${y2.toFixed(2)}`,
                        fill: 'none',
                        stroke: '#2563eb',
                        'stroke-width': '0.5',
                        'stroke-dasharray': '3 2',
                        'pointer-events': 'none',
                    }),
                );
            }
        });

        // 紐づく配置に消火器割当がある場合、図面上に消火器コードラベルを描画
        placements.forEach((p) => {
            const exCode = p.layout_item?.extinguisher_allocation?.extinguisher_code;
            if (!exCode) return;

            const lx = parseFloat(p.pos_x) + parseFloat(p.width) - 1;
            const ly = parseFloat(p.pos_y) - 1.2;
            const label = createSvgEl('text', {
                x: lx,
                y: ly,
                'text-anchor': 'end',
                'font-family': CAD_FONT_FAMILY,
                'font-size': '4.2px',
                'font-weight': 'bold',
                'text-rendering': 'geometricPrecision',
                'paint-order': 'stroke fill',
                stroke: '#ffffff',
                'stroke-width': '0.8',
                'stroke-linejoin': 'round',
                fill: '#b91c1c',
                'pointer-events': 'none',
            });
            label.textContent = exCode;
            layers.hygiene.appendChild(label);
        });
    }

    // 圏外赤枠ブース・店内手洗い例外・三方幕不足チェック
    const outOfRange = [];
    const inStoreHandwashCovered = [];
    const missingScreenWarnings = [];

    redBooths.forEach((b) => {
        const li = b.layout_item;
        const app = li?.goza_application;
        const hasInStoreHandwash = Boolean(li?.has_in_store_handwash || app?.has_in_store_handwash);

        if (app) {
            const itemCategory = li?.category || '';
            const needsScreen = itemCategory === 'goza_outdoor_cooking'
                || (itemCategory === '' && Boolean(app.needs_three_side_screen));
            const bringsOwnScreen = Boolean(app.brings_own_screen);
            const hasRentedScreen = Array.isArray(app.equipments)
                && app.equipments.some(
                    (eq) => Number(eq.requested_qty) > 0 && eq.rental_item?.equipment?.category === 'goza_screen',
                );
            if (needsScreen && !bringsOwnScreen && !hasRentedScreen) {
                missingScreenWarnings.push(b);
            }
        }

        if (hasInStoreHandwash) {
            inStoreHandwashCovered.push(b);
            return;
        }

        const bx = parseFloat(b.pos_x) + parseFloat(b.width) / 2;
        const by = parseFloat(b.pos_y) + parseFloat(b.height) / 2;
        const covered = waters.some((w) => {
            const wx = parseFloat(w.pos_x) + parseFloat(w.width) / 2;
            const wy = parseFloat(w.pos_y) + parseFloat(w.height) / 2;
            return Math.hypot(bx - wx, by - wy) <= HYGIENE_RADIUS_PT;
        });
        if (!covered) outOfRange.push(b);
    });

    if (hygieneStatus && hygieneWarningList) {
        hygieneWarningList.replaceChildren();
        if (waters.length === 0 && inStoreHandwashCovered.length === 0) {
            hygieneStatus.textContent = '手洗い設備が配置されていません。';
        } else if (outOfRange.length === 0 && missingScreenWarnings.length === 0) {
            const exceptionNote = inStoreHandwashCovered.length > 0 ? `（うち店内手洗い対応 ${inStoreHandwashCovered.length} 件）` : '';
            hygieneStatus.textContent = `✓ 全 ${redBooths.length} 件の赤枠ブースが20m圏内または店内手洗い対応です${exceptionNote}。`;
        } else {
            const messages = [];
            if (outOfRange.length > 0) {
                messages.push(`20m圏外 ${outOfRange.length} 件`);
            }
            if (missingScreenWarnings.length > 0) {
                messages.push(`三方幕未確保 ${missingScreenWarnings.length} 件`);
            }
            const exceptionNote = inStoreHandwashCovered.length > 0 ? ` ／ 店内手洗い例外 ${inStoreHandwashCovered.length} 件` : '';
            hygieneStatus.textContent = `⚠️ 要確認（${messages.join('・')}${exceptionNote}）：`;

            outOfRange.forEach((b) => {
                const li = document.createElement('li');
                li.textContent = `• [20m圏外] ${b.display_text || '無題'} (X:${Math.round(b.pos_x)}, Y:${Math.round(b.pos_y)})`;
                hygieneWarningList.appendChild(li);
            });

            missingScreenWarnings.forEach((b) => {
                const li = document.createElement('li');
                li.textContent = `• [三方幕不足] ${b.display_text || '無題'}`;
                hygieneWarningList.appendChild(li);
            });
        }
    }
}
