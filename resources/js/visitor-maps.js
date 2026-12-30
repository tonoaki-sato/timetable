import { closeModal, openModal } from './utils/modal.js';
import { confirmDialog } from './utils/ui.js';

/**
 * 来場者マップ一覧画面スクリプト（厳格CSP準拠・ES Module）
 */
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('modal-visitor-map-form');
    const form = document.getElementById('form-visitor-map');
    if (!modal || !form) {
        return;
    }

    const titleHeading = document.getElementById('modal-visitor-map-title');
    const methodInput = document.getElementById('form-visitor-map-method');
    const submitBtn = document.getElementById('btn-submit-visitor-map');

    const fieldEdition = document.getElementById('field-festival-edition-id');
    const populateGroup = document.getElementById('field-populate-masters-group');
    const fieldPopulate = document.getElementById('field-populate-from-masters');
    const fieldTitle = document.getElementById('field-title');
    const fieldSubtitle = document.getElementById('field-subtitle');
    const fieldStatus = document.getElementById('field-status');
    const fieldPaperSize = document.getElementById('field-paper-size');
    const fieldLayout = document.getElementById('field-layout-template');
    const fieldThemeStyle = document.getElementById('field-theme-style');
    const fieldCredit = document.getElementById('field-credit-text');
    const fieldFooterNote = document.getElementById('field-footer-note');

    const close = () => {
        closeModal(modal);
    };

    const openCreate = (storeUrl) => {
        form.action = storeUrl;
        if (methodInput) {
            methodInput.value = 'POST';
        }
        if (titleHeading) {
            titleHeading.textContent = '新規来場者マップ作成';
        }
        if (submitBtn) {
            submitBtn.textContent = '保存して作成';
        }
        if (fieldEdition) {
            fieldEdition.disabled = false;
        }
        if (populateGroup) {
            populateGroup.classList.remove('hidden');
        }
        if (fieldPopulate) {
            fieldPopulate.checked = true;
        }
        if (fieldTitle) {
            fieldTitle.value = '';
        }
        if (fieldStatus) {
            fieldStatus.value = 'draft';
        }
        if (fieldPaperSize) {
            fieldPaperSize.value = 'A3';
        }
        if (fieldLayout) {
            fieldLayout.value = 'two_side_split';
        }
        if (fieldThemeStyle) {
            fieldThemeStyle.value = 'shukuba_edo';
        }
        openModal(modal);
    };

    const openEdit = (payload) => {
        if (!payload || typeof payload !== 'object') {
            return;
        }
        form.action = payload.update_url;
        if (methodInput) {
            methodInput.value = 'PUT';
        }
        if (titleHeading) {
            titleHeading.textContent = `マップ基本設定の編集: ${payload.title || ''}`;
        }
        if (submitBtn) {
            submitBtn.textContent = '設定を更新';
        }
        if (fieldEdition) {
            fieldEdition.value = String(payload.festival_edition_id || '');
            fieldEdition.disabled = true;
        }
        if (populateGroup) {
            populateGroup.classList.add('hidden');
        }
        if (fieldTitle) {
            fieldTitle.value = payload.title || '';
        }
        if (fieldSubtitle) {
            fieldSubtitle.value = payload.subtitle || '';
        }
        if (fieldStatus) {
            fieldStatus.value = payload.status || 'draft';
        }
        if (fieldPaperSize) {
            fieldPaperSize.value = payload.paper_size || 'A3';
        }
        if (fieldLayout) {
            fieldLayout.value = payload.layout_template || 'two_side_split';
        }
        if (fieldThemeStyle) {
            fieldThemeStyle.value = payload.theme_style || 'shukuba_edo';
        }
        if (fieldCredit) {
            fieldCredit.value = payload.credit_text || '';
        }
        if (fieldFooterNote) {
            fieldFooterNote.value = payload.footer_note || '';
        }
        openModal(modal);
    };

    document.getElementById('btn-open-create-visitor-map')?.addEventListener('click', (e) => {
        const url = e.currentTarget.dataset.storeUrl;
        if (url) {
            openCreate(url);
        }
    });

    document.querySelectorAll('.btn-edit-visitor-map').forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                const payload = JSON.parse(btn.dataset.map || '{}');
                openEdit(payload);
            } catch {
                // malformed payload ignored
            }
        });
    });

    document.querySelectorAll('.js-close-visitor-map-modal').forEach((btn) => {
        btn.addEventListener('click', close);
    });

    document.querySelectorAll('.js-confirm-delete-map').forEach((delForm) => {
        delForm.addEventListener('submit', async (e) => {
            if (delForm.dataset.confirmBypassed === '1') {
                delete delForm.dataset.confirmBypassed;
                return;
            }
            e.preventDefault();
            const ok = await confirmDialog('この来場者マップを削除しますか？（元に戻せません）', {
                variant: 'danger',
                confirmText: '削除する',
            });
            if (ok) {
                delForm.dataset.confirmBypassed = '1';
                delForm.submit();
            }
        });
    });
});
