/**
 * 開催回次別担当班体制画面スクリプト (CSP完全準拠・バニラJS)
 */
document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('edition-sections-app');
    if (!app) return;

    initModalCloseHandlers();
    initAddModal();
    initCopyModal();
    initDetailModal();
    initEditModal();
    initDeleteModal();
});

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function openModal(modal) {
    if (!modal) return;
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

function closeModal(modal) {
    if (!modal) return;
    modal.classList.add('hidden');
    const visibleModals = document.querySelectorAll('[role="dialog"]:not(.hidden)');
    if (visibleModals.length === 0) {
        document.body.classList.remove('overflow-hidden');
    }
}

function parsePayload(raw) {
    if (!raw) return null;
    try {
        return JSON.parse(raw);
    } catch (e) {
        console.error('Failed to parse edition section payload:', e);
        return null;
    }
}

function initModalCloseHandlers() {
    document.addEventListener('click', (e) => {
        const closeTrigger = e.target.closest('[data-close-target]');
        if (closeTrigger) {
            const targetSelector = closeTrigger.getAttribute('data-close-target');
            const targetModal = targetSelector ? document.querySelector(targetSelector) : null;
            closeModal(targetModal);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('[role="dialog"]:not(.hidden)').forEach((modal) => {
            closeModal(modal);
        });
    });
}

function initAddModal() {
    const modal = document.getElementById('modal-esection-add');
    const openBtn = document.getElementById('btn-open-esection-add');
    if (!modal || !openBtn) return;

    const tabButtons = modal.querySelectorAll('.esection-add-tab-btn');
    const singlePanel = document.getElementById('esection-add-single-panel');
    const bulkPanel = document.getElementById('esection-add-bulk-panel');

    const activateTab = (tabName) => {
        const isBulk = tabName === 'bulk';
        singlePanel?.classList.toggle('hidden', isBulk);
        bulkPanel?.classList.toggle('hidden', !isBulk);

        tabButtons.forEach((btn) => {
            const active = btn.dataset.addTab === tabName;
            btn.classList.toggle('border-indigo-600', active);
            btn.classList.toggle('text-indigo-700', active);
            btn.classList.toggle('border-transparent', !active);
            btn.classList.toggle('text-slate-500', !active);
        });
    };

    openBtn.addEventListener('click', () => {
        activateTab('single');
        openModal(modal);
    });

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activateTab(btn.dataset.addTab || 'single');
        });
    });

    document.getElementById('btn-esection-bulk-select-all')?.addEventListener('click', () => {
        modal.querySelectorAll('.esection-bulk-checkbox').forEach((cb) => {
            cb.checked = true;
        });
    });

    document.getElementById('btn-esection-bulk-clear-all')?.addEventListener('click', () => {
        modal.querySelectorAll('.esection-bulk-checkbox').forEach((cb) => {
            cb.checked = false;
        });
    });
}

function initCopyModal() {
    const modal = document.getElementById('modal-esection-copy');
    const openBtn = document.getElementById('btn-open-esection-copy');
    if (!modal || !openBtn) return;

    openBtn.addEventListener('click', () => {
        openModal(modal);
    });
}

