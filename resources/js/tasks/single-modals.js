import { checkAndRenderOverlapWarning, ensureEndAfterStart, dateTimeToMs } from './overlap.js';

/**
 * 所属グループの割当班区分（time_slot のみ定常不可）に応じて定常業務トグルを切り替える
 *
 * @param {HTMLElement} formModal
 */
function syncRoutineAvailability(formModal) {
    const groupSelect = formModal.querySelector('#task-form-group-id');
    const routineWrap = formModal.querySelector('#task-form-routine-wrap');
    const routineCheckbox = formModal.querySelector('#task-form-is-routine');
    const taskTypeHidden = formModal.querySelector('#task-form-task-type-hidden');
    const noteEl = formModal.querySelector('#task-form-section-type-note');

    if (!groupSelect || !routineCheckbox || !taskTypeHidden) {
        return;
    }

    const opt = groupSelect.options[groupSelect.selectedIndex];
    const isTimeSlot = opt?.dataset?.sectionType === 'time_slot';

    if (isTimeSlot) {
        routineCheckbox.checked = false;
        routineCheckbox.disabled = true;
        taskTypeHidden.value = 'spot';
        routineWrap?.classList.add('opacity-50', 'cursor-not-allowed');
        noteEl?.classList.remove('hidden');
    } else {
        routineCheckbox.disabled = false;
        taskTypeHidden.value = routineCheckbox.checked ? 'routine' : 'spot';
        routineWrap?.classList.remove('opacity-50', 'cursor-not-allowed');
        noteEl?.classList.add('hidden');
    }
}

/**
 * 目安人数入力値に応じて「以上」チェックボックスの有効・無効とチェック状態を同期する
 *
 * @param {HTMLInputElement|null} countInput
 * @param {HTMLInputElement|null} atLeastCheckbox
 * @param {HTMLElement|null} wrapEl
 */
function syncRequiredPeopleControls(countInput, atLeastCheckbox, wrapEl) {
    if (!countInput || !atLeastCheckbox) {
        return;
    }

    const num = Number(countInput.value);
    const hasPositive = countInput.value.trim() !== '' && Number.isFinite(num) && num >= 1;

    if (hasPositive) {
        atLeastCheckbox.disabled = false;
        wrapEl?.classList.remove('opacity-50', 'cursor-not-allowed');
    } else {
        atLeastCheckbox.checked = false;
        atLeastCheckbox.disabled = true;
        wrapEl?.classList.add('opacity-50', 'cursor-not-allowed');
    }
}

/**
 * 統合タスクフォームモーダル（新規作成・編集）と閲覧専用詳細モーダルを初期化する
 *
 * @param {{ openModal: (id: string) => void, closeModal: (id: string) => void }} ctx
 */
