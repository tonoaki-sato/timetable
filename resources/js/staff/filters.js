import { normalizeForSearch } from './normalizer.js';

const EXECUTIVE_GROUP_VALUES = new Set(['executive', 'executive_board']);

/**
 * スタッフ一覧の非同期検索・属性/稼働状態トグル絞り込み・列ソート・URL/PDF同期
 */
export function initStaffFilters(app) {
    const tbody = document.getElementById('staff-table-body');
    const searchInput = document.getElementById('staff-filter-search');
    const visibleCountEl = document.getElementById('staff-visible-count');
    const emptyFilterRow = document.getElementById('staff-filter-empty-row');
    const pdfButton = document.getElementById('btn-download-staff-pdf');

    const attrButtons = Array.from(document.querySelectorAll('.staff-attribute-filter-btn'));
    const statusButtons = Array.from(document.querySelectorAll('.staff-status-filter-btn'));
    const sortButtons = Array.from(document.querySelectorAll('.staff-sort-btn'));

    if (!tbody) {
        return;
    }

    const rows = Array.from(tbody.querySelectorAll('tr.staff-row'));

    let activeAttribute = app?.dataset.initialAttribute || 'all';
    let activeStatus = app?.dataset.initialStatus || 'all';
    let sortColumn = app?.dataset.initialSort || 'name';
    let sortDirection = app?.dataset.initialDirection === 'desc' ? 'desc' : 'asc';

    const updateToggleStyles = (buttons, dataKey, activeValue) => {
        buttons.forEach((btn) => {
            const isActive = (btn.dataset[dataKey] || 'all') === activeValue;
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            btn.classList.toggle('bg-indigo-600', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('border-indigo-600', isActive);
            btn.classList.toggle('shadow-2xs', isActive);
            btn.classList.toggle('bg-white', !isActive);
            btn.classList.toggle('text-slate-700', !isActive);
            btn.classList.toggle('border-slate-300', !isActive);
        });
    };

    const updateSortHeaders = () => {
        sortButtons.forEach((btn) => {
            const col = btn.dataset.sortColumn;
            const th = btn.closest('th');
            const indicator = btn.querySelector('.staff-sort-indicator');
            const isActive = col === sortColumn;

            if (th) {
                th.setAttribute(
                    'aria-sort',
                    isActive ? (sortDirection === 'asc' ? 'ascending' : 'descending') : 'none'
                );
            }
            if (indicator) {
                indicator.textContent = isActive ? (sortDirection === 'asc' ? '▲' : '▼') : '⇅';
                indicator.classList.toggle('text-indigo-600', isActive);
                indicator.classList.toggle('font-bold', isActive);
                indicator.classList.toggle('text-slate-300', !isActive);
            }
        });
    };

    const getSortValue = (row, col) => {
        if (col === 'kana') {
            return row.dataset.sortKana || '';
        }
        if (col === 'affiliation') {
            return row.dataset.sortAffiliation || '';
        }
        if (col === 'staff_attribute') {
            return row.dataset.sortAttribute || '';
        }
        return row.dataset.sortName || '';
    };

    const applySort = () => {
        if (rows.length === 0) {
            return;
        }

        const sorted = [...rows].sort((a, b) => {
            const valA = getSortValue(a, sortColumn);
            const valB = getSortValue(b, sortColumn);
            const cmp = valA.localeCompare(valB, 'ja');
            if (cmp !== 0) {
                return sortDirection === 'asc' ? cmp : -cmp;
            }
            return (Number(a.dataset.staffId) || 0) - (Number(b.dataset.staffId) || 0);
        });

        sorted.forEach((row) => tbody.appendChild(row));
        if (emptyFilterRow) {
            tbody.appendChild(emptyFilterRow);
        }
        updateSortHeaders();
    };

    const syncUrlAndPdf = (rawSearch) => {
        const url = new URL(window.location.href);
        const trimmedSearch = rawSearch.trim();

        if (trimmedSearch !== '') {
            url.searchParams.set('search', trimmedSearch);
        } else {
            url.searchParams.delete('search');
        }

        if (activeAttribute !== 'all') {
            url.searchParams.set('staff_attribute', activeAttribute);
        } else {
            url.searchParams.delete('staff_attribute');
        }

        if (activeStatus === '1' || activeStatus === '0') {
            url.searchParams.set('status', activeStatus);
        } else {
            url.searchParams.delete('status');
        }

        if (sortColumn !== 'name' || sortDirection !== 'asc') {
            url.searchParams.set('sort', sortColumn);
            url.searchParams.set('direction', sortDirection);
        } else {
            url.searchParams.delete('sort');
            url.searchParams.delete('direction');
        }

        window.history.replaceState({}, '', url.toString());

        if (pdfButton && pdfButton.dataset.basePdfUrl) {
            const pdfUrl = new URL(pdfButton.dataset.basePdfUrl, window.location.origin);
            if (trimmedSearch !== '') {
                pdfUrl.searchParams.set('search', trimmedSearch);
            }
            if (activeAttribute !== 'all') {
                pdfUrl.searchParams.set('staff_attribute', activeAttribute);
            }
            if (activeStatus === '1' || activeStatus === '0') {
                pdfUrl.searchParams.set('status', activeStatus);
            }
            pdfButton.href = pdfUrl.pathname + (pdfUrl.search ? pdfUrl.search : '');
        }
    };

    const applyFilters = () => {
        const rawSearch = searchInput?.value || '';
        const rawLower = rawSearch.trim().toLowerCase();
        const normalizedKey = normalizeForSearch(rawSearch);

        let visibleCount = 0;

        rows.forEach((row) => {
            const rowAttr = row.dataset.staffAttribute || 'general';
            const rowActive = row.dataset.isActive || '1';
            const haystack = row.dataset.searchText || '';

            let matchAttr = true;
            if (activeAttribute === 'executive_group') {
                matchAttr = EXECUTIVE_GROUP_VALUES.has(rowAttr);
            } else if (activeAttribute !== 'all') {
                matchAttr = rowAttr === activeAttribute;
            }

            const matchStatus = activeStatus === 'all' || rowActive === activeStatus;

            let matchSearch = true;
            if (rawLower !== '') {
                matchSearch =
                    haystack.includes(rawLower) ||
                    (normalizedKey !== '' && haystack.includes(normalizedKey));
            }

            const isVisible = matchAttr && matchStatus && matchSearch;
            row.classList.toggle('hidden', !isVisible);
            if (isVisible) {
                visibleCount += 1;
            }
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = String(visibleCount);
        }

        if (emptyFilterRow) {
            emptyFilterRow.classList.toggle('hidden', visibleCount > 0 || rows.length === 0);
        }

        syncUrlAndPdf(rawSearch);
    };

    searchInput?.addEventListener('input', applyFilters);

    attrButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeAttribute = btn.dataset.filterAttribute || 'all';
            updateToggleStyles(attrButtons, 'filterAttribute', activeAttribute);
            applyFilters();
        });
    });

    statusButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeStatus = btn.dataset.filterStatus || 'all';
            updateToggleStyles(statusButtons, 'filterStatus', activeStatus);
            applyFilters();
        });
    });

    sortButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const col = btn.dataset.sortColumn;
            if (!col) {
                return;
            }
            if (sortColumn === col) {
                sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                sortColumn = col;
                sortDirection = 'asc';
            }
            applySort();
            syncUrlAndPdf(searchInput?.value || '');
        });
    });

    updateToggleStyles(attrButtons, 'filterAttribute', activeAttribute);
    updateToggleStyles(statusButtons, 'filterStatus', activeStatus);
    applySort();
    applyFilters();
}
