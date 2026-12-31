import { initRealtimeCalculations } from './equipment-rentals/calculations.js';
import {
    initAddEquipmentModalAutofill,
    initDeleteLineButtons,
    initEditEquipmentModal,
    initEquipmentLineDetailModal,
    initExpenseFormModal,
    initSimpleModalTriggers,
} from './equipment-rentals/modals.js';
import { initEquipmentFilter, initLineReordering } from './equipment-rentals/table-controls.js';

/**
 * レンタル資機材 数量・レンタル料管理スクリプト (CSP準拠・外部JavaScriptモジュール)
 */
document.addEventListener('DOMContentLoaded', () => {
    initSimpleModalTriggers();
    initEquipmentLineDetailModal();
    initAddEquipmentModalAutofill();
    initEditEquipmentModal();
    initExpenseFormModal();
    initDeleteLineButtons();
    initRealtimeCalculations();
    initEquipmentFilter();
    initLineReordering();
});
