import { initBulkReview } from './goza-applications/bulk-review.js';
import { initGozaAppDetailModal } from './goza-applications/detail-modal.js';
import { initGozaAppFormModal } from './goza-applications/form-modal.js';
import { initGozaAppReviewModal } from './goza-applications/review-modal.js';
import { closeModal } from './utils/modal.js';

/**
 * ござ市 申込台帳・手動登録・補完編集・審査 エントリポイント (CSP準拠・ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    const detailModal = document.getElementById('modal-goza-app-detail');
    const formModal = document.getElementById('modal-goza-app-form');
    const reviewModal = document.getElementById('modal-goza-app-review');

    const closeAllModals = () => {
        [detailModal, formModal, reviewModal].forEach((m) => closeModal(m));
    };

    document.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', closeAllModals);
    });

    initBulkReview();
    initGozaAppDetailModal(detailModal);
    initGozaAppFormModal(formModal);
    initGozaAppReviewModal(reviewModal);
});
