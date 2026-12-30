import { setText } from './kpi-calculator.js';

/**
 * ござ市 当日受付・集金 検索・ステータスフィルター制御
 */
export function initCheckinFilters({ getCheckinRows }) {
    const searchInput = document.getElementById('gozaCheckinSearch');
    const filterButtons = Array.from(document.querySelectorAll('[data-filter-btn]'));
    const resetButton = document.getElementById('gozaCheckinFilterReset');
    const visibleCountEl = document.getElementById('gozaVisibleRowCount');

    let currentFilter = '';
    const activeFilterBtn = filterButtons.find((btn) => btn.classList.contains('bg-indigo-600'));
    if (activeFilterBtn) {
        currentFilter = activeFilterBtn.dataset.filterBtn || '';
    }

    const syncUrlParams = () => {
        const url = new URL(window.location.href);
        const term = (searchInput?.value || '').trim();
        if (term) {
            url.searchParams.set('search', term);
        } else {
            url.searchParams.delete('search');
        }
        if (currentFilter) {
            url.searchParams.set('filter', currentFilter);
        } else {
            url.searchParams.delete('filter');
        }
        window.history.replaceState({}, '', url.toString());
    };

    const applyFilters = () => {
        const term = (searchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        getCheckinRows().forEach((row) => {
            const haystack = (row.dataset.search || '').toLowerCase();
            const d1Active = row.dataset.day1Active === '1';
            const d2Active = row.dataset.day2Active === '1';
            const d1Status = row.dataset.day1Status || 'expected';
            const d2Status = row.dataset.day2Status || 'expected';
            const paid = row.dataset.paid === '1';

            const matchesSearch = !term || haystack.includes(term);
            let matchesFilter = true;

            if (currentFilter === 'expected') {
                matchesFilter = (d1Active && d1Status === 'expected') || (d2Active && d2Status === 'expected');
            } else if (currentFilter === 'unpaid') {
                matchesFilter = !paid;
            } else if (currentFilter === 'absent') {
                matchesFilter =
                    (d1Active && (d1Status === 'cancelled' || d1Status === 'no_show')) ||
                    (d2Active && (d2Status === 'cancelled' || d2Status === 'no_show'));
            } else if (currentFilter === 'day1') {
                matchesFilter = d1Active;
            } else if (currentFilter === 'day2') {
                matchesFilter = d2Active;
            }

            const show = matchesSearch && matchesFilter;
            row.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        setText(visibleCountEl, String(visibleCount));
        syncUrlParams();
    };

    const updateFilterButtonStyles = () => {
        filterButtons.forEach((btn) => {
            const isActive = (btn.dataset.filterBtn || '') === currentFilter;
            btn.className = isActive
                ? 'px-2.5 py-1 rounded-lg border font-bold transition cursor-pointer bg-indigo-600 text-white border-indigo-600'
                : 'px-2.5 py-1 rounded-lg border font-bold transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-slate-100';
        });
    };

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentFilter = btn.dataset.filterBtn || '';
            updateFilterButtonStyles();
            applyFilters();
        });
    });

    if (resetButton) {
        resetButton.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
            }
            currentFilter = '';
            updateFilterButtonStyles();
            applyFilters();
        });
    }

    return { applyFilters };
}
