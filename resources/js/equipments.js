import { initEquipmentDetailModal } from './equipments/detail-modal.js';
import { initEquipmentFilters } from './equipments/filters.js';
import { initEquipmentFormModal } from './equipments/form-modal.js';

/**
 * 機材・備品管理 エントリポイント (CSP準拠・ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    initEquipmentFilters();
    initEquipmentDetailModal();
    initEquipmentFormModal();
});
