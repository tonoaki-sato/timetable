/**
 * ユーザー管理一覧の即時フリーワード検索・ロール/状態トグル絞り込み・列ソート・URL同期
 */
export function initUserFilters(app) {
    const tbody = document.getElementById('user-table-body');
    const searchInput = document.getElementById('user-filter-search');
    const visibleCountEl = document.getElementById('user-visible-count');
    const emptyFilterRow = document.getElementById('user-filter-empty-row');

    const roleButtons = Array.from(document.querySelectorAll('.user-role-filter-btn'));
    const statusButtons = Array.from(document.querySelectorAll('.user-status-filter-btn'));
    const sortButtons = Array.from(document.querySelectorAll('.user-sort-btn'));

    if (!tbody) {
        return;
    }

    const rows = Array.from(tbody.querySelectorAll('tr.user-row'));

    let activeRole = app?.dataset.initialRole || 'all';
    let activeStatus = app?.dataset.initialStatus || 'all';
    let sortColumn = app?.dataset.initialSort || 'id';
    let sortDirection = app?.dataset.initialDirection === 'asc' ? 'asc' : 'desc';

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
            const indicator = btn.querySelector('.user-sort-indicator');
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

    const compareRows = (a, b) => {
        let cmp = 0;
        if (sortColumn === 'id') {
            cmp = (Number(a.dataset.sortId) || 0) - (Number(b.dataset.sortId) || 0);
        } else if (sortColumn === 'is_active') {
            cmp = (Number(a.dataset.sortActive) || 0) - (Number(b.dataset.sortActive) || 0);
        } else if (sortColumn === 'last_login_at') {
            cmp = (Number(a.dataset.sortLastLogin) || 0) - (Number(b.dataset.sortLastLogin) || 0);
        } else {
            const keyMap = {
                name: 'sortName',
                email: 'sortEmail',
                role: 'sortRole',
            };
            const dataKey = keyMap[sortColumn] || 'sortName';
            const valA = a.dataset[dataKey] || '';
            const valB = b.dataset[dataKey] || '';
            cmp = valA.localeCompare(valB, 'ja');
        }

        if (cmp !== 0) {
            return sortDirection === 'asc' ? cmp : -cmp;
        }
        return (Number(b.dataset.sortId) || 0) - (Number(a.dataset.sortId) || 0);
    };

    const applySort = () => {
        if (rows.length === 0) {
            updateSortHeaders();
            return;
        }

        const sorted = [...rows].sort(compareRows);
        sorted.forEach((row) => tbody.appendChild(row));
        if (emptyFilterRow) {
            tbody.appendChild(emptyFilterRow);
        }
        updateSortHeaders();
    };

    const syncUrl = (rawSearch) => {
        const url = new URL(window.location.href);
        const trimmedSearch = rawSearch.trim();

        if (trimmedSearch !== '') {
            url.searchParams.set('search', trimmedSearch);
        } else {
            url.searchParams.delete('search');
        }

        if (activeRole !== 'all') {
            url.searchParams.set('role', activeRole);
        } else {
            url.searchParams.delete('role');
        }

        if (activeStatus === '1' || activeStatus === '0') {
            url.searchParams.set('status', activeStatus);
        } else {
            url.searchParams.delete('status');
        }

        if (sortColumn !== 'id' || sortDirection !== 'desc') {
            url.searchParams.set('sort', sortColumn);
            url.searchParams.set('direction', sortDirection);
        } else {
            url.searchParams.delete('sort');
            url.searchParams.delete('direction');
        }

        window.history.replaceState({}, '', url.toString());
    };

    const applyFilters = () => {
        const rawSearch = searchInput?.value || '';
        const query = rawSearch.trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach((row) => {
            const rowRole = row.dataset.role || 'operator';
            const rowActive = row.dataset.isActive || '1';
            const haystack = row.dataset.searchText || '';

            const matchRole = activeRole === 'all' || rowRole === activeRole;
            const matchStatus = activeStatus === 'all' || rowActive === activeStatus;
            const matchSearch = query === '' || haystack.includes(query);

            const isVisible = matchRole && matchStatus && matchSearch;
            row.classList.toggle('hidden', !isVisible);
            if (isVisible) {
                visibleCount++;
            }
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = String(visibleCount);
        }
        if (emptyFilterRow) {
            emptyFilterRow.classList.toggle('hidden', !(visibleCount === 0 && rows.length > 0));
        }

        syncUrl(rawSearch);
    };

    roleButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeRole = btn.dataset.filterRole || 'all';
            updateToggleStyles(roleButtons, 'filterRole', activeRole);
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
            const col = btn.dataset.sortColumn || 'id';
            if (sortColumn === col) {
                sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                sortColumn = col;
                sortDirection = col === 'id' || col === 'last_login_at' ? 'desc' : 'asc';
            }
            applySort();
            syncUrl(searchInput?.value || '');
        });
    });

    searchInput?.addEventListener('input', applyFilters);

    updateToggleStyles(roleButtons, 'filterRole', activeRole);
    updateToggleStyles(statusButtons, 'filterStatus', activeStatus);
    applySort();
    applyFilters();
}
