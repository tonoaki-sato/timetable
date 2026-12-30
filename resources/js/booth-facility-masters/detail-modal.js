import { parseJsonDataset } from '../utils/dom.js';
import { closeModal, openModal } from '../utils/modal.js';

/**
 * ブース・設備マスター 閲覧専用詳細モーダル (#modal-master-detail)
 */
export function initMasterDetailModal() {
    const modal = document.getElementById('modal-master-detail');
    if (!modal) return;

    const iconEl = document.getElementById('detail-master-icon');
    const areaEl = document.getElementById('detail-master-area');
    const nameEl = document.getElementById('detail-master-name');
    const categoryEl = document.getElementById('detail-master-category');
    const participationDayEl = document.getElementById('detail-master-participation-day');
    const boothTypeEl = document.getElementById('detail-master-booth-type');
    const vendorEl = document.getElementById('detail-master-vendor');
    const locationEl = document.getElementById('detail-master-location');
    const equipmentsList = document.getElementById('detail-master-equipments-list');
    const notesEl = document.getElementById('detail-master-notes');
    const closeTopBtn = document.getElementById('detailModalCloseBtn');
    const closeFooterBtn = document.getElementById('detailModalFooterCloseBtn');

    const close = () => closeModal(modal);

    closeTopBtn?.addEventListener('click', close);
    closeFooterBtn?.addEventListener('click', close);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) close();
    });

    document.querySelectorAll('.btn-view-master').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'master', {}) || {};

            if (iconEl) iconEl.textContent = payload.category_icon || '🗂️';
            if (areaEl) areaEl.textContent = payload.area_name || '未設定';
            if (nameEl) nameEl.textContent = payload.display_name || '—';
            if (categoryEl) categoryEl.textContent = `${payload.category_icon || ''} ${payload.category_label || '—'}`.trim();
            if (participationDayEl) participationDayEl.textContent = `${payload.participation_day_icon || ''} ${payload.participation_day_label || '両日'}`.trim();
            if (boothTypeEl) {
                boothTypeEl.textContent = payload.booth_type_icon
                    ? `${payload.booth_type_icon} ${payload.booth_type_label || ''}`.trim()
                    : payload.booth_type_label || '—';
            }
            if (vendorEl) vendorEl.textContent = payload.vendor_name || '—';
            if (locationEl) locationEl.textContent = payload.location_description || '—';
            if (notesEl) notesEl.textContent = payload.notes || '—';

            if (equipmentsList) {
                equipmentsList.replaceChildren();
                const items = Array.isArray(payload.resolved_equipments) ? payload.resolved_equipments : [];
                if (items.length === 0) {
                    const emptySpan = document.createElement('span');
                    emptySpan.className = 'text-slate-400';
                    emptySpan.textContent = '登録なし';
                    equipmentsList.appendChild(emptySpan);
                } else {
                    items.forEach((eq) => {
                        const pill = document.createElement('span');
                        pill.className = 'px-2 py-0.5 rounded bg-white text-sky-900 border border-sky-200 font-bold';
                        pill.textContent = `📦 ${eq.name || '資機材'} × ${eq.quantity || 1}${eq.unit || '個'}`;
                        equipmentsList.appendChild(pill);
                    });
                }
            }

            openModal(modal);
        });
    });
}
