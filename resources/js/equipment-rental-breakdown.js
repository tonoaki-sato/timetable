import { initGroupModals } from './equipment-rental-breakdown/group-modals.js';
import { initMatrixFilters } from './equipment-rental-breakdown/matrix-filters.js';

document.addEventListener('DOMContentLoaded', () => {
    initMatrixFilters();
    initGroupModals();
});
