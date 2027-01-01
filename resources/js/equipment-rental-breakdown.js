import { initGroupModals } from './equipment-rental-breakdown/group-modals.js';
import { initMatrixFilters } from './equipment-rental-breakdown/matrix-filters.js';
import { initPdfDownload } from './equipment-rental-breakdown/pdf-download.js';

document.addEventListener('DOMContentLoaded', () => {
    initMatrixFilters();
    initGroupModals();
    initPdfDownload();
});
