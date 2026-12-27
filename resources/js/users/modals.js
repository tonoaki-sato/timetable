/**
 * ユーザー詳細（閲覧専用）・新規登録・編集モーダル制御
 */
export function initUserModals(app) {
    const detailModal = document.getElementById('modal-user-detail');
    const formModal = document.getElementById('modal-user-form');
    const form = document.getElementById('form-user-mutation');
    const actorIsAdmin = app?.dataset.actorIsAdmin === '1';

    const closeAllModals = () => {
        detailModal?.classList.add('hidden');
        formModal?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const openModal = (modal) => {
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    document.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', closeAllModals);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });

    // 1. 閲覧専用詳細モーダル
    const detailInitial = document.getElementById('detail-user-initial');
    const detailName = document.getElementById('detail-user-name');
    const detailSelfBadge = document.getElementById('detail-user-self-badge');
    const detailId = document.getElementById('detail-user-id');
    const detailEmail = document.getElementById('detail-user-email');
    const detailRole = document.getElementById('detail-user-role');
    const detailStatus = document.getElementById('detail-user-status');
    const detailLastLogin = document.getElementById('detail-user-last-login');
    const detailCreatedAt = document.getElementById('detail-user-created-at');

    const openDetailWithPayload = (payload) => {
        if (!detailModal || !payload || !payload.id) return;

        if (detailInitial) detailInitial.textContent = payload.initial || 'U';
        if (detailName) detailName.textContent = payload.name || '—';
        if (detailSelfBadge) detailSelfBadge.classList.toggle('hidden', !payload.is_self);
        if (detailId) detailId.textContent = payload.id ? `#${payload.id}` : '';
        if (detailEmail) detailEmail.textContent = payload.email || '—';
        if (detailRole) detailRole.textContent = payload.role_full_label || payload.role_label || '—';
        if (detailStatus) {
            detailStatus.textContent = payload.status_detail_label || payload.status_label || '—';
            detailStatus.className = `text-xs font-bold ${payload.is_active ? 'text-emerald-600' : 'text-red-600'}`;
        }
        if (detailLastLogin) detailLastLogin.textContent = payload.last_login_at || '未ログイン';
        if (detailCreatedAt) detailCreatedAt.textContent = payload.created_at || '-';

        openModal(detailModal);
    };

    document.querySelectorAll('.btn-view-user').forEach((btn) => {
        btn.addEventListener('click', () => {
            const row = btn.closest('tr.user-row');
            if (!row) return;
            try {
                const payload = JSON.parse(row.dataset.user || '{}');
                openDetailWithPayload(payload);
            } catch {
                // ignore malformed json
            }
        });
    });

    const openDetailById = (userId) => {
        const row = document.querySelector(`tr.user-row[data-user-id="${CSS.escape(String(userId))}"]`);
        if (!row) return;
        try {
            const payload = JSON.parse(row.dataset.user || '{}');
            openDetailWithPayload(payload);
        } catch {
            // ignore malformed json
        }
    };

    // 2. 登録・編集フォームモーダル
    if (form && formModal) {
        const modalTitleEl = document.getElementById('user-form-modal-title');
        const methodInput = document.getElementById('user-form-method');
        const actionMirrorInput = document.getElementById('user-form-action-mirror');
        const methodMirrorInput = document.getElementById('user-form-method-mirror');
        const selfMirrorInput = document.getElementById('user-form-self-mirror');
        const submitBtn = document.getElementById('user-form-submit-btn');

        const inputName = document.getElementById('user_name');
        const inputEmail = document.getElementById('user_email');
        const radioOperator = document.getElementById('user_role_operator');
        const radioAdmin = document.getElementById('user_role_admin');
        const inputIsActive = document.getElementById('user_is_active');
        const isActiveLabel = document.getElementById('user-is-active-label');
        const inputCurrentPassword = document.getElementById('user_current_password');
        const currentPasswordGroup = document.getElementById('user-current-password-group');
        const inputPassword = document.getElementById('user_password');
        const inputPasswordConfirm = document.getElementById('user_password_confirmation');

        const roleAdminSection = document.getElementById('user-role-admin-section');
        const roleReadonlySection = document.getElementById('user-role-readonly-section');
        const readonlyRoleLabel = document.getElementById('user-readonly-role-label');
        const selfRoleWarning = document.getElementById('user-self-role-warning');
        const selfActiveWarning = document.getElementById('user-self-active-warning');

        const passwordEditHint = document.getElementById('user-password-edit-hint');
        const passwordLabel = document.getElementById('user-password-label');
        const passwordRequiredMark = document.getElementById('user-password-required-mark');
        const passwordConfirmLabel = document.getElementById('user-password-confirm-label');
        const passwordConfirmRequiredMark = document.getElementById('user-password-confirm-required-mark');

        const setTitleText = (text) => {
            if (!modalTitleEl) return;
            const spans = modalTitleEl.querySelectorAll('span');
            if (spans.length >= 2) {
                spans[1].textContent = text;
            } else {
                modalTitleEl.textContent = text;
            }
        };

        const syncCurrentPasswordRequirement = () => {
            if (!inputCurrentPassword) return;
            const isSelfEdit = (methodInput?.value || '').toUpperCase() === 'PUT' && selfMirrorInput?.value === '1';
            inputCurrentPassword.disabled = !isSelfEdit;
            inputCurrentPassword.required = Boolean(isSelfEdit && inputPassword?.value.trim());
        };

        inputPassword?.addEventListener('input', syncCurrentPasswordRequirement);

        const configureRoleAndPasswordFields = ({ isEdit, isSelf, role, roleFullLabel }) => {
            const showCurrentPassword = isEdit && isSelf;
            currentPasswordGroup?.classList.toggle('hidden', !showCurrentPassword);
            if (inputCurrentPassword) {
                inputCurrentPassword.disabled = !showCurrentPassword;
                inputCurrentPassword.required = Boolean(showCurrentPassword && inputPassword?.value.trim());
            }

            if (isEdit) {
                if (passwordEditHint) passwordEditHint.classList.remove('hidden');
                if (passwordLabel) passwordLabel.textContent = '新しいパスワード';
                if (passwordRequiredMark) {
                    passwordRequiredMark.textContent = '(10文字以上・英数字混在・任意)';
                    passwordRequiredMark.className = 'text-slate-400 font-normal';
                }
                if (passwordConfirmLabel) passwordConfirmLabel.textContent = '新しいパスワード（確認用）';
                if (passwordConfirmRequiredMark) passwordConfirmRequiredMark.classList.add('hidden');
                if (inputPassword) {
                    inputPassword.required = false;
                    inputPassword.placeholder = '変更しない場合は空欄';
                }
                if (inputPasswordConfirm) {
                    inputPasswordConfirm.required = false;
                    inputPasswordConfirm.placeholder = '変更しない場合は空欄';
                }
                if (isActiveLabel) isActiveLabel.textContent = 'アカウントを有効にする';
            } else {
                if (passwordEditHint) passwordEditHint.classList.add('hidden');
                if (passwordLabel) passwordLabel.textContent = '初期パスワード';
                if (passwordRequiredMark) {
                    passwordRequiredMark.textContent = '* (10文字以上・英数字混在)';
                    passwordRequiredMark.className = 'text-red-500';
                }
                if (passwordConfirmLabel) passwordConfirmLabel.textContent = 'パスワード（確認用）';
                if (passwordConfirmRequiredMark) passwordConfirmRequiredMark.classList.remove('hidden');
                if (inputPassword) {
                    inputPassword.required = true;
                    inputPassword.placeholder = '••••••••';
                }
                if (inputPasswordConfirm) {
                    inputPasswordConfirm.required = true;
                    inputPasswordConfirm.placeholder = '••••••••';
                }
                if (isActiveLabel) isActiveLabel.textContent = 'アカウントを直ちに有効化する';
            }

            if (actorIsAdmin) {
                roleAdminSection?.classList.remove('hidden');
                roleReadonlySection?.classList.add('hidden');

                const disableSelfControls = isEdit && isSelf;
                if (radioOperator) radioOperator.disabled = disableSelfControls;
                if (radioAdmin) radioAdmin.disabled = disableSelfControls;
                if (inputIsActive) inputIsActive.disabled = disableSelfControls;
                selfRoleWarning?.classList.toggle('hidden', !disableSelfControls);
                selfActiveWarning?.classList.toggle('hidden', !disableSelfControls);

                if (role === 'admin') {
                    if (radioAdmin) radioAdmin.checked = true;
                } else if (radioOperator) {
                    radioOperator.checked = true;
                }
            } else {
                roleAdminSection?.classList.add('hidden');
                roleReadonlySection?.classList.remove('hidden');
                if (readonlyRoleLabel) {
                    readonlyRoleLabel.textContent = roleFullLabel || '本部オペレーター (operator)';
                }
            }
        };

        const btnCreate = document.getElementById('btn-open-create-user');
        if (btnCreate) {
            btnCreate.addEventListener('click', () => {
                const storeUrl = btnCreate.dataset.storeUrl || app?.dataset.storeUrl || '/users';
                form.action = storeUrl;
                if (methodInput) methodInput.value = 'POST';
                if (actionMirrorInput) actionMirrorInput.value = storeUrl;
                if (methodMirrorInput) methodMirrorInput.value = 'POST';
                if (selfMirrorInput) selfMirrorInput.value = '0';

                setTitleText('新規ユーザー登録');
                if (submitBtn) submitBtn.textContent = 'ユーザーを登録する';

                if (inputName) inputName.value = '';
                if (inputEmail) inputEmail.value = '';
                if (inputCurrentPassword) inputCurrentPassword.value = '';
                if (inputPassword) inputPassword.value = '';
                if (inputPasswordConfirm) inputPasswordConfirm.value = '';
                if (inputIsActive) inputIsActive.checked = true;

                configureRoleAndPasswordFields({
                    isEdit: false,
                    isSelf: false,
                    role: 'operator',
                });

                openModal(formModal);
                inputName?.focus();
            });
        }

        document.querySelectorAll('.btn-edit-user').forEach((btn) => {
            btn.addEventListener('click', () => {
                const row = btn.closest('tr.user-row');
                if (!row) return;
                let payload = {};
                try {
                    payload = JSON.parse(row.dataset.user || '{}');
                } catch {
                    return;
                }

                const updateUrl = payload.update_url || '';
                form.action = updateUrl;
                if (methodInput) methodInput.value = 'PUT';
                if (actionMirrorInput) actionMirrorInput.value = updateUrl;
                if (methodMirrorInput) methodMirrorInput.value = 'PUT';
                if (selfMirrorInput) selfMirrorInput.value = payload.is_self ? '1' : '0';

                setTitleText('ユーザー情報の編集');
                if (submitBtn) submitBtn.textContent = '更新を保存する';

                if (inputName) inputName.value = payload.name || '';
                if (inputEmail) inputEmail.value = payload.email || '';
                if (inputCurrentPassword) inputCurrentPassword.value = '';
                if (inputPassword) inputPassword.value = '';
                if (inputPasswordConfirm) inputPasswordConfirm.value = '';
                if (inputIsActive) inputIsActive.checked = Boolean(payload.is_active);

                configureRoleAndPasswordFields({
                    isEdit: true,
                    isSelf: Boolean(payload.is_self),
                    role: payload.role || 'operator',
                    roleFullLabel: payload.role_full_label,
                });

                openModal(formModal);
                inputName?.focus();
            });
        });

        if (formModal.dataset.reopenOnError === '1') {
            const oldMethod = (formModal.dataset.oldMethod || 'POST').toUpperCase();
            const oldAction = formModal.dataset.oldAction || form.action;
            const oldIsSelf = formModal.dataset.oldIsSelf === '1';
            const oldRole = formModal.dataset.oldRole || 'operator';
            const isEdit = oldMethod === 'PUT';

            form.action = oldAction;
            if (methodInput) methodInput.value = oldMethod;
            if (actionMirrorInput) actionMirrorInput.value = oldAction;
            if (methodMirrorInput) methodMirrorInput.value = oldMethod;
            if (selfMirrorInput) selfMirrorInput.value = oldIsSelf ? '1' : '0';

            setTitleText(isEdit ? 'ユーザー情報の編集' : '新規ユーザー登録');
            if (submitBtn) submitBtn.textContent = isEdit ? '更新を保存する' : 'ユーザーを登録する';

            configureRoleAndPasswordFields({
                isEdit,
                isSelf: oldIsSelf,
                role: oldRole,
            });

            openModal(formModal);
        }
    }

    return {
        openDetailById,
    };
}
