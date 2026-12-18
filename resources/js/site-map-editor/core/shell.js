import { fitToScreen, getSvgCoords, updateTransform, zoomAround } from '../../shared/svg-map-viewport.js';
import { requestJsonResult } from '../../utils/api.js';

export function parsePayloadDataset(appEl) {
    if (!appEl || !appEl.dataset.payload) return {};
    try {
        return JSON.parse(appEl.dataset.payload);
    } catch (e) {
        console.error('Failed to parse site-map editor payload:', e);
        return {};
    }
}

export function createShellContext(appEl) {
    const payload = parsePayloadDataset(appEl);
    const viewboxStr = appEl.dataset.viewbox || '0 0 842 1191';
    let svgWidth = 842;
    let svgHeight = 1191;
    const vbParts = viewboxStr.split(/\s+/).map(Number);
    if (vbParts.length === 4 && vbParts[2] > 0 && vbParts[3] > 0) {
        svgWidth = vbParts[2];
        svgHeight = vbParts[3];
    }

    const dom = {
        appEl,
        canvasContainer: document.getElementById('site-map-canvas-container'),
        viewport: document.getElementById('site-map-viewport'),
        svgContainer: document.getElementById('site-map-svg-container'),
        loadingEl: document.getElementById('canvas-loading'),
        marqueeBox: document.getElementById('marquee-selection-box'),
        modeBanner: document.getElementById('editor-mode-banner'),
        inlineEditor: document.getElementById('inline-text-editor'),
        hoverTooltip: document.getElementById('node-hover-tooltip'),
        toastEl: document.getElementById('editor-toast'),
        toastMsgEl: document.getElementById('editor-toast-message'),
        toastUndoBtn: document.getElementById('editor-toast-undo'),
        btnZoomOut: document.getElementById('btn-zoom-out'),
        btnZoomIn: document.getElementById('btn-zoom-in'),
        btnZoom100: document.getElementById('btn-zoom-100'),
        btnZoomFit: document.getElementById('btn-zoom-fit'),
        zoomText: document.getElementById('zoom-level-text'),
        saveStatusBadge: document.getElementById('save-status-badge'),
        btnExportPdf: document.getElementById('btn-export-pdf'),
    };

    const config = {
        siteMapId: parseInt(appEl.dataset.siteMapId || '0', 10),
        festivalEditionId: parseInt(appEl.dataset.festivalEditionId || '0', 10),
        mapType: appEl.dataset.mapType || '',
        baseMapId: parseInt(appEl.dataset.baseMapId || '0', 10),
        svgUrl: appEl.dataset.svgUrl || '',
        scaleRatio: parseFloat(appEl.dataset.scaleRatio) || 7.0866,
        viewboxStr,
        pdfBaseUrl: appEl.dataset.pdfBaseUrl || '',
        canEdit: appEl.dataset.canEdit === '1',
        endpoints: payload.endpoints || {},
    };

    return {
        dom,
        config,
        payload,
        svgWidth,
        svgHeight,
        toastTimer: null,
    };
}

export function setSaveStatus(ctx, status) {
    const { saveStatusBadge } = ctx.dom;
    if (!saveStatusBadge) return;
    if (status === 'saving') {
        saveStatusBadge.textContent = '⏳ 保存中...';
        saveStatusBadge.className = 'px-2 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-lg font-bold text-[11px]';
    } else if (status === 'error') {
        saveStatusBadge.textContent = '⚠️ 保存エラー';
        saveStatusBadge.className = 'px-2 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg font-bold text-[11px]';
    } else {
        saveStatusBadge.textContent = '✓ 保存済';
        saveStatusBadge.className = 'px-2 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg font-bold text-[11px]';
    }
}

export function updateModeBanner(ctx, text) {
    const banner = ctx.dom?.modeBanner;
    if (!banner) return;
    if (text) {
        banner.textContent = text;
        banner.classList.remove('hidden');
    } else {
        banner.textContent = '';
        banner.classList.add('hidden');
    }
}

