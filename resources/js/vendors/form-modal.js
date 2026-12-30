import { parseJsonDataset } from '../utils/dom.js';
import { openModal } from '../utils/modal.js';
import { confirmDialog } from '../utils/ui.js';

/**
 * 出展・出店者マスター 新規登録・編集モーダル & 削除確認
 */
export function initVendorFormModal(formModal) {
    const formMutation = document.getElementById('form-vendor-mutation');
    const formMethod = document.getElementById('form-method');
    const formModalTitle = document.getElementById('form-modal-title');

    const inputName = document.getElementById('vendor_name');
    const inputNameKana = document.getElementById('vendor_name_kana');
    const inputMemberType = document.getElementById('vendor_member_type');
    const inputContactMethod = document.getElementById('vendor_contact_method');
    const inputContactPerson = document.getElementById('vendor_contact_person');
    const inputContact = document.getElementById('vendor_contact');
    const inputEmail = document.getElementById('vendor_email');
    const inputAddress = document.getElementById('vendor_address');
    const inputIsRoadside = document.getElementById('vendor_is_roadside');
    const inputRoadsideLandmark = document.getElementById('vendor_roadside_landmark');
    const inputIsWatchlisted = document.getElementById('vendor_is_watchlisted');
    const inputNotes = document.getElementById('vendor_notes');

    // 新規登録モーダル
    const btnCreate = document.getElementById('btn-open-create-vendor');
    if (btnCreate) {
        btnCreate.addEventListener('click', () => {
            if (!formMutation) return;
            formMutation.action = btnCreate.dataset.storeUrl || '';
            if (formMethod) formMethod.value = 'POST';
            if (formModalTitle) formModalTitle.textContent = '出展・出店者の新規登録';

            if (inputName) inputName.value = '';
            if (inputNameKana) inputNameKana.value = '';
            if (inputMemberType) inputMemberType.value = 'general';
            if (inputContactMethod) inputContactMethod.value = 'email';
            if (inputContactPerson) inputContactPerson.value = '';
            if (inputContact) inputContact.value = '';
            if (inputEmail) inputEmail.value = '';
            if (inputAddress) inputAddress.value = '';
            if (inputIsRoadside) inputIsRoadside.checked = false;
            if (inputRoadsideLandmark) inputRoadsideLandmark.value = '';
            if (inputIsWatchlisted) inputIsWatchlisted.checked = false;
            if (inputNotes) inputNotes.value = '';

            openModal(formModal);
            inputName?.focus();
        });
    }

    // 編集モーダル
    document.querySelectorAll('.btn-edit-vendor').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!formMutation) return;
            const payload = parseJsonDataset(btn, 'vendor', {}) || {};

            formMutation.action = btn.dataset.updateUrl || payload.update_url || '';
            if (formMethod) formMethod.value = 'PUT';
            if (formModalTitle) formModalTitle.textContent = `出展・出店者の編集: ${payload.name || btn.dataset.name || ''}`;

            if (inputName) inputName.value = payload.name || btn.dataset.name || '';
            if (inputNameKana) inputNameKana.value = payload.name_kana || '';
            if (inputMemberType) inputMemberType.value = payload.member_type || 'general';
            if (inputContactMethod) inputContactMethod.value = payload.contact_method || 'email';
            if (inputContactPerson) inputContactPerson.value = payload.contact_person || btn.dataset.contactPerson || '';
            if (inputContact) inputContact.value = payload.contact || btn.dataset.contact || '';
            if (inputEmail) inputEmail.value = payload.email || '';
            if (inputAddress) inputAddress.value = payload.address || '';
            if (inputIsRoadside) inputIsRoadside.checked = Boolean(payload.is_roadside);
            if (inputRoadsideLandmark) inputRoadsideLandmark.value = payload.roadside_landmark || '';
            if (inputIsWatchlisted) inputIsWatchlisted.checked = Boolean(payload.is_watchlisted);
            if (inputNotes) inputNotes.value = payload.notes || btn.dataset.notes || '';

            openModal(formModal);
            inputName?.focus();
        });
    });

    // 削除確認ダイアログ
    document.querySelectorAll('.btn-delete-vendor').forEach((btn) => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const vendorName = btn.dataset.vendorName || 'この出展者';
            const confirmed = await confirmDialog(
                `出展・出店者「${vendorName}」を削除してもよろしいですか？\n※ 割当済みのコマがある場合、割当が解除されます。`,
                { variant: 'danger', title: '削除の確認', confirmText: '削除する' },
            );
            if (confirmed) {
                btn.closest('form')?.submit();
            }
        });
    });
}
