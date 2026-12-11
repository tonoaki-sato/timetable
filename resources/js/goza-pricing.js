/**
 * ござ市 料金・貸出単価設定（随時改定）スクリプト (CSP準拠・外部ESモジュール)
 */
document.addEventListener('DOMContentLoaded', () => {
    const feeModal = document.getElementById('modal-fee-master-form');
    const feeForm = document.getElementById('form-fee-master-mutation');

    const rentalModal = document.getElementById('modal-rental-item-form');
    const rentalForm = document.getElementById('form-rental-item-mutation');

    const settingModal = document.getElementById('modal-pricing-setting-form');
    const settingForm = document.getElementById('form-pricing-setting-mutation');

    const closeAllModals = () => {
        [feeModal, rentalModal, settingModal].forEach((m) => m?.classList.add('hidden'));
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

    // 1. 出店料改定モーダル
    document.querySelectorAll('.btn-edit-fee-master').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!feeForm || !feeModal) return;
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.fee || '{}');
            } catch {
                return;
            }

            feeForm.action = payload.update_url || '';
            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val ?? '';
            };

            setVal('fee_display_label', payload.display_label || '');
            setVal('fee_member_first', payload.member_first_unit_fee ?? 0);
            setVal('fee_member_extra', payload.member_extra_unit_fee ?? 0);
            setVal('fee_general', payload.general_unit_fee ?? 0);
            setVal('fee_revised_at', payload.revised_at || '');
            setVal('fee_revision_note', payload.revision_note || '');

            openModal(feeModal);
        });
    });

    // 2. 貸出品新規登録
    const btnCreateRental = document.getElementById('btn-open-create-rental-item');
    if (btnCreateRental && rentalForm && rentalModal) {
        btnCreateRental.addEventListener('click', () => {
            rentalForm.action = btnCreateRental.dataset.storeUrl || '';
            const methodInput = document.getElementById('rental-form-method');
            if (methodInput) methodInput.value = 'POST';
            const titleEl = document.getElementById('rental-modal-title');
            if (titleEl) titleEl.textContent = '🏕️ ござ市貸出品の新規登録';

            const resetVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val;
            };
            resetVal('rental_equipment_id', '');
            resetVal('rental_item_role', 'other');
            resetVal('rental_bundled_rental_item_id', '');
            const bundledSel = document.getElementById('rental_bundled_rental_item_id');
            if (bundledSel) {
                Array.from(bundledSel.options).forEach((opt) => {
                    opt.disabled = false;
                });
            }
            resetVal('rental_name', '');
            resetVal('rental_unit_price', '500');
            resetVal('rental_unit_label', '個');
            resetVal('rental_unit_pack_size', '1');
            resetVal('rental_display_order', '');
            resetVal('rental_description', '');
            resetVal('rental_revised_at', '');
            resetVal('rental_revision_note', '');
            const activeChk = document.getElementById('rental_is_active');
            if (activeChk) activeChk.checked = true;

            openModal(rentalModal);
        });
    }

    // 3. 貸出品編集
    document.querySelectorAll('.btn-edit-rental-item').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!rentalForm || !rentalModal) return;
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.rental || '{}');
            } catch {
                return;
            }

            rentalForm.action = payload.update_url || '';
            const methodInput = document.getElementById('rental-form-method');
            if (methodInput) methodInput.value = 'PUT';
            const titleEl = document.getElementById('rental-modal-title');
            if (titleEl) titleEl.textContent = `🏕️ ござ市貸出品の編集: ${payload.name || ''}`;

            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val ?? '';
            };

            setVal('rental_equipment_id', payload.equipment_id ?? '');
            setVal('rental_item_role', payload.item_role || 'other');
            const bundledSel = document.getElementById('rental_bundled_rental_item_id');
            if (bundledSel) {
                Array.from(bundledSel.options).forEach((opt) => {
                    opt.disabled = opt.value !== '' && String(opt.value) === String(payload.id ?? '');
                });
            }
            setVal('rental_bundled_rental_item_id', payload.bundled_rental_item_id ?? '');
            setVal('rental_name', payload.name || '');
            setVal('rental_unit_price', payload.unit_price ?? 0);
            setVal('rental_unit_label', payload.unit_label || '個');
            setVal('rental_unit_pack_size', payload.unit_pack_size ?? 1);
            setVal('rental_display_order', payload.display_order ?? '');
            setVal('rental_description', payload.description || '');
            setVal('rental_revised_at', payload.revised_at || '');
            setVal('rental_revision_note', payload.revision_note || '');
            const activeChk = document.getElementById('rental_is_active');
            if (activeChk) activeChk.checked = Boolean(payload.is_active);

            openModal(rentalModal);
        });
    });

    // 4. その他単価設定改定
    document.querySelectorAll('.btn-edit-pricing-setting').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!settingForm || !settingModal) return;
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.setting || '{}');
            } catch {
                return;
            }

            settingForm.action = payload.update_url || '';
            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val ?? '';
            };

            setVal('setting_label', payload.label || '');
            setVal('setting_amount', payload.amount ?? 0);
            setVal('setting_revised_at', payload.revised_at || '');
            setVal('setting_revision_note', payload.revision_note || '');

            openModal(settingModal);
        });
    });
});
