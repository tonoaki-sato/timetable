import { bindDebouncedSearchInput } from '../utils/filters.js';

/**
 * ブース・設備マスター台帳 区分トグル・検索フィルター
 */
export function initMasterFilters() {
    const categoryBar = document.getElementById('category-filter-bar');
    const hiddenCategories = document.getElementById('hiddenFilterCategories');
    const participationBtns = document.getElementById('participation-day-filter-buttons');
    const hiddenParticipation = document.getElementById('hiddenParticipationDays');
    const filterForm = document.getElementById('filterForm');

    if (!filterForm) return;

    const categoryBtns = categoryBar
        ? Array.from(categoryBar.querySelectorAll('.category-toggle-btn'))
        : [];
    const allCategoryKeys = categoryBtns
        .map((btn) => btn.dataset.category)
        .filter((key) => typeof key === 'string' && key !== '');

    const getCurrentSelectedSet = () =>
        new Set(
            categoryBtns
                .filter((btn) => btn.getAttribute('aria-pressed') === 'true')
                .map((btn) => btn.dataset.category)
                .filter((key) => typeof key === 'string' && key !== ''),
        );

    const submitCategories = (selectedSet) => {
        if (!hiddenCategories) return;

        if (selectedSet.size === allCategoryKeys.length) {
            hiddenCategories.value = '';
        } else if (selectedSet.size === 0) {
            hiddenCategories.value = 'none';
        } else {
            hiddenCategories.value = allCategoryKeys
                .filter((key) => selectedSet.has(key))
                .join(',');
        }
        filterForm.submit();
    };

    if (categoryBar && hiddenCategories && categoryBtns.length > 0) {
        categoryBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.dataset.category;
                if (!key) return;
                const next = getCurrentSelectedSet();
                if (next.has(key)) {
                    next.delete(key);
                } else {
                    next.add(key);
                }
                submitCategories(next);
            });
        });

        categoryBar.querySelector('[data-action="select-all-categories"]')?.addEventListener('click', () => {
            submitCategories(new Set(allCategoryKeys));
        });

        categoryBar.querySelector('[data-action="deselect-all-categories"]')?.addEventListener('click', () => {
            submitCategories(new Set());
        });

        categoryBar.querySelectorAll('[data-action="select-group-categories"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const group = btn.dataset.group;
                if (!group) return;
                const next = getCurrentSelectedSet();
                categoryBtns
                    .filter((item) => item.dataset.categoryGroup === group && item.dataset.category)
                    .forEach((item) => next.add(item.dataset.category));
                submitCategories(next);
            });
        });

        categoryBar.querySelectorAll('[data-action="deselect-group-categories"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const group = btn.dataset.group;
                if (!group) return;
                const next = getCurrentSelectedSet();
                categoryBtns
                    .filter((item) => item.dataset.categoryGroup === group && item.dataset.category)
                    .forEach((item) => next.delete(item.dataset.category));
                submitCategories(next);
            });
        });
    }

    if (participationBtns && hiddenParticipation) {
        participationBtns.querySelectorAll('.participation-filter-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const val = btn.dataset.participationFilter || '';
                hiddenParticipation.value = val === 'all' ? '' : val;
                filterForm.submit();
            });
        });
    }

    filterForm.querySelectorAll('select[name="area_id"]').forEach((selectEl) => {
        selectEl.addEventListener('change', () => {
            filterForm.submit();
        });
    });

    const searchInput = document.getElementById('filterSearch');
    bindDebouncedSearchInput(searchInput, () => filterForm.submit());
}
