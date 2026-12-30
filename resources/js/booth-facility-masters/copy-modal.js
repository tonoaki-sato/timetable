import { closeModal, openModal } from '../utils/modal.js';

/**
 * ブース・設備マスター 別日程コピーモーダル
 */
export function initMasterCopyModal() {
    const modal = document.getElementById('copyMastersModal');
    const openBtn = document.getElementById('btnOpenCopyMastersModal');
    if (!modal || !openBtn) return;

    const closeBtn = document.getElementById('copyModalCloseBtn');
    const cancelBtn = document.getElementById('copyModalCancelBtn');
    const close = () => closeModal(modal);

    openBtn.addEventListener('click', () => openModal(modal));
    closeBtn?.addEventListener('click', close);
    cancelBtn?.addEventListener('click', close);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) close();
    });
}
