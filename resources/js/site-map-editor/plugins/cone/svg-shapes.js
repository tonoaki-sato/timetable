import { CAD_FONT_FAMILY, createSvgEl } from '../../shared/svg-dom.js';
import { BARRICADE_SPECS, BAR_SPEC, BAR_STYLES, CONE_COLORS, CONE_SPEC } from './constants.js';
import { selectionKey } from './context.js';

/**
 * コーン図・バリケード図 SVG 図形構築（インプレース <g> 再描画）
 */
export function populateBarGroup(ctx, g, bar) {
    while (g.firstChild) g.removeChild(g.firstChild);

    const startCone = ctx.state.cones.find((c) => c.id === bar.start_cone_id);
    const endCone = ctx.state.cones.find((c) => c.id === bar.end_cone_id);
    if (!startCone || !endCone) return;

    const x1 = parseFloat(startCone.pos_x);
    const y1 = parseFloat(startCone.pos_y);
    const x2 = parseFloat(endCone.pos_x);
    const y2 = parseFloat(endCone.pos_y);

    const style = BAR_STYLES[bar.bar_style] || BAR_STYLES.yellow_black;
    const { scaleRatio } = ctx.config;
    const enhanced = ctx.state.emphasisMode;
    const realWidth = Math.max(0.24, BAR_SPEC.diameterM * scaleRatio);
    const strokeW = enhanced ? Math.max(2.0, realWidth * 8.0) : realWidth;
    const isSelected = ctx.state.selectedItems.has(selectionKey('bar', bar.id));

    // 掴みやすい透明ヒットライン
    g.appendChild(
        createSvgEl('line', {
            x1,
            y1,
            x2,
            y2,
            stroke: 'rgba(255,255,255,0.01)',
            'stroke-width': '6',
            'stroke-linecap': 'round',
        }),
    );

    // 白ハロー
    g.appendChild(
        createSvgEl('line', {
            x1,
            y1,
            x2,
            y2,
            stroke: '#ffffff',
            'stroke-width': String(strokeW + (enhanced ? 1.1 : 0.4)),
            'stroke-linecap': 'round',
            'pointer-events': 'none',
        }),
    );

    // 外枠輪郭（白地図同化防止）
    g.appendChild(
        createSvgEl('line', {
            x1,
            y1,
            x2,
            y2,
            stroke: '#1e293b',
            'stroke-width': String(strokeW + 0.35),
            'pointer-events': 'none',
        }),
    );

    // 2色ストライプ
    const dx = x2 - x1;
    const dy = y2 - y1;
    const dist = Math.hypot(dx, dy);
    const segments = Math.max(4, Math.min(20, Math.round(dist / 1.8)));

    for (let i = 0; i < segments; i++) {
        const t1 = i / segments;
        const t2 = (i + 1) / segments;
        g.appendChild(
            createSvgEl('line', {
                x1: (x1 + dx * t1).toFixed(2),
                y1: (y1 + dy * t1).toFixed(2),
                x2: (x1 + dx * t2).toFixed(2),
                y2: (y1 + dy * t2).toFixed(2),
                stroke: i % 2 === 0 ? style.primary : style.secondary,
                'stroke-width': String(strokeW),
                'pointer-events': 'none',
            }),
        );
    }

    // 2.00m 超過警告点線
    const distM = dist / scaleRatio;
    if (distM > 2.05) {
        g.appendChild(
            createSvgEl('line', {
                x1,
                y1,
                x2,
                y2,
                stroke: '#dc2626',
                'stroke-width': '0.8',
                'stroke-dasharray': '1.5 1.5',
                'pointer-events': 'none',
            }),
        );
    }

    if (isSelected) {
        g.appendChild(
            createSvgEl('line', {
                x1,
                y1,
                x2,
                y2,
                stroke: '#2563eb',
                'stroke-width': String(strokeW + 2.2),
                opacity: '0.4',
                'stroke-linecap': 'round',
                'pointer-events': 'none',
            }),
        );
    }
}

