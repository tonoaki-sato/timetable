import { parseJsonDataset } from '../utils/dom.js';
import { openModal } from '../utils/modal.js';

/**
 * スタッフ閲覧専用 詳細モーダル
 */
export function initStaffDetailModal() {
    const modal = document.getElementById('modal-staff-detail');
    if (!modal) {
        return { openDetailById: () => {} };
    }

    const titleEl = document.getElementById('staff-detail-modal-title');
    const statusDotEl = document.getElementById('detail-staff-status-dot');
    const attrBadgeEl = document.getElementById('detail-staff-attribute-badge');
    const statusBadgeEl = document.getElementById('detail-staff-status-badge');
    const nameEl = document.getElementById('detail-staff-name');
    const kanaEl = document.getElementById('detail-staff-kana');
    const affiliationEl = document.getElementById('detail-staff-affiliation');
    const registeredViaEl = document.getElementById('detail-staff-registered-via');
    const lastAccessedEl = document.getElementById('detail-staff-last-accessed');
    const reissueStatusEl = document.getElementById('detail-staff-reissue-status');
    const createdAtEl = document.getElementById('detail-staff-created-at');

    const openDetail = (staff) => {
        if (!staff) {
            return;
        }

        if (titleEl) titleEl.textContent = staff.name || 'スタッフ詳細';
        if (nameEl) nameEl.textContent = staff.name || '—';
        if (kanaEl) kanaEl.textContent = staff.kana || '未設定';
        if (affiliationEl) affiliationEl.textContent = staff.affiliation || '未設定';
        if (registeredViaEl) registeredViaEl.textContent = staff.registered_via_label || '本部登録';
        if (lastAccessedEl) lastAccessedEl.textContent = staff.last_accessed_at || '未アクセス';
        if (reissueStatusEl) reissueStatusEl.textContent = staff.reissue_status_label || '初回発行（未再発行）';
        if (createdAtEl) createdAtEl.textContent = staff.created_at || '—';

        if (attrBadgeEl) {
            attrBadgeEl.className = `inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold whitespace-nowrap ${staff.staff_attribute_badge_classes || 'bg-slate-100 text-slate-600 border border-slate-200'}`;
            attrBadgeEl.textContent = staff.staff_attribute_label || '一般';
        }

        const isActive = Boolean(staff.is_active);
        if (statusDotEl) {
            statusDotEl.className = isActive
                ? 'inline-block w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-100 shrink-0'
                : 'inline-block w-2.5 h-2.5 rounded-full bg-slate-300 border border-slate-400 shrink-0';
        }
        if (statusBadgeEl) {
            statusBadgeEl.className = isActive
                ? 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border bg-emerald-50 text-emerald-700 border-emerald-200 whitespace-nowrap'
                : 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border bg-slate-100 text-slate-600 border-slate-200 whitespace-nowrap';
            statusBadgeEl.textContent = isActive ? '● 稼働可能' : '停止中';
        }

        openModal(modal);
    };

    document.addEventListener('click', (e) => {
        const viewBtn = e.target.closest('.btn-view-staff');
        if (!viewBtn) {
            return;
        }
        const staff = parseJsonDataset(viewBtn.closest('tr.staff-row'), 'staff');
        if (staff) {
            openDetail(staff);
        }
    });

    const openDetailById = (staffId) => {
        const row = document.querySelector(`tr.staff-row[data-staff-id="${CSS.escape(String(staffId))}"]`);
        if (!row) {
            return;
        }
        const staff = parseJsonDataset(row, 'staff');
        if (staff) {
            openDetail(staff);
        }
    };

    return { openDetailById };
}
