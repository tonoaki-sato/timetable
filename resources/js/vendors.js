import { closeModal } from './utils/modal.js';
import { initVendorDetailModal } from './vendors/detail-modal.js';
import { initVendorFilters } from './vendors/filters.js';
import { initVendorFormModal } from './vendors/form-modal.js';

/**
 * 出展・出店者マスター管理 エントリポイント (CSP準拠・ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    const detailModal = document.getElementById('modal-vendor-detail');
    const formModal = document.getElementById('modal-vendor-form');

    document.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', () => {
            closeModal(detailModal);
            closeModal(formModal);
        });
    });

    initVendorFilters();
    initVendorDetailModal(detailModal);
    initVendorFormModal(formModal);
});
