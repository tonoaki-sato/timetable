import { parseJsonDataset } from '../utils/dom.js';
import { closeModal, openModal } from '../utils/modal.js';

/**
 * 白地図マスター管理 閲覧専用詳細モーダル (#modal-site-base-map-detail)
 */
export function initSiteBaseMapDetailModal() {
    const modal = document.getElementById('modal-site-base-map-detail');
    if (!modal) return;

    const svgPreviewImg = document.getElementById('detail-base-map-svg-preview');
    const svgEmptyEl = document.getElementById('detail-base-map-svg-empty');
    const nameEl = document.getElementById('detail-base-map-name');
    const defaultBadge = document.getElementById('detail-base-map-default-badge');
    const inactiveBadge = document.getElementById('detail-base-map-inactive-badge');
    const cadVersionEl = document.getElementById('detail-base-map-cad-version');
    const paperScaleEl = document.getElementById('detail-base-map-paper-scale');
    const dimensionsEl = document.getElementById('detail-base-map-dimensions');
    const viewboxEl = document.getElementById('detail-base-map-viewbox');
    const svgPathEl = document.getElementById('detail-base-map-svg-path');
    const pdfLinkEl = document.getElementById('detail-base-map-pdf-link');
    const pdfNoneEl = document.getElementById('detail-base-map-pdf-none');
    const notesEl = document.getElementById('detail-base-map-notes');

    const close = () => closeModal(modal);

    if (svgPreviewImg) {
        svgPreviewImg.addEventListener('error', () => {
            svgPreviewImg.classList.add('hidden');
            svgEmptyEl?.classList.remove('hidden');
        });
        svgPreviewImg.addEventListener('load', () => {
            svgPreviewImg.classList.remove('hidden');
            svgEmptyEl?.classList.add('hidden');
        });
    }

    const openDetail = (payload) => {
        if (!payload || typeof payload !== 'object') return;

        if (svgPreviewImg) {
            if (payload.svg_url) {
                svgPreviewImg.src = payload.svg_url;
                svgPreviewImg.classList.remove('hidden');
                svgEmptyEl?.classList.add('hidden');
            } else {
                svgPreviewImg.removeAttribute('src');
                svgPreviewImg.classList.add('hidden');
                svgEmptyEl?.classList.remove('hidden');
            }
        }

        if (nameEl) nameEl.textContent = payload.name || '—';
        defaultBadge?.classList.toggle('hidden', !payload.is_default);
        inactiveBadge?.classList.toggle('hidden', Boolean(payload.is_active));

        if (cadVersionEl) cadVersionEl.textContent = payload.cad_version || '—';
        if (paperScaleEl) {
            const scaleText = Number(payload.scale_ratio || 0).toFixed(4);
            paperScaleEl.textContent = `${payload.paper_size || '—'} / ${scaleText} px/m`;
        }
        if (dimensionsEl) {
            const w = Number(payload.width_meters || 0).toFixed(2);
            const h = Number(payload.height_meters || 0).toFixed(2);
            dimensionsEl.textContent = `${w}m × ${h}m`;
        }
        if (viewboxEl) viewboxEl.textContent = payload.viewbox || '—';
        if (svgPathEl) svgPathEl.textContent = payload.svg_path || '—';

        if (pdfLinkEl && pdfNoneEl) {
            if (payload.pdf_url) {
                pdfLinkEl.href = payload.pdf_url;
                pdfLinkEl.classList.remove('hidden');
                pdfNoneEl.classList.add('hidden');
            } else {
                pdfLinkEl.removeAttribute('href');
                pdfLinkEl.classList.add('hidden');
                pdfNoneEl.classList.remove('hidden');
            }
        }

        if (notesEl) {
            notesEl.textContent = payload.notes || '特記事項・CADメモは登録されていません。';
        }

        openModal(modal);
    };

    document.querySelectorAll('.btn-view-site-base-map').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'baseMap', {});
            openDetail(payload);
        });
    });

    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', close);
    });
}
