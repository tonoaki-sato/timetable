import { initMasterCopyModal } from './booth-facility-masters/copy-modal.js';
import { initMasterDetailModal } from './booth-facility-masters/detail-modal.js';
import { initMasterFilters } from './booth-facility-masters/filters.js';
import { initMasterFormModal } from './booth-facility-masters/form-modal.js';

/**
 * ブース・設備マスター台帳管理 エントリポイント (CSP完全準拠・ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    initMasterFilters();
    initMasterDetailModal();
    initMasterFormModal();
    initMasterCopyModal();
});
