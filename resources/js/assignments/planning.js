import { openModal } from '../utils/modal.js';
import { confirmDialog } from '../utils/ui.js';

export function initPlanning() {
    // 未配置スタッフ検索・属性フィルタ
    const searchInput = document.getElementById('unassigned-staff-search');
    const attrBtns = Array.from(document.querySelectorAll('.js-unassigned-attr-btn'));
    const items = Array.from(document.querySelectorAll('.js-unassigned-staff-item'));
    let activeAttr = 'all';

    const applyFilter = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        items.forEach((item) => {
            const haystack = item.dataset.searchText || '';
            const attr = item.dataset.staffAttribute || '';
            const matchKeyword = keyword === '' || haystack.includes(keyword);
            const matchAttr = activeAttr === 'all' || attr === activeAttr;
            item.classList.toggle('hidden', !(matchKeyword && matchAttr));
        });
    };

    searchInput?.addEventListener('input', applyFilter);
    attrBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeAttr = btn.dataset.attrFilter || 'all';
            attrBtns.forEach((b) => {
                const isActive = b === btn;
                b.classList.toggle('bg-indigo-600', isActive);
                b.classList.toggle('text-white', isActive);
                b.classList.toggle('border-indigo-600', isActive);
                b.classList.toggle('bg-white', !isActive);
                b.classList.toggle('text-slate-600', !isActive);
                b.classList.toggle('border-slate-300', !isActive);
            });
            applyFilter();
        });
    });

    // 班追加モーダル起動 & 単一/一括タブ切替
    document.getElementById('btn-open-section-add')?.addEventListener('click', () => {
        openModal('modal-section-add');
    });

    const addModeBtns = Array.from(document.querySelectorAll('.js-section-add-mode-btn'));
    const singlePanel = document.getElementById('section-add-single-panel');
    const bulkPanel = document.getElementById('section-add-bulk-panel');
    addModeBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.addMode || 'single';
            addModeBtns.forEach((b) => {
                const isActive = b === btn;
                b.classList.toggle('bg-white', isActive);
                b.classList.toggle('text-indigo-700', isActive);
                b.classList.toggle('shadow-2xs', isActive);
                b.classList.toggle('text-slate-600', !isActive);
            });
            singlePanel?.classList.toggle('hidden', mode !== 'single');
            bulkPanel?.classList.toggle('hidden', mode !== 'bulk');
        });
    });

    document.getElementById('btn-bulk-select-all-sections')?.addEventListener('click', () => {
        document.querySelectorAll('.js-bulk-section-checkbox').forEach((cb) => {
            cb.checked = true;
        });
    });
    document.getElementById('btn-bulk-clear-sections')?.addEventListener('click', () => {
        document.querySelectorAll('.js-bulk-section-checkbox').forEach((cb) => {
            cb.checked = false;
        });
    });

    // 過去回次コピーモーダル起動
    document.getElementById('btn-open-section-copy')?.addEventListener('click', () => {
        openModal('modal-section-copy');
    });

    // 班設定編集モーダル起動
    document.querySelectorAll('.js-btn-edit-section').forEach((btn) => {
        btn.addEventListener('click', () => {
            const raw = btn.dataset.esection;
            if (!raw) {
                return;
            }
            const el = JSON.parse(raw);
            const form = document.getElementById('section-edit-form');
            if (form) {
                form.action = el.update_url || '';
            }

            const nameEl = document.getElementById('edit-section-name');
            if (nameEl) {
                nameEl.textContent = `${el.icon || ''} ${el.name || ''}`.trim();
            }

            const typeBadge = document.getElementById('edit-section-type-badge');
            if (typeBadge) {
                typeBadge.textContent = `${el.section_type_icon || ''} ${el.section_type_label || ''}`.trim();
                typeBadge.className = `inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border ${el.section_type_badge_classes || ''}`;
            }

            const descEl = document.getElementById('edit-section-description');
            if (descEl) {
                descEl.textContent = el.description || '';
            }

            const meetingPointInput = document.getElementById('edit-section-meeting-point');
            if (meetingPointInput) {
                meetingPointInput.value = el.meeting_point || '';
            }

            const leadLabel = document.getElementById('edit-section-lead-label');
            if (leadLabel) {
                leadLabel.textContent = `${el.lead_role_icon || '👑'} ${el.lead_role_label || '班長'}（回次共通・複数可）`;
            }

            const notesInput = document.getElementById('edit-section-notes');
            if (notesInput) {
                notesInput.value = el.notes || '';
            }

            const leaderIds = new Set((el.leader_staff_ids || []).map((id) => String(id)));
            document.querySelectorAll('.js-edit-section-leader-checkbox').forEach((cb) => {
                cb.checked = leaderIds.has(cb.value);
            });

            const memberIds = new Set((el.member_staff_ids || []).map((id) => String(id)));
            document.querySelectorAll('.js-edit-section-member-checkbox').forEach((cb) => {
                cb.checked = memberIds.has(cb.value);
            });

            openModal('modal-section-edit');
        });
    });

    // 班編成解除モーダル起動
    document.querySelectorAll('.js-btn-delete-section').forEach((btn) => {
        btn.addEventListener('click', () => {
            const raw = btn.dataset.esection;
            if (!raw) {
                return;
            }
            const el = JSON.parse(raw);
            const form = document.getElementById('section-delete-form');
            if (form) {
                form.action = el.destroy_url || '';
            }
            const nameEl = document.getElementById('delete-section-name');
            if (nameEl) {
                nameEl.textContent = el.name || '';
            }
            openModal('modal-section-delete');
        });
    });

    // 解除確認ダイアログ
    document.querySelectorAll('.js-confirm-submit').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            if (form.dataset.confirmBypassed === '1') {
                delete form.dataset.confirmBypassed;
                return;
            }
            e.preventDefault();
            const message = form.dataset.confirmMessage || 'この操作を実行しますか？';
            const ok = await confirmDialog(message, { variant: 'danger' });
            if (ok) {
                form.dataset.confirmBypassed = '1';
                form.submit();
            }
        });
    });
}
