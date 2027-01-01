import { initBreakdownColumnWidths } from './equipment-rental-breakdown/column-widths.js';
import { initGroupModals } from './equipment-rental-breakdown/group-modals.js';
import { initMatrixFilters } from './equipment-rental-breakdown/matrix-filters.js';
import { initPdfDownload } from './equipment-rental-breakdown/pdf-download.js';

document.addEventListener('DOMContentLoaded', () => {
    initBreakdownColumnWidths();
    initMatrixFilters();
    initGroupModals();
    initPdfDownload();
});
