import { CAD_FONT_FAMILY } from '../../shared/svg-map-viewport.js';

export { CAD_FONT_FAMILY };

export const SVG_NS = 'http://www.w3.org/2000/svg';

// 通り沿い歩道4レールX座標 (A3 1/400 pt)
export const STREET_RAILS_X = [309.72, 353.94, 681.36, 725.58];

export const CALLOUT_COLORS = {
    amber: { border: '#d97706', bg: '#fffbeb', text: '#78350f', label: '注意 (黄)' },
    red: { border: '#dc2626', bg: '#fef2f2', text: '#7f1d1d', label: '重要 (赤)' },
    blue: { border: '#2563eb', bg: '#eff6ff', text: '#1e3a8a', label: '案内 (青)' },
    slate: { border: '#475569', bg: '#f8fafc', text: '#0f172a', label: 'メモ (灰)' },
};

/**
 * SVG 名前空間要素を生成し属性を付与する
 *
 * @param {string} tag
 * @param {Record<string, string|number|null|undefined>} attrs
 * @param {string|null} text
 * @returns {SVGElement}
 */
export function createSvgEl(tag, attrs = {}, text = null) {
    const el = document.createElementNS(SVG_NS, tag);
    for (const [key, value] of Object.entries(attrs)) {
        if (value !== null && value !== undefined) {
            el.setAttribute(key, String(value));
        }
    }
    if (text !== null && text !== undefined) {
        el.textContent = String(text);
    }
    return el;
}

/**
 * コーン図・搬入動線図などで共通使用する背景ブース参照レイヤーを描画する
 *
 * @param {SVGGElement|null} layer
 * @param {Array<Record<string, any>>} placements
 * @param {{ visible?: boolean, opacity?: string, fontSize?: string }} options
 */
export function renderBoothReferenceLayer(layer, placements, options = {}) {
    if (!layer) return;
    layer.replaceChildren();
    if (options.visible === false || !Array.isArray(placements)) {
        return;
    }

    const opacity = options.opacity ?? '0.45';
    const fontSize = options.fontSize ?? '4';

    placements.forEach((p) => {
        const x = parseFloat(p.pos_x) || 0;
        const y = parseFloat(p.pos_y) || 0;
        const w = parseFloat(p.width) || 13.86;
        const h = parseFloat(p.height) || 13.86;
        const rot = parseInt(p.rotation, 10) || 0;

        const g = createSvgEl('g', { 'pointer-events': 'none', opacity });
        if (rot !== 0) {
            g.setAttribute('transform', `rotate(${rot} ${x + w / 2} ${y + h / 2})`);
        }
        g.appendChild(
            createSvgEl('rect', {
                x,
                y,
                width: w,
                height: h,
                fill: '#e2e8f0',
                stroke: '#94a3b8',
                'stroke-width': '0.4',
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
                        'font-size': fontSize,
                        fill: '#64748b',
                        'paint-order': 'stroke fill',
                        stroke: '#ffffff',
                        'stroke-width': '0.8',
                        'stroke-linejoin': 'round',
                    },
                    p.display_text,
                ),
            );
        }
        layer.appendChild(g);
    });
}
