import { createSvgEl as svgEl } from '../site-map-editor/shared/svg-dom.js';
import { PIN_RADIUS } from './snapping.js';

/**
 * 来場者マップエディタ 吸着ガイド線・衝突回避ハイライト描画
 */
export function clearGuides(layerGuides) {
    layerGuides?.replaceChildren();
}

export function renderGuides(layerGuides, viewBox, snapped) {
    if (!layerGuides) return;
    layerGuides.replaceChildren();
    if (!snapped) {
        return;
    }

    const x0 = Number(viewBox.minX || 0) + 16;
    const x1 = Number(viewBox.minX || 0) + Number(viewBox.width || 960) - 16;
    const y0 = Number(viewBox.minY || 0) + 12;
    const y1 = Number(viewBox.minY || 0) + Number(viewBox.height || 330) - 12;

    if (snapped.guideY !== null) {
        layerGuides.appendChild(
            svgEl('line', {
                x1: x0,
                y1: snapped.guideY,
                x2: x1,
                y2: snapped.guideY,
                stroke: snapped.displaced ? '#D97706' : '#4F46E5',
                'stroke-width': 1.6,
                'stroke-dasharray': '6 4',
                'stroke-opacity': 0.85,
            }),
        );

        const pillText = snapped.displaced
            ? `${snapped.guideLabel || '横列'}（重なり回避）`
            : snapped.guideLabel || '水平揃え';
        const pw = Math.max(96, pillText.length * 9.5 + 18);
        const pillX = Math.min(x1 - pw - 4, Math.max(x0 + 4, snapped.x - pw / 2));
        const pillY = snapped.guideY < 60 ? snapped.guideY + 18 : snapped.guideY - 22;

        layerGuides.appendChild(
            svgEl('rect', {
                x: pillX,
                y: pillY - 11,
                width: pw,
                height: 18,
                rx: 9,
                fill: snapped.displaced ? '#FEF3C7' : '#EEF2FF',
                stroke: snapped.displaced ? '#D97706' : '#4F46E5',
                'stroke-width': 1,
            }),
        );
        layerGuides.appendChild(
            svgEl(
                'text',
                {
                    x: pillX + pw / 2,
                    y: pillY + 1.5,
                    'text-anchor': 'middle',
                    'font-size': 9.5,
                    'font-weight': '800',
                    fill: snapped.displaced ? '#92400E' : '#3730A3',
                },
                pillText,
            ),
        );
    }

    if (snapped.guideX !== null) {
        layerGuides.appendChild(
            svgEl('line', {
                x1: snapped.guideX,
                y1: y0,
                x2: snapped.guideX,
                y2: y1,
                stroke: '#0D9488',
                'stroke-width': 1.4,
                'stroke-dasharray': '4 3',
                'stroke-opacity': 0.8,
            }),
        );
    }

    if (snapped.displaced && snapped.collidedObstacle) {
        layerGuides.appendChild(
            svgEl('circle', {
                cx: snapped.collidedObstacle.x,
                cy: snapped.collidedObstacle.y,
                r: PIN_RADIUS + 4,
                fill: 'none',
                stroke: '#F59E0B',
                'stroke-width': 2,
                'stroke-dasharray': '3 2',
            }),
        );
    }
}
