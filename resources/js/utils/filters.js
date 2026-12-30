/**
 * 共通フィルター・検索入力ユーティリティ (Strict CSP準拠)
 */

/**
 * IME変換を考慮したデバウンス検索入力ハンドラをバインドする
 *
 * @param {HTMLInputElement|null|undefined} inputEl
 * @param {() => void} onSubmit
 * @param {{ delayMs?: number }} options
 */
export function bindDebouncedSearchInput(inputEl, onSubmit, { delayMs = 350 } = {}) {
    if (!inputEl || typeof onSubmit !== 'function') {
        return;
    }

    let debounceTimer = null;
    let isComposing = false;
    let lastSubmittedValue = inputEl.value;

    const submitIfChanged = () => {
        if (inputEl.value === lastSubmittedValue) {
            return;
        }
        lastSubmittedValue = inputEl.value;
        onSubmit();
    };

    inputEl.addEventListener('compositionstart', () => {
        isComposing = true;
    });

    inputEl.addEventListener('compositionend', () => {
        isComposing = false;
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(submitIfChanged, delayMs);
    });

    inputEl.addEventListener('input', () => {
        if (isComposing) {
            return;
        }
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(submitIfChanged, delayMs);
    });

    inputEl.addEventListener('search', () => {
        window.clearTimeout(debounceTimer);
        submitIfChanged();
    });
}