export function populateBarricadeGroup(ctx, g, barricade) {
    while (g.firstChild) g.removeChild(g.firstChild);

    const spec = BARRICADE_SPECS[barricade.barricade_type] || BARRICADE_SPECS.type_a;
    const { scaleRatio } = ctx.config;
    const enhanced = ctx.state.emphasisMode;

    // 長辺(120cm)は常に実寸を維持し、強調時は奥行のみ見やすく拡張
    const w = spec.lengthM * scaleRatio;
    const realH = spec.depthM * scaleRatio;
    const h = enhanced ? realH * (barricade.barricade_type === 'type_a' ? 1.55 : 1.4) : realH;

    const cx = parseFloat(barricade.pos_x) || 0;
    const cy = parseFloat(barricade.pos_y) || 0;
    const x = cx - w / 2;
    const y = cy - h / 2;
    const rot = parseInt(barricade.rotation, 10) || 0;
    const isSelected = ctx.state.selectedItems.has(selectionKey('barricade', barricade.id));

    if (rot !== 0) {
        g.setAttribute('transform', `rotate(${rot} ${cx} ${cy})`);
    } else {
        g.removeAttribute('transform');
    }

    // 掴みやすい透明ヒット領域
    g.appendChild(
        createSvgEl('rect', {
            x: x - 1.5,
            y: y - 1.5,
            width: w + 3,
            height: h + 3,
            fill: 'rgba(255,255,255,0.01)',
        }),
    );

    if (barricade.barricade_type === 'resin_pipe') {
        const legW = Math.max(1.1, w * 0.16);
        g.appendChild(
            createSvgEl('rect', {
                x,
                y,
                width: w,
                height: h,
                fill: '#f0fdf4',
                stroke: 'none',
                'pointer-events': 'none',
            }),
        );
        g.appendChild(
            createSvgEl('rect', {
                x: x + w * 0.08,
                y,
                width: legW,
                height: h,
                rx: '0.3',
                fill: '#16a34a',
                'pointer-events': 'none',
            }),
        );
        g.appendChild(
            createSvgEl('rect', {
                x: x + w * 0.92 - legW,
                y,
                width: legW,
                height: h,
                rx: '0.3',
                fill: '#16a34a',
                'pointer-events': 'none',
            }),
        );

        const pipeH = Math.max(0.9, h * 0.26);
        const pipeY = cy - pipeH / 2;
        g.appendChild(
            createSvgEl('rect', {
                x,
                y: pipeY,
                width: w,
                height: pipeH,
                fill: '#94a3b8',
                stroke: '#334155',
                'stroke-width': '0.3',
                'pointer-events': 'none',
            }),
        );

        const clampW = Math.max(0.7, legW * 0.55);
        g.appendChild(
            createSvgEl('rect', {
                x: x + w * 0.08 + (legW - clampW) / 2,
                y: pipeY - 0.3,
                width: clampW,
                height: pipeH + 0.6,
                fill: '#eab308',
                'pointer-events': 'none',
            }),
        );
        g.appendChild(
            createSvgEl('rect', {
                x: x + w * 0.92 - legW + (legW - clampW) / 2,
                y: pipeY - 0.3,
                width: clampW,
                height: pipeH + 0.6,
                fill: '#eab308',
                'pointer-events': 'none',
            }),
        );
    } else {
        g.appendChild(
            createSvgEl('rect', {
                x,
                y,
                width: w,
                height: h,
                fill: '#fff7ed',
                stroke: '#ea580c',
                'stroke-width': enhanced ? '0.85' : '0.45',
                'pointer-events': 'none',
            }),
        );

        const legInset = w * 0.1;
        g.appendChild(
            createSvgEl('line', {
                x1: x + legInset,
                y1: y,
                x2: x + legInset,
                y2: y + h,
                stroke: '#ea580c',
                'stroke-width': '0.45',
                'pointer-events': 'none',
            }),
        );
        g.appendChild(
            createSvgEl('line', {
                x1: x + w - legInset,
                y1: y,
                x2: x + w - legInset,
                y2: y + h,
                stroke: '#ea580c',
                'stroke-width': '0.45',
                'pointer-events': 'none',
            }),
        );

        const bandH = h * 0.42;
        const bandY = y + (h - bandH) / 2;
        const bandX = x + legInset * 0.6;
        const bandW = w - legInset * 1.2;
        g.appendChild(
            createSvgEl('rect', {
                x: bandX,
                y: bandY,
                width: bandW,
                height: bandH,
                fill: '#eab308',
                stroke: '#0f172a',
                'stroke-width': '0.25',
                'pointer-events': 'none',
            }),
        );
        const stripes = 4;
        const step = bandW / stripes;
        for (let i = 0; i < stripes; i++) {
            if (i % 2 === 1) {
                g.appendChild(
                    createSvgEl('rect', {
                        x: bandX + i * step,
                        y: bandY,
                        width: step * 0.85,
                        height: bandH,
                        fill: '#0f172a',
                        'pointer-events': 'none',
                    }),
                );
            }
        }
    }

    if (barricade.label) {
        const lbl = createSvgEl('text', {
            x: cx,
            y: y - 1.2,
            'text-anchor': 'middle',
            'font-family': CAD_FONT_FAMILY,
            'font-size': '4.2px',
            'font-weight': 'bold',
            'text-rendering': 'geometricPrecision',
            'paint-order': 'stroke fill',
            stroke: '#ffffff',
            'stroke-width': '0.9',
            'stroke-linejoin': 'round',
            fill: '#0f172a',
            'pointer-events': 'none',
        });
        lbl.textContent = barricade.label;
        g.appendChild(lbl);
    }

    if (isSelected) {
        g.appendChild(
            createSvgEl('rect', {
                x: x - 1.0,
                y: y - 1.0,
                width: w + 2.0,
                height: h + 2.0,
                fill: 'rgba(37, 99, 235, 0.08)',
                stroke: '#2563eb',
                'stroke-width': '0.8',
                'stroke-dasharray': '2 1',
                'pointer-events': 'none',
            }),
        );
    }
}

