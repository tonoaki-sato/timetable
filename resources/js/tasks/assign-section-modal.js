/**
 * タスクグループへの担当班後付け割当・変更・解除モーダルを初期化する
 *
 * @param {{ openModal: (id: string) => void, closeModal: (id: string) => void }} ctx
 */
export function initAssignSectionModal(ctx) {
    const modal = document.getElementById('assign-section-modal');
    if (!modal) {
        return;
    }

    const form = modal.querySelector('#assign-section-form');
    const groupNameEl = modal.querySelector('#assign-section-group-name');
    const sectionSelect = modal.querySelector('#assign-section-select');
    const warningEl = modal.querySelector('#assign-section-timeslot-warning');
    const routineCountEl = modal.querySelector('#assign-section-routine-count');

    let currentRoutineCount = 0;

    const updateWarning = () => {
        if (!sectionSelect || !warningEl) {
            return;
        }
        const opt = sectionSelect.options[sectionSelect.selectedIndex];
        const isTimeSlot = opt?.dataset?.sectionType === 'time_slot';
        if (isTimeSlot && currentRoutineCount > 0) {
            if (routineCountEl) {
                routineCountEl.textContent = String(currentRoutineCount);
            }
            warningEl.classList.remove('hidden');
        } else {
            warningEl.classList.add('hidden');
        }
    };

    sectionSelect?.addEventListener('change', updateWarning);

    document.querySelectorAll('.js-open-assign-section').forEach((btn) => {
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

            form.action = payload.assign_section_url || '';
            groupNameEl.textContent = `${payload.icon_label || '📂'} ${payload.name || ''}`.trim();
            sectionSelect.value = payload.section_id ? String(payload.section_id) : '';
            currentRoutineCount = Number(payload.routine_tasks_count) || 0;

            updateWarning();
            ctx.openModal('assign-section-modal');
        });
    });
}
