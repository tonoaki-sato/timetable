import { bindDebouncedSearchInput } from '../utils/filters.js';

/**
 * 機材・備品管理 区分トグル・検索フィルター
 */
export function initEquipmentFilters() {
    const form = document.getElementById('equipment-filter-form');
    if (!form) return;

    const typeInput = document.getElementById('equipment-filter-type');
    const searchInput = document.getElementById('equipment-filter-search');
    const typeButtons = Array.from(document.querySelectorAll('.equipment-type-filter-btn'));

    typeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextValue = btn.dataset.filterType || '';
            if (typeInput) {
                typeInput.value = nextValue;
            }
            form.submit();
        });
    });

    bindDebouncedSearchInput(searchInput, () => form.submit());
}
