import { initOrganizationDetailModal } from './organizations/detail-modal.js';
import { initOrganizationDeleteAction, initOrganizationFormModal } from './organizations/form-modal.js';
import { initOrganizationTableReorder, initOrganizationTabs } from './organizations/reorder.js';

/**
 * 組織管理 (Organization Management) エントリポイント (CSP準拠・ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    const appEl = document.getElementById('organizations-app');
    const endpoints = {
        storeUrl: appEl?.dataset.storeUrl || '',
        baseUrl: (appEl?.dataset.baseUrl || '').replace(/\/$/, ''),
        reorderUrl: appEl?.dataset.reorderUrl || '',
    };

    initOrganizationTabs();
    initOrganizationTableReorder(endpoints.reorderUrl);
    initOrganizationDetailModal(endpoints.baseUrl);
    initOrganizationFormModal(endpoints);
    initOrganizationDeleteAction(endpoints.baseUrl);
});
