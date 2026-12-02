import { initLogisticsFilters } from './logistics/filters.js';
import { initLogisticsOperationModal } from './logistics/operation-modal.js';
import { initLogisticsDetailModal } from './logistics/detail-modal.js';
import { initLogisticsStatusAndCheck } from './logistics/status-and-check.js';

/**
 * 搬入出計画ボード（/logistics）エントリポイント (CSP完全準拠・Vanilla JS)
 */
document.addEventListener('DOMContentLoaded', () => {
    initLogisticsFilters();
    initLogisticsOperationModal();
    initLogisticsDetailModal();
    initLogisticsStatusAndCheck();
});
