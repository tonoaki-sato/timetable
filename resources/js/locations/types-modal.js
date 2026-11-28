/**
 * 拠点タイプ（種別マスタ）管理モーダル制御 (CSP準拠・外部JavaScriptモジュール)
 */
export function initLocationTypesModals() {
    const managerModal = document.getElementById('location-types-manager-modal');
    const typeModal = document.getElementById('type-modal');
    const form = document.getElementById('type-modal-form');
    const modalTitle = document.getElementById('type-modal-title');
    const methodContainer = document.getElementById('type-form-method');

    const openManager = () => {
        if (!managerModal) return;
        managerModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    const closeManager = () => {
        if (!managerModal) return;
        managerModal.classList.add('hidden');
        if (!typeModal || typeModal.classList.contains('hidden')) {
            document.body.classList.remove('overflow-hidden');
        }
    };

    const closeTypeModal = () => {
        if (!typeModal) return;
        typeModal.classList.add('hidden');
        if (!managerModal || managerModal.classList.contains('hidden')) {
            document.body.classList.remove('overflow-hidden');
        }
    };

    if (managerModal?.dataset.openOnLoad === '1') {
        openManager();
    }

    document.querySelectorAll('[data-action="open-location-types-manager"]').forEach((btn) => {
        btn.addEventListener('click', openManager);
    });

    document.querySelectorAll('[data-action="close-location-types-manager"]').forEach((btn) => {
        btn.addEventListener('click', closeManager);
    });

    managerModal?.addEventListener('click', (e) => {
        if (e.target === managerModal) {
            closeManager();
        }
    });

    if (typeModal && form) {
        document.querySelectorAll('[data-action="open-type-modal"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.dataset.mode;
                const storeUrl = btn.dataset.storeUrl;
                const updateUrl = btn.dataset.updateUrl;

                if (mode === 'create') {
                    if (modalTitle) {
                        modalTitle.innerHTML = '<span>🏷️</span><span>新しい拠点タイプの追加</span>';
                    }
                    form.action = storeUrl || form.action;
                    if (methodContainer) {
                        methodContainer.innerHTML = '';
                    }
                    form.reset();
                } else if (mode === 'edit') {
                    if (modalTitle) {
                        modalTitle.innerHTML = '<span>🏷️</span><span>拠点タイプの編集</span>';
                    }
                    form.action = updateUrl || form.action;
                    if (methodContainer) {
                        methodContainer.innerHTML = '<input type="hidden" name="_method" value="PUT">';
                    }

                    try {
                        const type = JSON.parse(btn.dataset.type || '{}');
                        const labelInput = document.getElementById('type_label');
                        const nameInput = document.getElementById('type_name');
                        const descInput = document.getElementById('type_description');
                        const orderInput = document.getElementById('type_display_order');
                        const activeInput = document.getElementById('type_is_active');

                        if (labelInput) labelInput.value = type.label || '';
                        if (nameInput) nameInput.value = type.name || '';
                        if (descInput) descInput.value = type.description || '';
                        if (orderInput) orderInput.value = type.display_order ?? 10;
                        if (activeInput) activeInput.checked = Boolean(type.is_active);
                    } catch (e) {
                        console.error('Failed to parse type data', e);
                    }
                }

                typeModal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            });
        });

        document.querySelectorAll('[data-action="close-type-modal"]').forEach((btn) => {
            btn.addEventListener('click', closeTypeModal);
        });

        typeModal.addEventListener('click', (e) => {
            if (e.target === typeModal) {
                closeTypeModal();
            }
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (typeModal && !typeModal.classList.contains('hidden')) {
            closeTypeModal();
            return;
        }
        if (managerModal && !managerModal.classList.contains('hidden')) {
            closeManager();
        }
    });
}
