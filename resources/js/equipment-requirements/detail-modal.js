import { createEl, parseJsonDataset } from '../utils/dom.js';
import { closeModal, openModal } from '../utils/modal.js';

/**
 * 内部遷移 URL（相対パスまたは同一オリジン）のみ許可する
 *
 * @param {string} rawUrl
 * @returns {boolean}
 */
function isSafeInternalUrl(rawUrl) {
    if (typeof rawUrl !== 'string' || rawUrl.trim() === '') {
        return false;
    }
    const trimmed = rawUrl.trim();
    if (trimmed.startsWith('/') && !trimmed.startsWith('//')) {
        return true;
    }
    const originPrefix = `${window.location.origin}/`;
    return trimmed.startsWith(originPrefix);
}

/**
 * 年次 資機材必要数・在庫管理: 閲覧専用詳細モーダル (#modal-equipment-requirement-detail)
 */
export function initRequirementDetailModal() {
    const modal = document.getElementById('modal-equipment-requirement-detail');
    if (!modal) {
        return;
    }

    const nameEl = document.getElementById('detail-req-name');
    const codeEl = document.getElementById('detail-req-code');
    const typeEl = document.getElementById('detail-req-type');
    const specEl = document.getElementById('detail-req-spec');
    const storageEl = document.getElementById('detail-req-storage');
    const ownerRowEl = document.getElementById('detail-req-owner-row');
    const ownerEl = document.getElementById('detail-req-owner');

    const autoQtyEl = document.getElementById('detail-req-auto-qty');
    const autoSubEl = document.getElementById('detail-req-auto-sub');
    const requiredQtyEl = document.getElementById('detail-req-required-qty');
    const requiredSourceEl = document.getElementById('detail-req-required-source');
    const supplyLabelEl = document.getElementById('detail-req-supply-label');
    const supplyQtyEl = document.getElementById('detail-req-supply-qty');
    const balanceEl = document.getElementById('detail-req-balance');

    const rentalSectionEl = document.getElementById('detail-req-rental-section');
    const rentalUnitPriceEl = document.getElementById('detail-req-rental-unit-price');
    const rentalSubtotalEl = document.getElementById('detail-req-rental-subtotal');

    const editionNotesEl = document.getElementById('detail-req-edition-notes');
    const breakdownsEl = document.getElementById('detail-req-breakdowns');
    const masterDescSectionEl = document.getElementById('detail-req-master-description-section');
    const masterDescEl = document.getElementById('detail-req-master-description');

    const openDetail = (payload) => {
        if (!payload || typeof payload !== 'object') {
            return;
        }

        const unit = payload.unit || '個';

        if (nameEl) {
            nameEl.textContent = payload.name || '—';
        }
        if (codeEl) {
            codeEl.textContent = payload.code || '—';
        }
        if (typeEl) {
            const icon = payload.type_icon ? `${payload.type_icon} ` : '';
            typeEl.textContent = `${icon}${payload.type_label || '—'}`;
            typeEl.className = `inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border mt-0.5 ${payload.type_badge_classes || 'bg-slate-100 text-slate-700 border-slate-200'}`;
        }
        if (specEl) {
            specEl.textContent = payload.specification || '—';
        }
        if (storageEl) {
            storageEl.textContent = payload.storage_location_name || '—';
        }

        if (ownerRowEl && ownerEl) {
            const isPersonal = payload.type === 'personal';
            ownerRowEl.classList.toggle('hidden', !isPersonal);
            ownerEl.textContent = payload.owner_staff_name || '未設定';
        }

        if (autoQtyEl) {
            autoQtyEl.textContent = `${Number(payload.auto_required_quantity || 0).toLocaleString('ja-JP')} ${unit}`;
        }
        if (autoSubEl) {
            const parts = [];
            if (Number(payload.booth_peak_quantity || 0) > 0) {
                parts.push(`ブース ${Number(payload.booth_peak_quantity).toLocaleString('ja-JP')}`);
            }
            if (Number(payload.cone_map_total_quantity || 0) > 0) {
                parts.push(`コーン図 ${Number(payload.cone_map_total_quantity).toLocaleString('ja-JP')}`);
            }
            autoSubEl.textContent = parts.length ? parts.join(' ＋ ') : '使用計画なし';
        }

        if (requiredQtyEl) {
            requiredQtyEl.textContent = `${Number(payload.total_required_quantity || 0).toLocaleString('ja-JP')} ${unit}`;
        }
        if (requiredSourceEl) {
            requiredSourceEl.textContent = payload.is_manual_override ? '手入力で確定' : '自動算定を適用';
        }

        if (supplyLabelEl) {
            supplyLabelEl.textContent = payload.type === 'rental' ? '在庫数' : (payload.supply_label || '在庫数');
        }
        if (supplyQtyEl) {
            supplyQtyEl.textContent = payload.type === 'rental' ? '—' : (payload.formatted_supply_quantity || '—');
        }
        if (balanceEl) {
            balanceEl.textContent = payload.formatted_shortage_or_surplus || '—';
            balanceEl.className = `inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border mt-1 ${payload.shortage_badge_classes || 'bg-slate-50 text-slate-400 border-slate-200'}`;
        }

        if (rentalSectionEl) {
            const isRental = payload.type === 'rental';
            rentalSectionEl.classList.toggle('hidden', !isRental);
            if (isRental) {
                if (rentalUnitPriceEl) {
                    rentalUnitPriceEl.textContent = payload.formatted_rental_unit_price || '単価未設定';
                }
                if (rentalSubtotalEl) {
                    rentalSubtotalEl.textContent = payload.latest_rental_unit_price !== null && payload.latest_rental_unit_price !== undefined
                        ? (payload.formatted_estimated_rental_subtotal || '¥0')
                        : '—';
                }
            }
        }

        if (editionNotesEl) {
            const notes = typeof payload.edition_notes === 'string' ? payload.edition_notes.trim() : '';
            editionNotesEl.textContent = notes !== '' ? notes : '年次メモは登録されていません。';
            editionNotesEl.classList.toggle('text-slate-400', notes === '');
            editionNotesEl.classList.toggle('text-slate-700', notes !== '');
        }

        if (breakdownsEl) {
            renderBreakdowns(breakdownsEl, Array.isArray(payload.breakdowns) ? payload.breakdowns : []);
        }

        if (masterDescSectionEl && masterDescEl) {
            const desc = typeof payload.description === 'string' ? payload.description.trim() : '';
            masterDescSectionEl.classList.toggle('hidden', desc === '');
            masterDescEl.textContent = desc;
        }

        openModal(modal);
    };

    document.querySelectorAll('.btn-view-requirement').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'requirement');
            if (payload) {
                openDetail(payload);
            }
        });
    });

    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', () => closeModal(modal));
    });
}

