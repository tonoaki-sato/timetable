import { parseJsonDataset } from '../utils/dom.js';
import { closeModal, openModal } from '../utils/modal.js';

/**
 * 機材・備品管理 閲覧専用詳細モーダル (#modal-equipment-detail)
 */
export function initEquipmentDetailModal() {
    const modal = document.getElementById('modal-equipment-detail');
    if (!modal) return;

    const nameEl = document.getElementById('detail-equipment-name');
    const specEl = document.getElementById('detail-equipment-specification');
    const typeEl = document.getElementById('detail-equipment-type');
    const unitEl = document.getElementById('detail-equipment-unit');
    const storageEl = document.getElementById('detail-equipment-storage');
    const ownerRowEl = document.getElementById('detail-owner-row');
    const ownerEl = document.getElementById('detail-equipment-owner');
    const descriptionEl = document.getElementById('detail-equipment-description');
    const rentalPriceSection = document.getElementById('detail-rental-price-section');
    const rentalPriceEl = document.getElementById('detail-equipment-rental-price');
    const rentalRevisedAtEl = document.getElementById('detail-equipment-rental-revised-at');
    const rentalNoteEl = document.getElementById('detail-equipment-rental-note');
    const priceHistoriesEl = document.getElementById('detail-equipment-price-histories');

    const close = () => closeModal(modal);

    const openDetail = (payload) => {
        if (!payload || typeof payload !== 'object') return;

        if (nameEl) nameEl.textContent = payload.name || '—';
        if (specEl) specEl.textContent = payload.specification || '—';

        if (typeEl) {
            const icon = payload.type_icon ? `${payload.type_icon} ` : '';
            typeEl.textContent = `${icon}${payload.type_label || '—'}`;
            typeEl.className = `inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border mt-0.5 ${payload.type_badge_classes || 'bg-slate-100 text-slate-700 border-slate-200'}`;
        }

        if (unitEl) {
            unitEl.textContent = payload.unit || '—';
        }

        if (storageEl) {
            let storageText = payload.resolved_storage_location_label || '未指定';
            if (payload.type !== 'rental' && payload.storage_location_id && payload.storage_location_is_active === false) {
                storageText += '（無効）';
            }
            storageEl.textContent = storageText;
        }

        if (ownerRowEl && ownerEl) {
            const isPersonal = payload.type === 'personal';
            ownerRowEl.classList.toggle('hidden', !isPersonal);
            ownerEl.textContent = payload.owner_staff_name || '未設定';
        }

        if (descriptionEl) {
            descriptionEl.textContent = payload.description || '仕様メモ・注意事項は登録されていません。';
        }

        if (rentalPriceSection) {
            const isRental = payload.type === 'rental';
            rentalPriceSection.classList.toggle('hidden', !isRental);

            if (isRental) {
                if (rentalPriceEl) {
                    rentalPriceEl.textContent = payload.formatted_rental_unit_price || '単価未設定';
                }
                if (rentalRevisedAtEl) {
                    rentalRevisedAtEl.textContent = payload.rental_price_revised_at
                        ? `最終改定: ${payload.rental_price_revised_at}`
                        : '';
                }
                if (rentalNoteEl) {
                    rentalNoteEl.textContent = payload.rental_price_revision_note || '';
                }
                if (priceHistoriesEl) {
                    renderPriceHistories(
                        priceHistoriesEl,
                        Array.isArray(payload.rental_price_histories) ? payload.rental_price_histories : [],
                    );
                }
            }
        }

        openModal(modal);
    };

    document.querySelectorAll('.btn-view-equipment').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'equipment');
            if (payload) {
                openDetail(payload);
            }
        });
    });

    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', close);
    });
}

function renderPriceHistories(container, histories) {
    container.replaceChildren();
    if (!histories.length) {
        const empty = document.createElement('p');
        empty.className = 'text-slate-400';
        empty.textContent = '単価改定履歴はまだ記録されていません。';
        container.appendChild(empty);
        return;
    }

    histories.forEach((h) => {
        const row = document.createElement('div');
        row.className = 'flex flex-wrap items-center justify-between gap-2 bg-white border border-sky-200/70 rounded-lg px-2.5 py-1.5';

        const left = document.createElement('div');
        left.className = 'flex items-center space-x-2';

        const dateSpan = document.createElement('span');
        dateSpan.className = 'font-mono text-slate-500';
        dateSpan.textContent = h.revised_at || '—';

        const priceSpan = document.createElement('span');
        priceSpan.className = 'font-mono font-bold text-slate-900';
        priceSpan.textContent = `${h.formatted_price || '¥0'} (税抜)`;

        left.appendChild(dateSpan);
        left.appendChild(priceSpan);

        if (h.diff !== null && h.diff !== undefined && h.diff !== 0) {
            const diffBadge = document.createElement('span');
            const isUp = h.diff > 0;
            diffBadge.className = `px-1.5 py-0.2 rounded text-[10px] font-mono font-bold border ${isUp ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'}`;
            diffBadge.textContent = `${isUp ? '+' : ''}${Number(h.diff).toLocaleString('ja-JP')}円`;
            left.appendChild(diffBadge);
        }

        const right = document.createElement('div');
        right.className = 'text-slate-500 truncate max-w-xs';
        right.textContent = h.notes
            ? `${h.notes}${h.creator_name && h.creator_name !== '—' ? ` (${h.creator_name})` : ''}`
            : h.creator_name && h.creator_name !== '—'
                ? `記録: ${h.creator_name}`
                : '';

        row.appendChild(left);
        row.appendChild(right);
        container.appendChild(row);
    });
}