function initDetailModal() {
    const modal = document.getElementById('modal-esection-detail');
    if (!modal) return;

    const nameEl = document.getElementById('detail-esection-name');
    const typeBadgeEl = document.getElementById('detail-esection-type-badge');
    const parentWrapEl = document.getElementById('detail-esection-parent-wrap');
    const parentEl = document.getElementById('detail-esection-parent');
    const childrenWrapEl = document.getElementById('detail-esection-children-wrap');
    const childrenListEl = document.getElementById('detail-esection-children-list');
    const descEl = document.getElementById('detail-esection-description');
    const leadLabelEl = document.getElementById('detail-esection-lead-label');
    const leadEl = document.getElementById('detail-esection-lead');
    const membersEl = document.getElementById('detail-esection-members');
    const groupsListEl = document.getElementById('detail-esection-task-groups-list');
    const notesEl = document.getElementById('detail-esection-notes');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-view-esection');
        if (!btn) return;

        const el = parsePayload(btn.dataset.esection);
        if (!el) return;

        if (nameEl) nameEl.textContent = `${el.icon || '📋'} ${el.name || ''}`;
        if (typeBadgeEl) {
            typeBadgeEl.className = `inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border ${el.section_type_badge_classes || 'bg-indigo-50 text-indigo-700 border-indigo-200'}`;
            typeBadgeEl.textContent = `${el.section_type_icon || '🗓️'} ${el.section_type_label || '終日担当'}`;
        }
        if (parentWrapEl && parentEl) {
            const hasParent = Boolean(el.parent_section_id && el.parent_section_name);
            parentWrapEl.classList.toggle('hidden', !hasParent);
            parentEl.textContent = hasParent
                ? `${el.parent_section_icon || '🏛️'} ${el.parent_section_name}${el.parent_lead_name ? `（班長: ${el.parent_lead_name}）` : ''}`
                : '';
        }
        if (childrenWrapEl && childrenListEl) {
            const children = Array.isArray(el.children) ? el.children : [];
            childrenWrapEl.classList.toggle('hidden', children.length === 0);
            childrenListEl.innerHTML = children.map((c) => `
                <span class="inline-flex items-center space-x-1 px-2 py-1 rounded-lg bg-white border border-indigo-200 text-[11px] font-bold text-slate-700">
                    <span>${escapeHtml(c.icon || '📋')}</span>
                    <span>${escapeHtml(c.name)}</span>
                    <span class="text-[10px] text-slate-400">(${escapeHtml(c.section_type_short_label || '')})</span>
                </span>
            `).join('');
        }
        if (descEl) descEl.textContent = el.description || '登録されていません。';
        if (leadLabelEl) {
            leadLabelEl.textContent = `${el.lead_role_icon || '👑'} ${el.lead_role_label || '班長'}`;
        }
        if (leadEl) leadEl.textContent = el.lead_staff_name ? `${el.lead_role_icon || '👑'} ${el.lead_staff_name}` : '未設定';
        if (notesEl) notesEl.textContent = el.notes || '特記メモはありません。';

        if (membersEl) {
            const staffList = Array.isArray(el.member_assignments) ? el.member_assignments : [];
            if (staffList.length === 0) {
                membersEl.innerHTML = '<span class="text-slate-400">未設定</span>';
            } else {
                membersEl.innerHTML = staffList.map((s) => `
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold">
                        <span>${escapeHtml(s.name)}</span>
                        <span class="text-[9px] opacity-75">(${escapeHtml(s.mobility_label || '流動')})</span>
                    </span>
                `).join('');
            }
        }

        if (groupsListEl) {
            const groups = Array.isArray(el.task_groups) ? el.task_groups : [];
            if (groups.length === 0) {
                groupsListEl.innerHTML = '<span class="text-slate-400">割り当てられているタスクグループはありません。</span>';
            } else {
                groupsListEl.innerHTML = groups.map((g) => `
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-bold">
                        <span>${escapeHtml(g.icon || '📂')}</span>
                        <span>${escapeHtml(g.name)}</span>
                        <span class="font-mono text-[10px] opacity-75">(${escapeHtml(String(g.tasks_count ?? 0))}件)</span>
                    </span>
                `).join('');
            }
        }

        openModal(modal);
    });
}

function initEditModal() {
    const modal = document.getElementById('modal-esection-edit');
    const form = document.getElementById('esection-edit-form');
    if (!modal || !form) return;

    const nameEl = document.getElementById('edit-esection-name');
    const typeBadgeEl = document.getElementById('edit-esection-type-badge');
    const descEl = document.getElementById('edit-esection-description');
    const leadLabelEl = document.getElementById('edit-esection-lead-label');
    const memberTimeSlotNote = document.getElementById('edit-esection-member-time-slot-note');
    const leadSelect = document.getElementById('edit-esection-lead-staff-id');
    const notesInput = document.getElementById('edit-esection-notes');
    const memberCheckboxes = Array.from(form.querySelectorAll('.edit-esection-member-checkbox'));

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-edit-esection');
        if (!btn) return;

        const el = parsePayload(btn.dataset.esection);
        if (!el) return;

        form.action = el.update_url || '';
        if (nameEl) nameEl.textContent = `${el.icon || '📋'} ${el.name || ''}`;
        if (typeBadgeEl) {
            typeBadgeEl.className = `inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold border ${el.section_type_badge_classes || 'bg-indigo-50 text-indigo-700 border-indigo-200'}`;
            typeBadgeEl.textContent = `${el.section_type_icon || '🗓️'} ${el.section_type_label || '終日担当'}`;
        }
        if (descEl) descEl.textContent = el.description || '';
        if (leadLabelEl) {
            const isTimeSlot = el.section_type === 'time_slot';
            const roleLabel = el.lead_role_label || '班長';
            leadLabelEl.textContent = `${el.lead_role_icon || '👑'} ${roleLabel}${isTimeSlot ? '（任意）' : ''}`;
        }
        if (memberTimeSlotNote) {
            memberTimeSlotNote.classList.toggle('hidden', el.section_type !== 'time_slot');
        }
        if (leadSelect) leadSelect.value = el.lead_staff_id ? String(el.lead_staff_id) : '';
        if (notesInput) notesInput.value = el.notes || '';

        const memberSet = new Set((el.member_staff_ids || []).map((id) => String(id)));
        memberCheckboxes.forEach((cb) => {
            cb.checked = memberSet.has(String(cb.value));
        });

        openModal(modal);
    });
}

function initDeleteModal() {
    const modal = document.getElementById('modal-esection-delete');
    const form = document.getElementById('esection-delete-form');
    if (!modal || !form) return;

    const nameEl = document.getElementById('delete-esection-name');

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-delete-esection');
        if (!btn) return;

        const el = parsePayload(btn.dataset.esection);
        if (!el) return;

        form.action = el.destroy_url || '';
        if (nameEl) nameEl.textContent = el.name || '';

        openModal(modal);
    });
}
