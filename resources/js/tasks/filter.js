/**
 * タスク管理画面の自動反映・担当班複数選択トグルフィルターを初期化する
 */
export function initTaskFilters() {
    const form = document.getElementById('task-filter-form');
    if (!form) {
        return;
    }

    const lanesInput = document.getElementById('task-filter-lanes');
    const laneBar = document.getElementById('lane-filter-bar');
    const dateFromInput = document.getElementById('task-filter-date-from');
    const dateToInput = document.getElementById('task-filter-date-to');
    const groupSelect = document.getElementById('task-filter-group-id');
    const searchInput = document.getElementById('task-filter-search');

    const submitForm = () => {
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    if (laneBar && lanesInput) {
        const laneBtns = Array.from(laneBar.querySelectorAll('.js-lane-toggle-btn'));
        const allTokens = laneBtns
            .map((btn) => btn.dataset.laneToken || '')
            .filter((token) => token !== '');

        const getSelectedSet = () => new Set(
            laneBtns
                .filter((btn) => btn.getAttribute('aria-pressed') === 'true')
                .map((btn) => btn.dataset.laneToken || '')
                .filter((token) => token !== '')
        );

        const submitLanes = (selectedSet) => {
            if (selectedSet.size === allTokens.length) {
                lanesInput.value = '';
            } else if (selectedSet.size === 0) {
                lanesInput.value = 'none';
            } else {
                lanesInput.value = allTokens
                    .filter((token) => selectedSet.has(token))
                    .join(',');
            }
            submitForm();
        };

        laneBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const token = btn.dataset.laneToken;
                if (!token) {
                    return;
                }
                const next = getSelectedSet();
                if (next.has(token)) {
                    next.delete(token);
                } else {
                    next.add(token);
                }
                submitLanes(next);
            });
        });

        laneBar.querySelector('[data-action="select-all-lanes"]')?.addEventListener('click', () => {
            lanesInput.value = '';
            submitForm();
        });

        laneBar.querySelector('[data-action="deselect-all-lanes"]')?.addEventListener('click', () => {
            lanesInput.value = 'none';
            submitForm();
        });
    }

    dateFromInput?.addEventListener('change', submitForm);
    dateToInput?.addEventListener('change', submitForm);
    groupSelect?.addEventListener('change', submitForm);

    if (searchInput) {
        let debounceTimer = null;
        let isComposing = false;
        let lastSubmittedValue = searchInput.value;

        const submitIfChanged = () => {
            if (searchInput.value === lastSubmittedValue) {
                return;
            }
            lastSubmittedValue = searchInput.value;
            submitForm();
        };

        searchInput.addEventListener('compositionstart', () => {
            isComposing = true;
        });

        searchInput.addEventListener('compositionend', () => {
            isComposing = false;
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(submitIfChanged, 350);
        });

        searchInput.addEventListener('input', () => {
            if (isComposing) {
                return;
            }
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(submitIfChanged, 350);
        });

        searchInput.addEventListener('search', () => {
            window.clearTimeout(debounceTimer);
            submitIfChanged();
        });
    }
}
