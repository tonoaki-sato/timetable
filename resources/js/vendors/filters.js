import { bindDebouncedSearchInput } from '../utils/filters.js';

/**
 * 出展・出店者マスター 絞り込みトグル・検索フィルター
 */
export function initVendorFilters() {
    const form = document.getElementById('vendor-filter-form');
    if (!form) {
        return;
    }

    const memberTypeInput = document.getElementById('vendor-filter-member-type');
    const searchInput = document.getElementById('vendor-filter-search');
    const memberTypeButtons = Array.from(document.querySelectorAll('.vendor-member-type-filter-btn'));

    memberTypeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextValue = btn.dataset.filterMemberType || '';
            if (memberTypeInput) {
                memberTypeInput.value = nextValue;
            }
            form.submit();
        });
    });

    bindDebouncedSearchInput(searchInput, () => form.submit());
}