function renderBreakdowns(container, breakdowns) {
    container.replaceChildren();
    if (!breakdowns.length) {
        container.appendChild(
            createEl('p', { className: 'p-3 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400', textContent: '使用計画なし' }),
        );
        return;
    }

    const list = createEl('div', { className: 'space-y-1.5' });

    breakdowns.forEach((b) => {
        const labelText = typeof b.label === 'string' && b.label !== '' ? b.label : '—';
        const labelNode = isSafeInternalUrl(b.url)
            ? createEl('a', {
                href: b.url.trim(),
                className: 'text-indigo-700 hover:underline font-bold',
                textContent: labelText,
            })
            : createEl('span', {
                className: 'font-bold text-slate-800',
                textContent: labelText,
            });

        const leftChildren = [labelNode];
        if (b.detail) {
            leftChildren.push(
                createEl('span', {
                    className: 'text-[10px] text-slate-500 block mt-0.5',
                    textContent: String(b.detail),
                }),
            );
        }

        const row = createEl('div', {
            className: 'flex items-center justify-between gap-3 px-3 py-2 rounded-lg bg-slate-50 border border-slate-200/80',
        }, [
            createEl('div', { className: 'min-w-0' }, leftChildren),
            createEl('span', {
                className: 'font-mono font-bold text-slate-900 whitespace-nowrap shrink-0',
                textContent: `${Number(b.quantity || 0).toLocaleString('ja-JP')}${b.unit || ''}`,
            }),
        ]);

        list.appendChild(row);
    });

    container.appendChild(list);
}
