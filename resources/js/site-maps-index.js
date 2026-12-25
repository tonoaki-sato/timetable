import { renderViewerLegend, renderViewerOverlay } from './site-maps-index/preview-renderer.js';
import { fitToScreen, loadSvgMap, updateTransform, zoomAround } from './shared/svg-map-viewport.js';
import { requestJson } from './utils/api.js';
import { escapeHtml } from './utils/html.js';

document.addEventListener('DOMContentLoaded', () => {
    initFilterForm();
    initCreateModal();
    initEditModal();
    initViewerModal();
});

function initFilterForm() {
    const form = document.getElementById('site-map-filter-form');
    if (!form) return;

    document.getElementById('filter-festival-edition')?.addEventListener('change', () => form.submit());
    document.getElementById('filter-map-type')?.addEventListener('change', () => form.submit());
}

function initCreateModal() {
    const modal = document.getElementById('modal-site-map-create');
    if (!modal) return;

    const openBtn = document.getElementById('btn-open-create-site-map');
    const close = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };
    const open = () => {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    openBtn?.addEventListener('click', open);
    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => el.addEventListener('click', close));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            close();
        }
    });

    if (modal.dataset.reopenOnError === '1') {
        open();
    }
}

function initEditModal() {
    const modal = document.getElementById('modal-site-map-edit');
    const form = document.getElementById('form-site-map-edit');
    if (!modal || !form) return;

    const idInput = document.getElementById('edit_site_map_id');
    const titleInput = document.getElementById('edit_site_map_title');
    const editionEl = document.getElementById('edit-site-map-edition');
    const baseMapEl = document.getElementById('edit-site-map-base-map');
    const typeEl = document.getElementById('edit-site-map-type');

    const close = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const populateFromButton = (btn, preserveInputTitle = false) => {
        form.action = btn.dataset.updateUrl || '#';
        if (idInput) idInput.value = btn.dataset.siteMapId || '';
        if (titleInput && !preserveInputTitle) {
            titleInput.value = btn.dataset.siteMapTitle || '';
        }
        if (editionEl) editionEl.textContent = btn.dataset.editionLabel || '—';
        if (baseMapEl) baseMapEl.textContent = btn.dataset.baseMapName || '—';
        if (typeEl) typeEl.textContent = btn.dataset.mapTypeLabel || '—';
    };

    const open = () => {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        titleInput?.focus();
        titleInput?.select();
    };

    document.querySelectorAll('.btn-edit-site-map').forEach((btn) => {
        btn.addEventListener('click', () => {
            populateFromButton(btn, false);
            open();
        });
    });

    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => el.addEventListener('click', close));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            close();
        }
    });

    if (modal.dataset.reopenOnError === '1') {
        const oldId = modal.dataset.oldSiteMapId;
        const targetBtn = oldId
            ? document.querySelector(`.btn-edit-site-map[data-site-map-id="${CSS.escape(oldId)}"]`)
            : null;
        if (targetBtn) {
            populateFromButton(targetBtn, true);
        }
        open();
    }
}

