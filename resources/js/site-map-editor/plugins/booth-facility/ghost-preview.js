import { COLOR_MAP } from './constants.js';
import { clearGuideLines, computeSnap } from './snap.js';
import { createSvgEl, ensureLayers } from './svg-renderer.js';

/**
 * ブース・設備配置図 配置先ゴーストプレビュー描画
 */
export function clearGhostPreview(ctx) {
    clearGuideLines(ctx);
}

export function renderGhostPreview(ctx, svgX, svgY, altKey = false) {
    const mid = ctx.state.pendingMasterId;
    if (!mid) return;
    const meta = ctx.mastersMeta?.[String(mid)];
    if (!meta) return;

    const w = parseFloat(meta.default_width) || 13.86;
    const h = parseFloat(meta.default_height) || 13.86;
    let x = svgX - w / 2;
    let y = svgY - h / 2;

    if (ctx.state.snapEnabled && !altKey) {
        const snapped = computeSnap(ctx, null, x, y, w, h);
        x = snapped.x;
        y = snapped.y;
    } else {
        clearGuideLines(ctx);
    }

    const layers = ensureLayers(ctx);
    if (!layers) return;
    const theme = COLOR_MAP[meta.default_color_theme] || COLOR_MAP.black;

    layers.overlays.appendChild(
        createSvgEl('rect', {
            x,
            y,
            width: w,
            height: h,
            fill: 'rgba(99, 102, 241, 0.14)',
            stroke: theme.stroke,
            'stroke-width': '0.9',
            'stroke-dasharray': '2.5 1.5',
            'pointer-events': 'none',
        }),
    );
    const label = createSvgEl('text', {
        x: x + w / 2,
        y: y + h / 2 + 2,
        'text-anchor': 'middle',
        'font-size': '5.5px',
        'font-weight': 'bold',
        fill: theme.text,
        'pointer-events': 'none',
    });
    label.textContent = meta.display_name || '';
    layers.overlays.appendChild(label);
}
