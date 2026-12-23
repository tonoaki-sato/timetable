/**
 * タスク管理画面の自動反映フィルターを初期化する
 */
export function initTaskFilters() {
    const form = document.getElementById('task-filter-form');
    if (!form) {
        return;
    }

    const dateFromInput = document.getElementById('task-filter-date-from');
    const dateToInput = document.getElementById('task-filter-date-to');
    const sectionSelect = document.getElementById('task-filter-section');
    const searchInput = document.getElementById('task-filter-search');

    const submitForm = () => {
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    dateFromInput?.addEventListener('change', submitForm);
    dateToInput?.addEventListener('change', submitForm);
    sectionSelect?.addEventListener('change', submitForm);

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
