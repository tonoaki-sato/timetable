import { requestFormDataResult } from '../utils/api.js';
import { createEl, parseJsonDataset } from '../utils/dom.js';
import { openModal } from '../utils/modal.js';

/**
 * 担当班マスター 新規登録・編集フォームモーダル
 */
export function initSectionFormModal(storeUrl) {
    const modal = document.getElementById('modal-section-form');
    const form = document.getElementById('section-master-form');
    if (!modal || !form) return;

    const modalTitleEl = document.getElementById('modal-section-form-title');
    const methodInput = document.getElementById('section-form-method');
    const nameInput = document.getElementById('section-form-name');
    const iconInput = document.getElementById('section-form-icon');
    const descInput = document.getElementById('section-form-description');
    const isHqInput = document.getElementById('section-form-is-headquarters');
    const isActiveInput = document.getElementById('section-form-is-active');
    const parentSelectWrap = document.getElementById('section-form-parent-select-wrap');
    const parentSelect = document.getElementById('section-form-parent-id');
    const parentLockedWrap = document.getElementById('section-form-parent-locked-wrap');
    const usageWarning = document.getElementById('section-form-usage-warning');
    const usageCountEl = document.getElementById('section-form-usage-count');
    const typeLockNotice = document.getElementById('section-form-type-lock-notice');
    const errorBox = document.getElementById('section-form-errors');
    const submitBtn = document.getElementById('section-form-submit-btn');

    const previewBadge = document.getElementById('section-preview-badge');
    const previewIcon = document.getElementById('section-preview-icon');
    const previewName = document.getElementById('section-preview-name');
    const colorCards = Array.from(form.querySelectorAll('.section-color-card'));
    const sectionTypeCards = Array.from(form.querySelectorAll('.section-type-card'));
    const sectionTypeRadios = Array.from(form.querySelectorAll('.section-type-radio'));

    const updateSectionTypeCards = () => {
        sectionTypeCards.forEach((card) => {
            const radio = card.querySelector('.section-type-radio');
            const isChecked = radio ? radio.checked : false;
            const isDisabled = radio ? radio.disabled : false;
            card.classList.toggle('border-indigo-600', isChecked);
            card.classList.toggle('bg-indigo-50/50', isChecked);
            card.classList.toggle('ring-2', isChecked);
            card.classList.toggle('ring-indigo-500/20', isChecked);
            card.classList.toggle('border-slate-200', !isChecked);
            card.classList.toggle('bg-white', !isChecked);
            card.classList.toggle('opacity-50', isDisabled);
            card.classList.toggle('cursor-not-allowed', isDisabled);
        });
    };

    const selectSectionType = (sectionTypeValue, lockTimeSlot = false) => {
        const targetVal = sectionTypeValue || 'full_day';
        sectionTypeRadios.forEach((radio) => {
            radio.disabled = lockTimeSlot && radio.value === 'time_slot';
            radio.checked = radio.value === targetVal;
        });
        if (typeLockNotice) {
            typeLockNotice.classList.toggle('hidden', !lockTimeSlot);
        }
        updateSectionTypeCards();
    };

    const updatePreview = () => {
        if (previewName && nameInput) {
            previewName.textContent = nameInput.value.trim() || '新しい担当班';
        }
        if (previewIcon && iconInput) {
            previewIcon.textContent = iconInput.value.trim() || '📋';
        }

        let selectedBadgeClass = 'bg-slate-100 text-slate-800 border-slate-300';
        colorCards.forEach((card) => {
            const radio = card.querySelector('.section-color-radio');
            const isChecked = radio ? radio.checked : false;
            card.classList.toggle('border-indigo-600', isChecked);
            card.classList.toggle('bg-indigo-50/50', isChecked);
            card.classList.toggle('ring-2', isChecked);
            card.classList.toggle('ring-indigo-500/20', isChecked);
            card.classList.toggle('border-slate-200', !isChecked);
            card.classList.toggle('bg-white', !isChecked);
            if (isChecked && card.dataset.badgeClass) {
                selectedBadgeClass = card.dataset.badgeClass;
            }
        });

        if (previewBadge) {
            previewBadge.className = `inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold border transition-all duration-150 ${selectedBadgeClass}`;
        }
    };

    const selectColor = (colorKey) => {
        const target =
            form.querySelector(`.section-color-radio[value="${colorKey}"]`) ||
            form.querySelector('.section-color-radio[value="slate"]');
        if (target) {
            target.checked = true;
        }
        updatePreview();
    };

    const clearErrors = () => {
        if (!errorBox) return;
        errorBox.replaceChildren();
        errorBox.classList.add('hidden');
    };

    const setModalTitle = (icon, text) => {
        if (!modalTitleEl) return;
        modalTitleEl.replaceChildren(
            createEl('span', { textContent: icon }),
            createEl('span', { textContent: text }),
        );
    };

    const openCreateModal = () => {
        clearErrors();
        form.action = storeUrl;
        if (methodInput) methodInput.value = 'POST';
        setModalTitle('🏷️', '新規担当班マスター登録');
        if (nameInput) nameInput.value = '';
        if (iconInput) iconInput.value = '📋';
        if (descInput) descInput.value = '';
        if (isHqInput) isHqInput.checked = false;
        if (isActiveInput) isActiveInput.checked = true;
        if (usageWarning) usageWarning.classList.add('hidden');
        if (parentSelectWrap && parentSelect && parentLockedWrap) {
            parentSelectWrap.classList.remove('hidden');
            parentLockedWrap.classList.add('hidden');
            parentSelect.disabled = false;
            Array.from(parentSelect.options).forEach((opt) => {
                opt.disabled = false;
                opt.hidden = false;
            });
            parentSelect.value = '';
        }
        selectSectionType('full_day', false);
        selectColor('slate');
        openModal(modal);
        nameInput?.focus();
    };

    const openEditModal = (section) => {
        clearErrors();
        form.action = section.update_url || '';
        if (methodInput) methodInput.value = 'PUT';
        setModalTitle('✏️', `担当班マスター編集: ${section.name || ''}`);
        if (nameInput) nameInput.value = section.name || '';
        if (iconInput) iconInput.value = section.icon ?? '';
        if (descInput) descInput.value = section.description ?? '';
        if (isHqInput) isHqInput.checked = Boolean(section.is_headquarters);
        if (isActiveInput) isActiveInput.checked = Boolean(section.is_active);

        const hasChildren = Number(section.children_count ?? 0) > 0;
        if (usageWarning && usageCountEl) {
            const count = Number(section.edition_sections_count ?? 0);
            usageCountEl.textContent = String(count);
            usageWarning.classList.toggle('hidden', count <= 0);
        }

        if (parentSelectWrap && parentSelect && parentLockedWrap) {
            parentSelectWrap.classList.toggle('hidden', hasChildren);
            parentLockedWrap.classList.toggle('hidden', !hasChildren);
            parentSelect.disabled = hasChildren;
            if (hasChildren) {
                parentSelect.value = '';
            } else {
                Array.from(parentSelect.options).forEach((opt) => {
                    const isSelf = opt.value !== '' && String(opt.value) === String(section.id);
                    opt.disabled = isSelf;
                    opt.hidden = isSelf;
                });
                parentSelect.value = section.parent_section_id ? String(section.parent_section_id) : '';
            }
        }

        selectSectionType(section.section_type || 'full_day', hasChildren);
        selectColor(section.color || 'slate');
        openModal(modal);
        nameInput?.focus();
    };

    document.getElementById('btn-open-create-section')?.addEventListener('click', openCreateModal);

    document.addEventListener('click', (e) => {
        const editBtn = e.target.closest('.btn-edit-section');
        if (editBtn) {
            const section = parseJsonDataset(editBtn, 'section');
            if (section) openEditModal(section);
            return;
        }

        const emojiBtn = e.target.closest('.btn-emoji-preset');
        if (emojiBtn && form.contains(emojiBtn)) {
            if (iconInput) {
                iconInput.value = emojiBtn.dataset.emoji || '📋';
                updatePreview();
            }
        }
    });

    nameInput?.addEventListener('input', updatePreview);
    iconInput?.addEventListener('input', updatePreview);
    form.addEventListener('change', (e) => {
        if (e.target.classList.contains('section-color-radio')) {
            updatePreview();
        }
        if (e.target.classList.contains('section-type-radio')) {
            updateSectionTypeCards();
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearErrors();

        if (submitBtn) submitBtn.disabled = true;

        try {
            const result = await requestFormDataResult(form.action, new FormData(form));
            const data = result.data;
            if (result.ok && data.success) {
                window.location.reload();
                return;
            }

            const messages = [];
            if (data.errors && typeof data.errors === 'object') {
                Object.values(data.errors).forEach((errs) => {
                    if (Array.isArray(errs)) messages.push(...errs);
                });
            }
            if (messages.length === 0 && result.message) {
                messages.push(result.message);
            }
            if (messages.length === 0) {
                messages.push('保存に失敗しました。入力内容をご確認ください。');
            }

            if (errorBox) {
                errorBox.replaceChildren(
                    createEl(
                        'ul',
                        { className: 'list-disc list-inside space-y-0.5' },
                        messages.map((m) => createEl('li', { textContent: String(m) })),
                    ),
                );
                errorBox.classList.remove('hidden');
            }
        } catch (err) {
            console.error('Section form submit error:', err);
            if (errorBox) {
                errorBox.textContent = '通信エラーが発生しました。再度お試しください。';
                errorBox.classList.remove('hidden');
            }
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
}
