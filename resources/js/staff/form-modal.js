import { escapeHtml } from '../utils/html.js';
import { openModal, parseRowPayload } from './modal-utils.js';

/**
 * スタッフ新規登録・編集共通モーダル
 */
export function initStaffFormModal(storeUrl, csrfToken) {
    const modal = document.getElementById('modal-staff-form');
    const form = document.getElementById('staff-mutation-form');
    if (!modal || !form) {
        return;
    }

    const methodInput = document.getElementById('staff-form-method');
    const titleEl = document.getElementById('staff-form-modal-title');
    const iconEl = document.getElementById('staff-form-modal-icon');
    const submitBtn = document.getElementById('staff-form-submit-btn');
    const errorBox = document.getElementById('staff-form-errors');

    const nameInput = document.getElementById('staff-form-name');
    const kanaInput = document.getElementById('staff-form-kana');
    const affiliationInput = document.getElementById('staff-form-affiliation');
    const attributeSelect = document.getElementById('staff-form-attribute');
    const isActiveInput = document.getElementById('staff-form-is-active');

    const clearErrors = () => {
        if (errorBox) {
            errorBox.innerHTML = '';
            errorBox.classList.add('hidden');
        }
    };

    const showErrors = (messages) => {
        if (!errorBox) {
            return;
        }
        errorBox.innerHTML = `<ul class="list-disc list-inside space-y-0.5">${messages.map((m) => `<li>${escapeHtml(m)}</li>`).join('')}</ul>`;
        errorBox.classList.remove('hidden');
    };

    const openCreateModal = () => {
        clearErrors();
        form.reset();
        form.action = storeUrl;
        if (methodInput) methodInput.value = 'POST';
        if (iconEl) iconEl.textContent = '➕';
        if (titleEl) titleEl.textContent = '新規スタッフ登録';
        if (submitBtn) submitBtn.textContent = 'スタッフを登録する';
        if (attributeSelect) attributeSelect.value = 'general';
        if (isActiveInput) isActiveInput.checked = true;

        openModal(modal);
        nameInput?.focus();
    };

    const openEditModal = (staff) => {
        clearErrors();
        form.action = staff.update_url || '';
        if (methodInput) methodInput.value = 'PUT';
        if (iconEl) iconEl.textContent = '✏️';
        if (titleEl) titleEl.textContent = `スタッフ編集: ${staff.name || ''}`;
        if (submitBtn) submitBtn.textContent = '変更内容を保存する';

        if (nameInput) nameInput.value = staff.name || '';
        if (kanaInput) kanaInput.value = staff.kana ?? '';
        if (affiliationInput) affiliationInput.value = staff.affiliation ?? '';
        if (attributeSelect) attributeSelect.value = staff.staff_attribute || 'general';
        if (isActiveInput) isActiveInput.checked = Boolean(staff.is_active);

        openModal(modal);
        nameInput?.focus();
    };

    document.getElementById('btn-open-create-staff')?.addEventListener('click', openCreateModal);

    document.addEventListener('click', (e) => {
        const editBtn = e.target.closest('.btn-edit-staff');
        if (!editBtn) {
            return;
        }
        const staff = parseRowPayload(editBtn);
        if (staff) {
            openEditModal(staff);
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearErrors();

        if (submitBtn) {
            submitBtn.disabled = true;
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: new FormData(form),
            });

            const data = await response.json().catch(() => ({}));
            if (response.ok && data.success) {
                window.location.reload();
                return;
            }

            const messages = [];
            if (data.errors && typeof data.errors === 'object') {
                Object.values(data.errors).forEach((errs) => {
                    if (Array.isArray(errs)) {
                        messages.push(...errs);
                    }
                });
            }
            if (messages.length === 0 && data.message) {
                messages.push(data.message);
            }
            if (messages.length === 0) {
                messages.push('保存に失敗しました。入力内容をご確認ください。');
            }
            showErrors(messages);
        } catch (err) {
            console.error('Staff form submit error:', err);
            showErrors(['通信エラーが発生しました。再度お試しください。']);
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
            }
        }
    });
}