export function populateConeGroup(ctx, g, cone) {
    while (g.firstChild) g.removeChild(g.firstChild);

    const { scaleRatio } = ctx.config;
    const enhanced = ctx.state.emphasisMode;
    const realSize = CONE_SPEC.baseM * scaleRatio;
    const size = enhanced ? Math.max(5.4, realSize * 2.0) : realSize;
    const half = size / 2;

    const cx = parseFloat(cone.pos_x) || 0;
    const cy = parseFloat(cone.pos_y) || 0;
    const theme = CONE_COLORS[cone.color] || CONE_COLORS.red;
    const isSelected = ctx.state.selectedItems.has(selectionKey('cone', cone.id));
    const isPendingFirst = ctx.state.pendingBarFirstConeId === cone.id;

    // ヒット領域
    g.appendChild(
        createSvgEl('circle', {
            cx,
            cy,
            r: String(Math.max(4.5, half + 1.5)),
            fill: 'rgba(255,255,255,0.01)',
        }),
    );

    // 白ハロー
    g.appendChild(
        createSvgEl('rect', {
            x: cx - half - 0.6,
            y: cy - half - 0.6,
            width: size + 1.2,
            height: size + 1.2,
            rx: '0.5',
            fill: '#ffffff',
            'pointer-events': 'none',
        }),
    );

    // 底面正方形
    g.appendChild(
        createSvgEl('rect', {
            x: cx - half,
            y: cy - half,
            width: size,
            height: size,
            rx: '0.4',
            fill: theme.fill,
            stroke: theme.stroke,
            'stroke-width': enhanced ? '0.5' : '0.25',
            'pointer-events': 'none',
        }),
    );

    // 内接円＋頂点白ドット
    g.appendChild(
        createSvgEl('circle', {
            cx,
            cy,
            r: String((half * 0.62).toFixed(2)),
            fill: 'none',
            stroke: '#ffffff',
            'stroke-width': enhanced ? '0.55' : '0.3',
            'pointer-events': 'none',
        }),
    );
    g.appendChild(
        createSvgEl('circle', {
            cx,
            cy,
            r: String(Math.max(0.55, half * 0.22).toFixed(2)),
            fill: '#ffffff',
            'pointer-events': 'none',
        }),
    );

    if (cone.label) {
        const lbl = createSvgEl('text', {
            x: cx + half + 1.4,
            y: cy + 1.4,
            'font-family': CAD_FONT_FAMILY,
            'font-size': '4.2px',
            'font-weight': 'bold',
            'text-rendering': 'geometricPrecision',
            'paint-order': 'stroke fill',
            stroke: '#ffffff',
            'stroke-width': '0.9',
            'stroke-linejoin': 'round',
            fill: theme.fill,
            'pointer-events': 'none',
        });
        lbl.textContent = cone.label;
        g.appendChild(lbl);
    }

    if (isSelected || isPendingFirst) {
        g.appendChild(
            createSvgEl('circle', {
                cx,
                cy,
                r: String(half + 2.0),
                fill: 'none',
                stroke: isPendingFirst ? '#d97706' : '#2563eb',
                'stroke-width': '0.9',
                'stroke-dasharray': isPendingFirst ? 'none' : '1.8 1',
                'pointer-events': 'none',
            }),
        );
    }
}
