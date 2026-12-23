/**
 * タスク管理画面の自動反映・担当班複数選択トグルフィルターを初期化する
 */
export function initTaskFilters() {
    const form = document.getElementById('task-filter-form');
    if (!form) {
        return;
    }

    const sectionsInput = document.getElementById('task-filter-sections');
    const sectionBar = document.getElementById('section-filter-bar');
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

    if (sectionBar && sectionsInput) {
        const sectionBtns = Array.from(sectionBar.querySelectorAll('.js-section-toggle-btn'));
        const allTokens = sectionBtns
            .map((btn) => btn.dataset.sectionToken || '')
            .filter((token) => token !== '');

        const getSelectedSet = () => new Set(
            sectionBtns
                .filter((btn) => btn.getAttribute('aria-pressed') === 'true')
                .map((btn) => btn.dataset.sectionToken || '')
                .filter((token) => token !== '')
        );

        const submitSections = (selectedSet) => {
            if (selectedSet.size === allTokens.length) {
                sectionsInput.value = '';
            } else if (selectedSet.size === 0) {
                sectionsInput.value = 'none';
            } else {
                sectionsInput.value = allTokens
                    .filter((token) => selectedSet.has(token))
                    .join(',');
            }
            submitForm();
        };

        sectionBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const token = btn.dataset.sectionToken;
                if (!token) {
                    return;
                }
                const next = getSelectedSet();
                if (next.has(token)) {
                    next.delete(token);
                } else {
                    next.add(token);
                }
                submitSections(next);
            });
        });

        sectionBar.querySelector('[data-action="select-all-sections"]')?.addEventListener('click', () => {
            sectionsInput.value = '';
            submitForm();
        });

        sectionBar.querySelector('[data-action="deselect-all-sections"]')?.addEventListener('click', () => {
            sectionsInput.value = 'none';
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