export function initSingleTaskModals(ctx) {
    const formModal = document.getElementById('task-form-modal');
    const detailModal = document.getElementById('task-detail-modal');
    const createBtn = document.getElementById('open-task-create-modal-btn');

    let editingTaskId = null;

    if (formModal) {
        const form = formModal.querySelector('#task-form');
        const methodInput = formModal.querySelector('#task-form-method');
        const modeInput = formModal.querySelector('#task-form-mode');
        const editUrlInput = formModal.querySelector('#task-form-edit-url');
        const modalTitle = formModal.querySelector('#task-form-modal-title');
        const modalIcon = formModal.querySelector('#task-form-modal-icon');
        const submitBtn = formModal.querySelector('#task-form-submit-btn');

        const groupSelect = formModal.querySelector('#task-form-group-id');
        const titleInput = formModal.querySelector('#task-form-title');
        const startDateInput = formModal.querySelector('#task-form-start-date');
        const startTimeInput = formModal.querySelector('#task-form-start-time');
        const endDateInput = formModal.querySelector('#task-form-end-date');
        const endTimeInput = formModal.querySelector('#task-form-end-time');
        const routineCheckbox = formModal.querySelector('#task-form-is-routine');
        const taskTypeHidden = formModal.querySelector('#task-form-task-type-hidden');
        const criticalCheckbox = formModal.querySelector('#task-form-is-critical');
        const locationInput = formModal.querySelector('#task-form-location');
        const requiredPeopleInput = formModal.querySelector('#task-form-required-people-count');
        const isAtLeastCheckbox = formModal.querySelector('#task-form-is-at-least');
        const isAtLeastWrap = formModal.querySelector('#task-form-is-at-least-wrap');
        const contentInput = formModal.querySelector('#task-form-content');

        const defaultDate = formModal.dataset.defaultDate || '';

        const applySuggestedDateTime = () => {
            if (!groupSelect || !startDateInput || !startTimeInput || !endDateInput || !endTimeInput) {
                return;
            }
            const opt = groupSelect.options[groupSelect.selectedIndex];
            const suggestedDate = opt?.dataset?.suggestedDate || defaultDate;
            const suggestedTime = opt?.dataset?.suggestedStart || '09:00';

            if (suggestedDate) {
                startDateInput.value = suggestedDate;
                endDateInput.value = suggestedDate;
            }
            startTimeInput.value = suggestedTime;

            const startMs = dateTimeToMs(startDateInput.value, startTimeInput.value);
            if (startMs !== null) {
                const endDt = new Date(startMs + 60 * 60 * 1000);
                const y = endDt.getFullYear();
                const mo = String(endDt.getMonth() + 1).padStart(2, '0');
                const d = String(endDt.getDate()).padStart(2, '0');
                const h = String(endDt.getHours()).padStart(2, '0');
                const mi = String(endDt.getMinutes()).padStart(2, '0');
                endDateInput.value = `${y}-${mo}-${d}`;
                endTimeInput.value = `${h}:${mi}`;
            }
        };

        const openCreateModal = (presetGroupId = '') => {
            editingTaskId = null;
            form.action = formModal.dataset.storeUrl || '';
            methodInput.value = 'POST';
            modeInput.value = 'create';
            editUrlInput.value = '';
            modalTitle.textContent = 'タスクを追加';
            modalIcon.textContent = '📝';
            submitBtn.textContent = '登録する';

            titleInput.value = '';
            routineCheckbox.checked = false;
            taskTypeHidden.value = 'spot';
            criticalCheckbox.checked = false;
            locationInput.value = '';
            if (requiredPeopleInput) {
                requiredPeopleInput.value = '';
            }
            if (isAtLeastCheckbox) {
                isAtLeastCheckbox.checked = false;
            }
            syncRequiredPeopleControls(requiredPeopleInput, isAtLeastCheckbox, isAtLeastWrap);
            contentInput.value = '';

            if (presetGroupId && groupSelect.querySelector(`option[value="${presetGroupId}"]`)) {
                groupSelect.value = String(presetGroupId);
                applySuggestedDateTime();
            } else {
                groupSelect.value = '';
                startDateInput.value = defaultDate;
                endDateInput.value = defaultDate;
                startTimeInput.value = '09:00';
                endTimeInput.value = '10:00';
            }

            syncRoutineAvailability(formModal);
            checkAndRenderOverlapWarning(formModal, null);
            ctx.openModal('task-form-modal');
        };

        const openEditModal = (payload) => {
            editingTaskId = Number(payload.id) || null;
            form.action = payload.update_url || '';
            methodInput.value = 'PUT';
            modeInput.value = 'edit';
            editUrlInput.value = payload.update_url || '';
            modalTitle.textContent = 'タスクを編集';
            modalIcon.textContent = '✏️';
            submitBtn.textContent = '変更を保存';

            groupSelect.value = String(payload.task_group_id || '');
            titleInput.value = payload.title || '';
            startDateInput.value = payload.start_date || defaultDate;
            startTimeInput.value = payload.start_time || '09:00';
            endDateInput.value = payload.end_date || payload.start_date || defaultDate;
            endTimeInput.value = payload.end_time || '10:00';
            routineCheckbox.checked = payload.task_type === 'routine';
            taskTypeHidden.value = payload.task_type === 'routine' ? 'routine' : 'spot';
            criticalCheckbox.checked = Boolean(payload.is_critical);
            locationInput.value = payload.location || '';
            if (requiredPeopleInput) {
                requiredPeopleInput.value = payload.required_people_count ? String(payload.required_people_count) : '';
            }
            if (isAtLeastCheckbox) {
                isAtLeastCheckbox.checked = Boolean(payload.required_people_count) && Boolean(payload.is_at_least);
            }
            syncRequiredPeopleControls(requiredPeopleInput, isAtLeastCheckbox, isAtLeastWrap);
            contentInput.value = payload.content || '';

            syncRoutineAvailability(formModal);
            checkAndRenderOverlapWarning(formModal, editingTaskId);
            ctx.openModal('task-form-modal');
        };

        createBtn?.addEventListener('click', () => openCreateModal(''));

        document.querySelectorAll('.js-open-task-create-for-group').forEach((btn) => {
            btn.addEventListener('click', () => {
                openCreateModal(btn.dataset.groupId || '');
            });
        });

        groupSelect?.addEventListener('change', () => {
            syncRoutineAvailability(formModal);
            if (modeInput.value === 'create') {
                applySuggestedDateTime();
            }
            checkAndRenderOverlapWarning(formModal, editingTaskId);
        });

        routineCheckbox?.addEventListener('change', () => {
            taskTypeHidden.value = routineCheckbox.checked ? 'routine' : 'spot';
        });

        requiredPeopleInput?.addEventListener('input', () => {
            syncRequiredPeopleControls(requiredPeopleInput, isAtLeastCheckbox, isAtLeastWrap);
        });
        requiredPeopleInput?.addEventListener('change', () => {
            syncRequiredPeopleControls(requiredPeopleInput, isAtLeastCheckbox, isAtLeastWrap);
        });

        const handleStartChange = () => {
            ensureEndAfterStart(startDateInput, startTimeInput, endDateInput, endTimeInput);
            checkAndRenderOverlapWarning(formModal, editingTaskId);
        };

        startDateInput?.addEventListener('change', handleStartChange);
        startTimeInput?.addEventListener('change', handleStartChange);
        endDateInput?.addEventListener('change', () => checkAndRenderOverlapWarning(formModal, editingTaskId));
        endTimeInput?.addEventListener('change', () => checkAndRenderOverlapWarning(formModal, editingTaskId));

        document.querySelectorAll('.js-open-task-edit').forEach((btn) => {
            btn.addEventListener('click', () => {
                const row = btn.closest('.js-task-row');
                if (!row?.dataset.taskPayload) {
                    return;
                }
                try {
                    openEditModal(JSON.parse(row.dataset.taskPayload));
                } catch {
                    // noop
                }
            });
        });

        if (formModal.dataset.reopenOnError === '1') {
            syncRoutineAvailability(formModal);
            syncRequiredPeopleControls(requiredPeopleInput, isAtLeastCheckbox, isAtLeastWrap);
            ctx.openModal('task-form-modal');
        }
    }

    if (detailModal) {
        const openDetailModal = (payload) => {
            const groupBadge = detailModal.querySelector('#detail-modal-group-badge');
            const sectionBadge = detailModal.querySelector('#detail-modal-section-badge');
            const typeBadge = detailModal.querySelector('#detail-modal-type-badge');
            const criticalBadge = detailModal.querySelector('#detail-modal-critical-badge');
            const titleEl = detailModal.querySelector('#detail-modal-title');
            const dtEl = detailModal.querySelector('#detail-modal-datetime');
            const locationEl = detailModal.querySelector('#detail-modal-location');
            const requiredPeopleEl = detailModal.querySelector('#detail-modal-required-people');
            const contentEl = detailModal.querySelector('#detail-modal-content');

            if (groupBadge) {
                groupBadge.textContent = `${payload.group_icon || '📂'} ${payload.group_name || 'グループ'}`.trim();
            }
            if (sectionBadge) {
                sectionBadge.textContent = `${payload.section_icon || '⚠️'} ${payload.section_name || '担当班未設定'}`.trim();
            }
            if (typeBadge) {
                typeBadge.textContent = `${payload.task_type_icon || ''} ${payload.task_type_short_label || ''}`.trim();
            }
            if (criticalBadge) {
                criticalBadge.classList.toggle('hidden', !payload.is_critical);
            }
            if (titleEl) {
                titleEl.textContent = payload.title || '';
            }
            if (dtEl) {
                dtEl.textContent = payload.date_time_range || `${payload.start_date || ''} ${payload.start_time || '--:--'}〜${payload.end_time || '--:--'}`;
            }
            if (locationEl) {
                locationEl.textContent = payload.location || '指定なし';
            }
            if (requiredPeopleEl) {
                requiredPeopleEl.textContent = payload.required_people_label || '未設定';
            }
            if (contentEl) {
                contentEl.textContent = payload.content || '（作業内容の登録はありません）';
            }

            ctx.openModal('task-detail-modal');
        };

        document.querySelectorAll('.js-open-task-detail').forEach((btn) => {
            btn.addEventListener('click', () => {
                const row = btn.closest('.js-task-row');
                if (!row?.dataset.taskPayload) {
                    return;
                }
                try {
                    openDetailModal(JSON.parse(row.dataset.taskPayload));
                } catch {
                    // noop
                }
            });
        });
    }
}
