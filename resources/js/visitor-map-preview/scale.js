/**
 * 来場者マップ 仕上がりプレビュー用 スケール・座標変換ユーティリティ
 * VisitorMapPrintLayoutCalculator の pt 座標系をネイティブ px へ 1:1 変換する。
 */
export const PT_TO_PX = 96 / 72;

export function snapDpr(value) {
    const dpr = window.devicePixelRatio || 1;
    return Math.round(value * dpr) / dpr;
}

export function computeSheetScale(scrollEl, pageWidthPt, pageHeightPt, zoom) {
    const safePageW = Math.max(1, Number(pageWidthPt) || 1190.55);
    const safePageH = Math.max(1, Number(pageHeightPt) || 841.89);
    const availW = scrollEl && scrollEl.clientWidth > 0
        ? Math.max(0, scrollEl.clientWidth - 16)
        : 1120;
    const actualWidthPx = safePageW * PT_TO_PX;
    const baseWidthPx = Math.max(760, Math.min(availW, actualWidthPx));
    const baseScale = baseWidthPx / safePageW;
    const pxPerPt = baseScale * zoom;

    return {
        pxPerPt,
        baseScale,
        sheetWidthPx: snapDpr(safePageW * pxPerPt),
        sheetHeightPx: snapDpr(safePageH * pxPerPt),
    };
}

export function ptPx(pt, scale) {
    return `${snapDpr(pt * scale)}px`;
}

export function applyRect(el, rect, offsetXPt, offsetYPt, scale) {
    if (!el || !rect) {
        return;
    }
    const left = (offsetXPt + Number(rect.x || 0)) * scale;
    const top = (offsetYPt + Number(rect.y || 0)) * scale;
    const width = Number(rect.width || 0) * scale;
    const height = Number(rect.height || 0) * scale;

    el.style.left = `${snapDpr(left)}px`;
    el.style.top = `${snapDpr(top)}px`;
    el.style.width = `${snapDpr(width)}px`;
    el.style.height = `${snapDpr(height)}px`;
}

export function mixWithWhite(hex, ratio = 0.1) {
    const normalized = String(hex || '').trim().replace(/^#/, '');
    if (!/^[0-9a-fA-F]{6}$/.test(normalized)) {
        return '#fef2f2';
    }
    const r = parseInt(normalized.slice(0, 2), 16);
    const g = parseInt(normalized.slice(2, 4), 16);
    const b = parseInt(normalized.slice(4, 6), 16);

    const mix = (channel) => Math.max(0, Math.min(255, Math.round(255 - (255 - channel) * ratio)));
    const toHex = (channel) => channel.toString(16).padStart(2, '0');

    return `#${toHex(mix(r))}${toHex(mix(g))}${toHex(mix(b))}`;
}
