import { initCatalogControls } from './pdf-reports/catalog-controls.js';
import { initSnapshotModals } from './pdf-reports/snapshot-modals.js';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('pdf-reports-root');
    if (!root) {
        return;
    }

    initCatalogControls();
    initSnapshotModals();
});
