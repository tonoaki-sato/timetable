import { initSectionDeleteModal } from './sections/delete-modal.js';
import { initSectionDetailModal } from './sections/detail-modal.js';
import { initSectionTypeFilters } from './sections/filters.js';
import { initSectionFormModal } from './sections/form-modal.js';
import { initSectionSortableRows } from './sections/reorder.js';

/**
 * 担当班マスター管理画面エントリポイント (CSP完全準拠・ES Module)
 */
document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('sections-master-app');
    if (!app) return;

    const storeUrl = app.dataset.storeUrl || '';
    const reorderUrl = app.dataset.reorderUrl || '';
    const editionSectionsUrlTemplate =
        app.dataset.editionSectionsUrlTemplate || '/assignments?festival_edition_id=__EDITION_ID__&tab=planning';

    initSectionTypeFilters();
    initSectionDetailModal(editionSectionsUrlTemplate);
    initSectionFormModal(storeUrl);
    initSectionDeleteModal();
    initSectionSortableRows(reorderUrl);
});
