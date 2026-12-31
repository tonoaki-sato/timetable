import { closeModal, openModal } from './utils/modal.js';
import { initLiveBalanceCalculation } from './equipment-requirements/balance.js';
import { initRequirementDetailModal } from './equipment-requirements/detail-modal.js';
import { initRequirementEditModal } from './equipment-requirements/edit-modal.js';

/**
 * 年次 資機材必要数・在庫管理スクリプト (CSP準拠・ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    const { hasOtherRowDirtyChanges } = initLiveBalanceCalculation();
    initRequirementDetailModal();
    initRequirementEditModal({ hasOtherRowDirtyChanges });
    initCloneEditionModal();
});

function initCloneEditionModal() {
    const modal = document.getElementById('modal-edition-equipments-clone');
    const openBtn = document.getElementById('btn-open-edition-equipment-clone');
    if (!modal || !openBtn) {
        return;
    }

    openBtn.addEventListener('click', () => openModal(modal));
    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', () => closeModal(modal));
    });
}
