import { checkAndRenderOverlapWarning, ensureEndAfterStart, timeToMinutes } from './overlap.js';

/**
 * 分単位を HH:MM へ整形する
 *
 * @param {number} minutes
 * @returns {string}
 */
function formatMinutes(minutes) {
    const clamped = Math.max(0, Math.min(minutes, 23 * 60 + 59));
    const h = String(Math.floor(clamped / 60)).padStart(2, '0');
    const m = String(clamped % 60).padStart(2, '0');
    return `${h}:${m}`;
}

/**
 * 担当班種別（full_day / time_slot）に応じて定常業務トグルを切り替える
 *
 * @param {HTMLElement} formModal
 */
function syncRoutineAvailability(formModal) {
    const laneSelect = formModal.querySelector('#task-form-lane-id');
    const routineWrap = formModal.querySelector('#task-form-routine-wrap');
    const routineCheckbox = formModal.querySelector('#task-form-is-routine');
    const taskTypeHidden = formModal.querySelector('#task-form-task-type-hidden');
    const noteEl = formModal.querySelector('#task-form-lane-type-note');

    if (!laneSelect || !routineCheckbox || !taskTypeHidden) {
        return;
    }

    const selectedOption = laneSelect.options[laneSelect.selectedIndex];
    const laneType = selectedOption?.dataset?.laneType || 'full_day';
    const isTimeSlot = laneType === 'time_slot';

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
 * 統合フォームモーダル（新規作成・編集）と読み取り専用詳細モーダルを初期化する
 *
 * @param {{ openModal: (id: string) => void, closeModal: (id: string) => void, getActiveFilterLaneId: () => string }} ctx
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

        const laneSelect = formModal.querySelector('#task-form-lane-id');
        const titleInput = formModal.querySelector('#task-form-title');
        const startInput = formModal.querySelector('#task-form-start-time');
        const endInput = formModal.querySelector('#task-form-end-time');
        const peopleInput = formModal.querySelector('#task-form-required-people');
        const atLeastCheckbox = formModal.querySelector('#task-form-is-at-least');
        const routineCheckbox = formModal.querySelector('#task-form-is-routine');
        const taskTypeHidden = formModal.querySelector('#task-form-task-type-hidden');
        const criticalCheckbox = formModal.querySelector('#task-form-is-critical');
        const locationInput = formModal.querySelector('#task-form-location');
        const contentInput = formModal.querySelector('#task-form-content');

        const applySuggestedStartTime = () => {
            if (!laneSelect || !startInput || !endInput) {
                return;
            }
            const opt = laneSelect.options[laneSelect.selectedIndex];
            const suggested = opt?.dataset?.suggestedStart;
            if (!suggested) {
                return;
            }
            startInput.value = suggested;
            const sMin = timeToMinutes(suggested);
            if (sMin !== null) {
                endInput.value = formatMinutes(sMin + 60);
            }
        };

        const openCreateModal = () => {
            editingTaskId = null;
            form.action = formModal.dataset.storeUrl || '';
            methodInput.value = 'POST';
            modeInput.value = 'create';
            editUrlInput.value = '';
            modalTitle.textContent = 'タスクを追加';
            modalIcon.textContent = '📝';
            submitBtn.textContent = '登録する';

            titleInput.value = '';
            peopleInput.value = '1';
            atLeastCheckbox.checked = false;
            routineCheckbox.checked = false;
            taskTypeHidden.value = 'spot';
            criticalCheckbox.checked = false;
            locationInput.value = '';
            contentInput.value = '';

            const filteredLaneId = ctx.getActiveFilterLaneId();
            if (filteredLaneId && laneSelect.querySelector(`option[value="${filteredLaneId}"]`)) {
                laneSelect.value = filteredLaneId;
                applySuggestedStartTime();
            } else {
                laneSelect.value = '';
                startInput.value = '09:00';
                endInput.value = '10:00';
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

            laneSelect.value = String(payload.timetable_lane_id || '');
            titleInput.value = payload.title || '';
            startInput.value = payload.start_time || '09:00';
            endInput.value = payload.end_time || '10:00';
            peopleInput.value = String(payload.required_people_count || 1);
            atLeastCheckbox.checked = Boolean(payload.is_at_least);
            routineCheckbox.checked = payload.task_type === 'routine';
            taskTypeHidden.value = payload.task_type === 'routine' ? 'routine' : 'spot';
            criticalCheckbox.checked = Boolean(payload.is_critical);
            locationInput.value = payload.location || '';
            contentInput.value = payload.content || '';

            syncRoutineAvailability(formModal);
            checkAndRenderOverlapWarning(formModal, editingTaskId);
            ctx.openModal('task-form-modal');
        };

        createBtn?.addEventListener('click', openCreateModal);

        laneSelect?.addEventListener('change', () => {
            syncRoutineAvailability(formModal);
            if (modeInput.value === 'create') {
                applySuggestedStartTime();
            }
            checkAndRenderOverlapWarning(formModal, editingTaskId);
        });

        routineCheckbox?.addEventListener('change', () => {
            taskTypeHidden.value = routineCheckbox.checked ? 'routine' : 'spot';
        });

        startInput?.addEventListener('change', () => {
            ensureEndAfterStart(startInput, endInput);
            checkAndRenderOverlapWarning(formModal, editingTaskId);
        });

        endInput?.addEventListener('change', () => {
            checkAndRenderOverlapWarning(formModal, editingTaskId);
        });

        document.querySelectorAll('.js-open-task-edit').forEach((btn) => {
            btn.addEventListener('click', () => {
                const row = btn.closest('.js-task-row');
                if (!row?.dataset.taskPayload) {
                    return;
                }
                try {
                    const payload = JSON.parse(row.dataset.taskPayload);
                    openEditModal(payload);
                } catch {
                    // noop
                }
            });
        });

        if (formModal.dataset.reopenOnError === '1') {
            syncRoutineAvailability(formModal);
            ctx.openModal('task-form-modal');
        }
    }

    if (detailModal) {
        const openDetailModal = (payload) => {
            const laneBadge = detailModal.querySelector('#detail-modal-lane-badge');
            const typeBadge = detailModal.querySelector('#detail-modal-type-badge');
            const criticalBadge = detailModal.querySelector('#detail-modal-critical-badge');
            const titleEl = detailModal.querySelector('#detail-modal-title');
            const timeEl = detailModal.querySelector('#detail-modal-time');
            const peopleEl = detailModal.querySelector('#detail-modal-people');
            const locationEl = detailModal.querySelector('#detail-modal-location');
            const leadLabelEl = detailModal.querySelector('#detail-modal-lead-label');
            const leadStaffEl = detailModal.querySelector('#detail-modal-lead-staff');
            const contentEl = detailModal.querySelector('#detail-modal-content');

            if (laneBadge) {
                const icon = payload.lane_icon ? `${payload.lane_icon} ` : '';
                const parentPrefix = payload.parent_lane_name ? `${payload.parent_lane_name} > ` : '';
                laneBadge.textContent = `${parentPrefix}${icon}${payload.lane_name || '担当班'}`;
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
            if (timeEl) {
                timeEl.textContent = `${payload.start_time || '--:--'} 〜 ${payload.end_time || '--:--'}`;
            }
            if (peopleEl) {
                peopleEl.textContent = payload.required_people_label || `${payload.required_people_count || 1}名`;
            }
            if (locationEl) {
                locationEl.textContent = payload.location || '指定なし';
            }
            if (leadLabelEl) {
                leadLabelEl.textContent = payload.lead_role_label || '班責任者';
            }
            if (leadStaffEl) {
                leadStaffEl.textContent = payload.lead_staff_name || '未設定';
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
                    const payload = JSON.parse(row.dataset.taskPayload);
                    openDetailModal(payload);
                } catch {
                    // noop
                }
            });
        });
    }
}
