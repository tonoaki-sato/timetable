/**
 * タスクグループへの担当班後付け割当・変更・解除モーダルを初期化する
 *
 * @param {{ openModal: (id: string) => void, closeModal: (id: string) => void }} ctx
 */
export function initAssignLaneModal(ctx) {
    const modal = document.getElementById('assign-lane-modal');
    if (!modal) {
        return;
    }

    const form = modal.querySelector('#assign-lane-form');
    const groupNameEl = modal.querySelector('#assign-lane-group-name');
    const laneSelect = modal.querySelector('#assign-lane-select');
    const warningEl = modal.querySelector('#assign-lane-timeslot-warning');
    const routineCountEl = modal.querySelector('#assign-lane-routine-count');

    let currentRoutineCount = 0;

    const updateWarning = () => {
        if (!laneSelect || !warningEl) {
            return;
        }
        const opt = laneSelect.options[laneSelect.selectedIndex];
        const isTimeSlot = opt?.dataset?.laneType === 'time_slot';
        if (isTimeSlot && currentRoutineCount > 0) {
            if (routineCountEl) {
                routineCountEl.textContent = String(currentRoutineCount);
            }
            warningEl.classList.remove('hidden');
        } else {
            warningEl.classList.add('hidden');
        }
    };

    laneSelect?.addEventListener('change', updateWarning);

    document.querySelectorAll('.js-open-assign-lane').forEach((btn) => {
        btn.addEventListener('click', () => {
            const card = btn.closest('.js-task-group-card');
            if (!card?.dataset.groupPayload) {
                return;
            }
            let payload;
            try {
                payload = JSON.parse(card.dataset.groupPayload);
            } catch {
                return;
            }

            form.action = payload.assign_lane_url || '';
            groupNameEl.textContent = `${payload.icon_label || '📂'} ${payload.name || ''}`.trim();
            laneSelect.value = payload.lane_id ? String(payload.lane_id) : '';
            currentRoutineCount = Number(payload.routine_tasks_count) || 0;

            updateWarning();
            ctx.openModal('assign-lane-modal');
        });
    });
}
