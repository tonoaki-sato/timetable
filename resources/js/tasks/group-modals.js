/**
 * タスクグループ作成・編集・削除モーダルを初期化する
 *
 * @param {{ openModal: (id: string) => void, closeModal: (id: string) => void }} ctx
 */
export function initGroupModals(ctx) {
    const formModal = document.getElementById('group-form-modal');
    const deleteModal = document.getElementById('group-delete-modal');

    if (formModal) {
        const form = formModal.querySelector('#group-form');
        const methodInput = formModal.querySelector('#group-form-method');
        const modeInput = formModal.querySelector('#group-form-mode');
        const editUrlInput = formModal.querySelector('#group-form-edit-url');
        const modalTitle = formModal.querySelector('#group-form-modal-title');
        const modalIcon = formModal.querySelector('#group-form-modal-icon');
        const submitBtn = formModal.querySelector('#group-form-submit-btn');

        const nameInput = formModal.querySelector('#group-form-name');
        const sectionSelect = formModal.querySelector('#group-form-section-id');
        const iconInput = formModal.querySelector('#group-form-icon');
        const colorSelect = formModal.querySelector('#group-form-color');
        const descInput = formModal.querySelector('#group-form-description');
        const activeCheckbox = formModal.querySelector('#group-form-is-active');

        const openCreate = () => {
            form.action = formModal.dataset.storeUrl || '';
            methodInput.value = 'POST';
            modeInput.value = 'create';
            editUrlInput.value = '';
            modalTitle.textContent = 'タスクグループを追加';
            modalIcon.textContent = '📂';
            submitBtn.textContent = 'グループを作成';

            nameInput.value = '';
            sectionSelect.value = '';
            iconInput.value = '';
            colorSelect.value = 'indigo';
            descInput.value = '';
            activeCheckbox.checked = true;

            ctx.openModal('group-form-modal');
        };

        const openEdit = (payload) => {
            form.action = payload.update_url || '';
            methodInput.value = 'PUT';
            modeInput.value = 'edit';
            editUrlInput.value = payload.update_url || '';
            modalTitle.textContent = 'タスクグループを編集';
            modalIcon.textContent = '✏️';
            submitBtn.textContent = '変更を保存';

            nameInput.value = payload.name || '';
            sectionSelect.value = payload.section_id ? String(payload.section_id) : '';
            iconInput.value = payload.icon || '';
            colorSelect.value = payload.color || 'slate';
            descInput.value = payload.description || '';
            activeCheckbox.checked = Boolean(payload.is_active);

            ctx.openModal('group-form-modal');
        };

        document.getElementById('open-group-create-modal-btn')?.addEventListener('click', openCreate);
        document.querySelectorAll('.js-open-group-create').forEach((btn) => {
            btn.addEventListener('click', openCreate);
        });

        document.querySelectorAll('.js-open-group-edit').forEach((btn) => {
            btn.addEventListener('click', () => {
                const card = btn.closest('.js-task-group-card');
                if (!card?.dataset.groupPayload) {
                    return;
                }
                try {
                    openEdit(JSON.parse(card.dataset.groupPayload));
                } catch {
                    // noop
                }
            });
        });

        formModal.querySelectorAll('.js-group-emoji-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (iconInput && btn.dataset.emoji) {
                    iconInput.value = btn.dataset.emoji;
                }
            });
        });

        if (formModal.dataset.reopenOnError === '1') {
            ctx.openModal('group-form-modal');
        }
    }

    if (deleteModal) {
        const form = deleteModal.querySelector('#group-delete-form');
        const nameEl = deleteModal.querySelector('#group-delete-name');
        const emptyMsg = deleteModal.querySelector('#group-delete-empty-msg');
        const withTasksWrap = deleteModal.querySelector('#group-delete-with-tasks-options');
        const countEl = deleteModal.querySelector('#group-delete-tasks-count');
        const migrateSelect = deleteModal.querySelector('#group-delete-migrate-select');
        const cascadeCheckbox = deleteModal.querySelector('#group-delete-cascade-checkbox');

        document.querySelectorAll('.js-open-group-delete').forEach((btn) => {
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

                form.action = payload.destroy_url || '';
                nameEl.textContent = payload.name || '';
                migrateSelect.value = '';
                cascadeCheckbox.checked = false;

                Array.from(migrateSelect.options).forEach((opt) => {
                    opt.hidden = opt.value !== '' && Number(opt.value) === Number(payload.id);
                    opt.disabled = opt.hidden;
                });

                const count = Number(payload.tasks_count) || 0;
                if (count > 0) {
                    countEl.textContent = String(count);
                    emptyMsg.classList.add('hidden');
                    withTasksWrap.classList.remove('hidden');
                } else {
                    emptyMsg.classList.remove('hidden');
                    withTasksWrap.classList.add('hidden');
                }

                ctx.openModal('group-delete-modal');
            });
        });

        migrateSelect?.addEventListener('change', () => {
            if (migrateSelect.value !== '' && cascadeCheckbox) {
                cascadeCheckbox.checked = false;
            }
        });

        cascadeCheckbox?.addEventListener('change', () => {
            if (cascadeCheckbox.checked && migrateSelect) {
                migrateSelect.value = '';
            }
        });
    }
}