export function showEditorToast(ctx, msg, undoCallback = null) {
    const { toastEl, toastMsgEl, toastUndoBtn } = ctx.dom;
    if (!toastEl || !toastMsgEl) return;
    toastMsgEl.textContent = msg;
    if (toastUndoBtn) {
        if (undoCallback) {
            toastUndoBtn.classList.remove('hidden');
            toastUndoBtn.onclick = () => {
                toastEl.classList.add('hidden');
                undoCallback();
            };
        } else {
            toastUndoBtn.classList.add('hidden');
        }
    }
    toastEl.classList.remove('hidden');
    clearTimeout(ctx.state.toastTimer);
    ctx.state.toastTimer = setTimeout(() => toastEl.classList.add('hidden'), 3500);
}

export async function apiRequest(ctx, url, method = 'GET', body = null) {
    setSaveStatus(ctx, 'saving');
    const { ok, data, message } = await requestJsonResult(url, { method, body });
    if (!ok) {
        setSaveStatus(ctx, 'error');
        const msg = message || '保存に失敗しました';
        showEditorToast(ctx, msg);
        throw new Error(msg);
    }
    setSaveStatus(ctx, 'saved');
    return data;
}

export function bindZoomButtons(ctx) {
    const { canvasContainer, btnZoomIn, btnZoomOut, btnZoom100, btnZoomFit } = ctx.dom;
    const { state } = ctx;

    btnZoomIn?.addEventListener('click', () => {
        const r = canvasContainer.getBoundingClientRect();
        zoomAround(ctx, 1.25, r.left + r.width / 2, r.top + r.height / 2);
    });
    btnZoomOut?.addEventListener('click', () => {
        const r = canvasContainer.getBoundingClientRect();
        zoomAround(ctx, 0.8, r.left + r.width / 2, r.top + r.height / 2);
    });
    btnZoom100?.addEventListener('click', () => {
        const r = canvasContainer.getBoundingClientRect();
        state.scale = 1.0;
        state.x = (r.width - state.svgWidth) / 2;
        state.y = (r.height - state.svgHeight) / 2;
        updateTransform(ctx);
    });
    btnZoomFit?.addEventListener('click', () => fitToScreen(ctx));
}

export function updateExportPdfHref(ctx, params = {}) {
    const { btnExportPdf } = ctx.dom;
    const base = ctx.config.pdfBaseUrl || btnExportPdf?.dataset?.basePdfUrl;
    if (!btnExportPdf || !base) return;
    const query = new URLSearchParams();
    Object.entries(params).forEach(([k, v]) => {
        if (v !== undefined && v !== null) {
            query.set(k, String(v));
        }
    });
    const qs = query.toString();
    btnExportPdf.href = qs ? `${base}?${qs}` : base;
}

export const PAN_DRAG_THRESHOLD_PX = 3;

export function isInteractiveControlTarget(target) {
    return Boolean(target?.closest?.('input, textarea, select, button'));
}

export function startCanvasPan(ctx, e, bySpace = false) {
    ctx.state.isPanning = true;
    ctx.state.panBySpace = Boolean(bySpace);
    ctx.state.panMoved = false;
    ctx.state.panDownClientX = e.clientX;
    ctx.state.panDownClientY = e.clientY;
    ctx.state.panStartX = e.clientX - ctx.state.x;
    ctx.state.panStartY = e.clientY - ctx.state.y;
}

export function moveCanvasPan(ctx, ev) {
    if (!ctx.state.panMoved) {
        const dist = Math.hypot(ev.clientX - ctx.state.panDownClientX, ev.clientY - ctx.state.panDownClientY);
        if (dist <= PAN_DRAG_THRESHOLD_PX) return;
        ctx.state.panMoved = true;
    }
    ctx.state.x = ev.clientX - ctx.state.panStartX;
    ctx.state.y = ev.clientY - ctx.state.panStartY;
    updateTransform(ctx, false);
}

export function finishCanvasPan(ctx) {
    const wasDragged = Boolean(ctx.state.panMoved);
    const wasSpacePan = Boolean(ctx.state.panBySpace);
    ctx.state.isPanning = false;
    ctx.state.panMoved = false;
    ctx.state.panBySpace = false;
    return { wasDragged, wasSpacePan };
}

export { fitToScreen, getSvgCoords, updateTransform, zoomAround };
