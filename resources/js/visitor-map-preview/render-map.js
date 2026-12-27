/**
 * 来場者マップ 仕上がりプレビュー SVG マップ描画
 * - CSS transform: scale() を使わず SVG の width/height 属性を DPR 整数スナップで直接更新（ボケ防止）
 * - VisitorMapVectorRenderer のピン半径・引き出し線ラベル・施設アイコン scale 計算式に 1:1 準拠
 */
import { applyRect, snapDpr } from './scale.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

function svgEl(tag, attrs = {}, text = null) {
    const node = document.createElementNS(SVG_NS, tag);
    Object.entries(attrs).forEach(([key, val]) => {
        if (val !== null && val !== undefined) {
            node.setAttribute(key, String(val));
        }
    });
    if (text !== null) {
        node.textContent = String(text);
    }
    return node;
}

function estimateTextWidthUnits(text, fontSizeUnits) {
    let units = 0;
    for (const ch of String(text || '')) {
        const code = ch.codePointAt(0) || 0;
        units += code > 0x7f ? 1.0 : 0.6;
    }
    return units * fontSizeUnits;
}

export function renderMapArea(containerEl, mapSvg, page, editor, layout, scale) {
    if (!containerEl || !mapSvg) {
        return;
    }
    const mapRect = page.map_rect;
    if (!mapRect) {
        return;
    }

    const mapMeta = editor.map || {};
    const section = page.section || 'north';
    const isTwoSide = layout.layout_template === 'two_side_split';
    const marginPt = Number(layout.margin_pt || 22.68);
    const mapWPt = Number(mapRect.width || 0);
    const mapHPt = Number(mapRect.height || 0);

    applyRect(containerEl, mapRect, marginPt, marginPt, scale);

    const vb = mapMeta.viewbox || { minX: 0, minY: 0, width: 960, height: 330 };
    const vbW = Math.max(1, Number(vb.width || 960));
    const vbH = Math.max(1, Number(vb.height || 330));

    const targetW = snapDpr(mapWPt * scale);
    const targetH = snapDpr(mapHPt * scale);
    mapSvg.setAttribute('viewBox', `${vb.minX} ${vb.minY} ${vbW} ${vbH}`);
    mapSvg.setAttribute('width', String(targetW));
    mapSvg.setAttribute('height', String(targetH));
    mapSvg.setAttribute('shape-rendering', 'geometricPrecision');
    mapSvg.setAttribute('text-rendering', 'geometricPrecision');
    mapSvg.style.width = `${targetW}px`;
    mapSvg.style.height = `${targetH}px`;
    mapSvg.replaceChildren();

    const uniformScale = Math.max(0.01, Math.min(mapWPt / vbW, mapHPt / vbH));

    // 1. ベースマップ
    const baseUrl = section === 'south' ? mapMeta.south_base_map_url : mapMeta.north_base_map_url;
    if (baseUrl) {
        mapSvg.appendChild(svgEl('image', {
            href: baseUrl,
            x: vb.minX,
            y: vb.minY,
            width: vbW,
            height: vbH,
            preserveAspectRatio: 'none',
        }));
    }

    // 2. スポット（引き出し線・ラベル角丸枠・丸ピン＋太字番号）
    const pinRadiusPt = Math.max(7.5, Math.min(14.5, 13.5 * uniformScale));
    const pinRadius = pinRadiusPt / uniformScale;
    const pinHalo = 1.2 / uniformScale;
    const leaderStrokeW = 0.85 / uniformScale;
    const labelFontSize = 6.2 / uniformScale;
    const labelHeight = 12.0 / uniformScale;
    const labelRx = 3.0 / uniformScale;
    const labelStrokeW = 0.7 / uniformScale;

    const pageSpots = (editor.spots || []).filter(
        (s) => (!isTwoSide || s.map_section === section) && s.show_on_map && s.pin_x !== null && s.pin_y !== null,
    );

    pageSpots.forEach((spot) => {
        const px = Number(spot.pin_x);
        const py = Number(spot.pin_y);
        const color = spot.is_cancelled ? '#94A3B8' : (spot.category_color || '#D9532F');

        if (spot.show_leader_line && spot.label_x !== null && spot.label_y !== null) {
            const lx = Number(spot.label_x);
            const ly = Number(spot.label_y);
            mapSvg.appendChild(svgEl('line', {
                x1: px,
                y1: py,
                x2: lx,
                y2: ly,
                stroke: color,
                'stroke-width': leaderStrokeW,
            }));

            const labelText = String(spot.effective_label || spot.label_text || '').trim();
            if (labelText !== '') {
                const maxLabelW = 86.0 / uniformScale;
                const estW = estimateTextWidthUnits(labelText, labelFontSize);
                const labelW = Math.min(maxLabelW + (8.0 / uniformScale), Math.max(32.0 / uniformScale, estW + (8.0 / uniformScale)));
                mapSvg.appendChild(svgEl('rect', {
                    x: lx - labelW / 2,
                    y: ly - labelHeight / 2,
                    width: labelW,
                    height: labelHeight,
                    rx: labelRx,
                    fill: '#FFFFFF',
                    stroke: color,
                    'stroke-width': labelStrokeW,
                }));
                mapSvg.appendChild(svgEl('text', {
                    x: lx,
                    y: ly,
                    'text-anchor': 'middle',
                    'dominant-baseline': 'central',
                    'font-size': labelFontSize,
                    'font-weight': '700',
                    fill: color,
                }, labelText));
            }
        }

        mapSvg.appendChild(svgEl('circle', {
            cx: px,
            cy: py,
            r: pinRadius + pinHalo,
            fill: '#FFFFFF',
        }));
        mapSvg.appendChild(svgEl('circle', {
            cx: px,
            cy: py,
            r: pinRadius,
            fill: color,
        }));
        mapSvg.appendChild(svgEl('text', {
            x: px,
            y: py,
            'text-anchor': 'middle',
            'dominant-baseline': 'central',
            'font-size': Number(spot.pin_number) >= 10 ? pinRadius * 0.92 : pinRadius * 1.02,
            'font-weight': '800',
            fill: '#FFFFFF',
        }, String(spot.pin_number)));
    });

    // 3. 施設アイコン（PDFと同一の scale 換算）
    const pageFacilities = (editor.facilities || []).filter((f) => !isTwoSide || f.map_section === section);
    pageFacilities.forEach((fac) => {
        const badge = String(fac.short_badge || '施設');
        const badgeScale = Math.max(0.7, Number(fac.scale || 1)) * uniformScale;
        const wPt = Math.max(20.0, (badge.length >= 2 ? 32.0 : 24.0) * badgeScale);
        const hPt = Math.max(16.0, 24.0 * badgeScale);
        const rxPt = Math.max(2.5, 5.0 * badgeScale);
        const fontPt = Math.max(6.8, (badge.length >= 2 ? 9.6 : 11.2) * badgeScale);

        const w = wPt / uniformScale;
        const h = hPt / uniformScale;
        const rx = rxPt / uniformScale;
        const halo = 1.2 / uniformScale;
        const haloRx = (rxPt + 0.8) / uniformScale;
        const fontSize = fontPt / uniformScale;

        const g = svgEl('g', { transform: `translate(${Number(fac.pos_x || 0)}, ${Number(fac.pos_y || 0)})` });
        g.appendChild(svgEl('rect', {
            x: -w / 2 - halo,
            y: -h / 2 - halo,
            width: w + halo * 2,
            height: h + halo * 2,
            rx: haloRx,
            fill: '#FFFFFF',
        }));
        g.appendChild(svgEl('rect', {
            x: -w / 2,
            y: -h / 2,
            width: w,
            height: h,
            rx,
            fill: fac.color_hex || '#0F766E',
        }));
        g.appendChild(svgEl('text', {
            x: 0,
            y: 0,
            'text-anchor': 'middle',
            'dominant-baseline': 'central',
            'font-size': fontSize,
            'font-weight': '800',
            fill: '#FFFFFF',
        }, badge));

        mapSvg.appendChild(g);
    });
}
