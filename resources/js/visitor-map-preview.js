/**
 * 来場者マップ 仕上がりプレビュー画面スクリプト（厳格CSP準拠・ES Module）
 * VisitorMapPrintLayoutCalculator の座標データ（pt）から固定比率・ネイティブスケールで紙面を描画する。
 */
import { computeSheetScale } from './visitor-map-preview/scale.js';
import {
    renderCardsLayer,
    renderFooter,
    renderLeftPanel,
    renderSheetChrome,
} from './visitor-map-preview/render-sheet.js';
import { renderMapArea } from './visitor-map-preview/render-map.js';

const PAPER_SHORT_LABELS = {
    A3: 'A3横',
    B4: 'B4横',
    A4: 'A4横',
};

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('visitor-map-preview-root');
    if (!root) {
        return;
    }

    let payload = {};
    try {
        payload = JSON.parse(root.dataset.preview || '{}');
    } catch {
        return;
    }

    const editor = payload.editor || {};
    const layout = payload.layout || {};
    const pages = layout.pages || [];
    if (pages.length === 0) {
        return;
    }

    let activePageIndex = 0;
    let zoom = 1.0;
    let resizeRafId = null;

    const tabsEl = document.getElementById('preview-page-tabs');
    const scrollEl = document.getElementById('preview-sheet-scroll');
    const sheetFrame = document.getElementById('preview-sheet-frame');
    const outerBorder = document.getElementById('preview-sheet-outer-border');
    const innerBorder = document.getElementById('preview-sheet-inner');
    const leftPanel = document.getElementById('preview-left-panel');
    const mapContainer = document.getElementById('preview-map-container');
    const mapSvg = document.getElementById('preview-map-svg');
    const cardsLayer = document.getElementById('preview-cards-layer');
    const footerEl = document.getElementById('preview-footer');
    const footerLeft = document.getElementById('preview-footer-left');
    const footerRight = document.getElementById('preview-footer-right');
    const zoomLabel = document.getElementById('preview-zoom-label');
    const sheetMeta = document.getElementById('preview-sheet-meta');

    const renderTabs = () => {
        if (!tabsEl) {
            return;
        }
        tabsEl.replaceChildren();
        pages.forEach((p, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            const active = idx === activePageIndex;
            btn.className = active
                ? 'px-3 py-1 rounded-lg font-bold bg-indigo-600 text-white cursor-pointer'
                : 'px-3 py-1 rounded-lg font-bold border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer';
            btn.textContent = `P${p.page_number}: ${p.section_label}`;
            btn.addEventListener('click', () => {
                activePageIndex = idx;
                renderPage();
            });
            tabsEl.appendChild(btn);
        });
    };

    const renderPage = () => {
        const page = pages[activePageIndex] || pages[0];
        const mapMeta = editor.map || {};
        const { pxPerPt, sheetWidthPx, sheetHeightPx } = computeSheetScale(
            scrollEl,
            layout.page_width_pt,
            layout.page_height_pt,
            zoom,
        );

        renderTabs();
        renderSheetChrome({ sheetFrame, outerBorder, innerBorder }, mapMeta, layout, pxPerPt);
        renderLeftPanel(leftPanel, page, editor, layout, pxPerPt);
        renderMapArea(mapContainer, mapSvg, page, editor, layout, pxPerPt);
        renderCardsLayer(cardsLayer, page, layout, pxPerPt);
        renderFooter(footerEl, footerLeft, footerRight, page, mapMeta, layout, pxPerPt);

        if (zoomLabel) {
            zoomLabel.textContent = `${Math.round(zoom * 100)}%`;
        }
        if (sheetMeta) {
            const paperLabel = PAPER_SHORT_LABELS[layout.paper_size] || layout.paper_size || '横';
            sheetMeta.textContent = `${paperLabel} ${Math.round(sheetWidthPx)}×${Math.round(sheetHeightPx)}px`;
        }
    };

    const scheduleRender = () => {
        if (resizeRafId !== null) {
            cancelAnimationFrame(resizeRafId);
        }
        resizeRafId = requestAnimationFrame(() => {
            resizeRafId = null;
            renderPage();
        });
    };

    document.getElementById('preview-zoom-in')?.addEventListener('click', () => {
        zoom = Math.min(2.0, Math.round((zoom + 0.1) * 100) / 100);
        renderPage();
    });
    document.getElementById('preview-zoom-out')?.addEventListener('click', () => {
        zoom = Math.max(0.6, Math.round((zoom - 0.1) * 100) / 100);
        renderPage();
    });
    document.getElementById('preview-zoom-fit')?.addEventListener('click', () => {
        zoom = 1.0;
        renderPage();
    });

    if (scrollEl && typeof ResizeObserver === 'function') {
        const observer = new ResizeObserver(() => {
            scheduleRender();
        });
        observer.observe(scrollEl);
    } else {
        window.addEventListener('resize', scheduleRender);
    }

    renderPage();
});