function initViewerModal() {
    const modal = document.getElementById('modal-site-map-viewer');
    if (!modal) return;

    const canvasContainer = document.getElementById('viewer-canvas-container');
    const viewport = document.getElementById('viewer-viewport');
    const svgContainer = document.getElementById('viewer-svg-container');
    const loadingEl = document.getElementById('viewer-loading');
    const zoomText = document.getElementById('viewer-zoom-text');

    const titleEl = document.getElementById('viewer-modal-title');
    const typeBadgeEl = document.getElementById('viewer-type-badge');
    const editionBadgeEl = document.getElementById('viewer-edition-badge');
    const editorLinkEl = document.getElementById('viewer-editor-link');
    const pdfLinkEl = document.getElementById('viewer-pdf-download-link');
    const legendBodyEl = document.getElementById('viewer-legend-body');

    const viewerCtx = {
        dom: {
            canvasContainer,
            viewport,
            svgContainer,
            loadingEl,
            zoomText,
        },
        config: {
            svgUrl: '',
        },
        state: {
            scale: 1.0,
            x: 0,
            y: 0,
            svgWidth: 842,
            svgHeight: 1191,
        },
    };

    let isPanning = false;
    let panStartX = 0;
    let panStartY = 0;

    const closeModal = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (svgContainer) svgContainer.innerHTML = '';
    };

    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => el.addEventListener('click', closeModal));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    document.getElementById('btn-viewer-zoom-out')?.addEventListener('click', () => {
        const r = canvasContainer.getBoundingClientRect();
        zoomAround(viewerCtx, 0.8, r.left + r.width / 2, r.top + r.height / 2);
    });
    document.getElementById('btn-viewer-zoom-in')?.addEventListener('click', () => {
        const r = canvasContainer.getBoundingClientRect();
        zoomAround(viewerCtx, 1.25, r.left + r.width / 2, r.top + r.height / 2);
    });
    document.getElementById('btn-viewer-zoom-100')?.addEventListener('click', () => {
        const r = canvasContainer.getBoundingClientRect();
        viewerCtx.state.scale = 1.0;
        viewerCtx.state.x = (r.width - viewerCtx.state.svgWidth) / 2;
        viewerCtx.state.y = (r.height - viewerCtx.state.svgHeight) / 2;
        updateTransform(viewerCtx);
    });
    document.getElementById('btn-viewer-zoom-fit')?.addEventListener('click', () => fitToScreen(viewerCtx));

    canvasContainer?.addEventListener(
        'wheel',
        (e) => {
            e.preventDefault();
            zoomAround(viewerCtx, e.deltaY < 0 ? 1.15 : 0.85, e.clientX, e.clientY);
        },
        { passive: false },
    );

    canvasContainer?.addEventListener('mousedown', (e) => {
        if (e.button !== 0) return;
        isPanning = true;
        panStartX = e.clientX - viewerCtx.state.x;
        panStartY = e.clientY - viewerCtx.state.y;
    });

    window.addEventListener('mousemove', (e) => {
        if (!isPanning) return;
        viewerCtx.state.x = e.clientX - panStartX;
        viewerCtx.state.y = e.clientY - panStartY;
        updateTransform(viewerCtx, false);
    });

    window.addEventListener('mouseup', () => {
        isPanning = false;
    });

    document.querySelectorAll('.btn-view-site-map').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const previewUrl = btn.dataset.previewUrl;
            if (!previewUrl) return;

            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (loadingEl) {
                loadingEl.style.display = 'flex';
                loadingEl.style.opacity = '1';
            }
            if (legendBodyEl) {
                legendBodyEl.innerHTML = '<div class="text-slate-400">図面データを読み込み中...</div>';
            }

            try {
                const payload = await requestJson(previewUrl, { method: 'GET' });
                const sm = payload.site_map || {};
                const base = payload.base_map || {};
                const data = payload.data || {};

                if (titleEl) titleEl.textContent = sm.title || '—';
                if (typeBadgeEl) {
                    typeBadgeEl.textContent = `${sm.map_type_icon || '🗺️'} ${sm.map_type_label || ''}`.trim();
                    typeBadgeEl.className = `px-2 py-0.5 rounded-full text-[11px] font-bold border ${sm.map_type_badge_classes || 'bg-indigo-50 text-indigo-700 border-indigo-200'}`;
                }
                if (editionBadgeEl) editionBadgeEl.textContent = sm.festival_edition_label || '—';
                if (editorLinkEl) editorLinkEl.href = sm.editor_url || '#';
                if (pdfLinkEl) pdfLinkEl.href = sm.pdf_url || '#';

                viewerCtx.config.svgUrl = base.svg_url || '';
                const vb = String(base.viewbox || '0 0 842 1191').split(/\s+/).map(Number);
                if (vb.length === 4 && vb[2] > 0 && vb[3] > 0) {
                    viewerCtx.state.svgWidth = vb[2];
                    viewerCtx.state.svgHeight = vb[3];
                }

                await loadSvgMap(viewerCtx, () => {
                    renderViewerOverlay(svgContainer.querySelector('svg'), sm.map_type, data, Number(base.scale_ratio) || 7.0866);
                    renderViewerLegend(legendBodyEl, sm.map_type, data);
                });
            } catch (err) {
                console.error(err);
                if (legendBodyEl) {
                    legendBodyEl.innerHTML = `<div class="text-red-600 font-bold">読み込みに失敗しました: ${escapeHtml(err.message || '')}</div>`;
                }
            }
        });
    });
}
