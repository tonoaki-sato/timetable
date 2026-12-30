import { initSiteBaseMapDetailModal } from './site-base-maps/detail-modal.js';
import { initSiteBaseMapFormModal } from './site-base-maps/form-modal.js';

/**
 * 白地図マスター管理 エントリポイント (CSP準拠・ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    initSiteBaseMapDetailModal();
    initSiteBaseMapFormModal();
});
