const ACTIVE_CHIP_CLASSES = ['bg-indigo-600', 'text-white', 'border-indigo-600'];
const INACTIVE_CHIP_CLASSES = ['bg-white', 'text-slate-700', 'border-slate-300', 'hover:bg-slate-100'];

const ACTIVE_TAB_CLASSES = ['bg-white', 'text-indigo-700', 'shadow-2xs'];
const INACTIVE_TAB_CLASSES = ['text-slate-600', 'hover:text-slate-900'];

export function initCatalogControls() {
    initTabs();
    initCategoryAndSearchFilter();
    initBulkSelectionControls();
}

function initTabs() {
    const tabButtons = document.querySelectorAll('[data-tab-target]');
    const tabInput = document.getElementById('filter-active-tab-input');

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.tabTarget;
            if (!target) {
                return;
            }

            tabButtons.forEach((other) => {
                const isActive = other.dataset.tabTarget === target;
                other.setAttribute('aria-selected', isActive ? 'true' : 'false');
                other.classList.remove(...(isActive ? INACTIVE_TAB_CLASSES : ACTIVE_TAB_CLASSES));
                other.classList.add(...(isActive ? ACTIVE_TAB_CLASSES : INACTIVE_TAB_CLASSES));
            });

            document.getElementById('tab-panel-catalog')?.classList.toggle('hidden', target !== 'catalog');
            document.getElementById('tab-panel-snapshots')?.classList.toggle('hidden', target !== 'snapshots');

            if (tabInput) {
                tabInput.value = target;
            }

            const url = new URL(window.location.href);
            url.searchParams.set('tab', target);
            window.history.replaceState({}, '', url.toString());
        });
    });
}

function initCategoryAndSearchFilter() {
    const chips = document.querySelectorAll('.catalog-category-chip');
    const searchInput = document.getElementById('catalog-search-input');
    const visibleCountEl = document.getElementById('catalog-visible-count');
    const emptyRow = document.getElementById('catalog-empty-row');
    const itemRows = Array.from(document.querySelectorAll('.catalog-item-row'));
    const groupRows = Array.from(document.querySelectorAll('.catalog-group-row'));

    let selectedCategory = 'all';

    const applyFilter = () => {
        const keyword = (searchInput?.value ?? '').trim().toLowerCase();
        const visiblePerCategory = new Map();
        let selectableVisible = 0;

        itemRows.forEach((row) => {
            const cat = row.dataset.category ?? '';
            const haystack = row.dataset.search ?? '';
            const matchesCat = selectedCategory === 'all' || cat === selectedCategory;
            const matchesKeyword = keyword === '' || haystack.includes(keyword);
            const show = matchesCat && matchesKeyword;

            row.classList.toggle('hidden', !show);
            if (show) {
                visiblePerCategory.set(cat, (visiblePerCategory.get(cat) ?? 0) + 1);
                if (row.dataset.selectable === '1') {
                    selectableVisible++;
                }
            }
        });

        groupRows.forEach((row) => {
            const cat = row.dataset.category ?? '';
            row.classList.toggle('hidden', (visiblePerCategory.get(cat) ?? 0) === 0);
        });

        const totalVisibleRows = Array.from(visiblePerCategory.values()).reduce((sum, n) => sum + n, 0);
        emptyRow?.classList.toggle('hidden', totalVisibleRows > 0);
        if (visibleCountEl) {
            visibleCountEl.textContent = String(selectableVisible);
        }
    };

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            selectedCategory = chip.dataset.catalogCategory ?? 'all';
            chips.forEach((other) => {
                const isActive = other === chip;
                other.classList.remove(...(isActive ? INACTIVE_CHIP_CLASSES : ACTIVE_CHIP_CLASSES));
                other.classList.add(...(isActive ? ACTIVE_CHIP_CLASSES : INACTIVE_CHIP_CLASSES));
            });
            applyFilter();
        });
    });

    searchInput?.addEventListener('input', applyFilter);
}

function initBulkSelectionControls() {
    const bulkBtn = document.getElementById('btn-open-bulk-snapshot');
    const countBadge = document.getElementById('bulk-selected-count');
    const selectAllBtn = document.getElementById('btn-select-all-reports');
    const clearAllBtn = document.getElementById('btn-clear-all-reports');

    const getCheckboxes = () => Array.from(document.querySelectorAll('.bulk-report-checkbox'));

    const syncBulkState = () => {
        const checkedCount = getCheckboxes().filter((cb) => cb.checked).length;
        if (countBadge) {
            countBadge.textContent = String(checkedCount);
        }
        if (bulkBtn) {
            bulkBtn.disabled = checkedCount === 0;
            bulkBtn.classList.toggle('opacity-50', checkedCount === 0);
            bulkBtn.classList.toggle('cursor-not-allowed', checkedCount === 0);
        }
    };

    document.addEventListener('change', (e) => {
        if (e.target.classList?.contains('bulk-report-checkbox')) {
            syncBulkState();
        }
    });

    selectAllBtn?.addEventListener('click', () => {
        getCheckboxes().forEach((cb) => {
            const row = cb.closest('tr');
            if (row && !row.classList.contains('hidden')) {
                cb.checked = true;
            }
        });
        syncBulkState();
    });

    clearAllBtn?.addEventListener('click', () => {
        getCheckboxes().forEach((cb) => {
            cb.checked = false;
        });
        syncBulkState();
    });

    syncBulkState();
}
