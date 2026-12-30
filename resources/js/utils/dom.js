/**
 * 共通 DOM / dataset ヘルパー (Strict CSP準拠)
 */

/**
 * 要素の dataset[key] を JSON として安全にパースする
 *
 * @template T
 * @param {HTMLElement|null|undefined} element
 * @param {string} key
 * @param {T} fallback
 * @returns {T}
 */
export function parseJsonDataset(element, key, fallback = null) {
    const raw = element?.dataset?.[key];
    if (!raw) {
        return fallback;
    }
    try {
        return JSON.parse(raw);
    } catch (e) {
        console.error(`Failed to parse dataset.${key}:`, e);
        return fallback;
    }
}

/**
 * HTML 要素を安全に生成し、属性と子要素を設定する
 *
 * @param {string} tag
 * @param {Record<string, any>} attrs
 * @param {Array<Node|string|null|undefined>} children
 * @returns {HTMLElement}
 */
export function createEl(tag, attrs = {}, children = []) {
    const el = document.createElement(tag);
    for (const [key, value] of Object.entries(attrs)) {
        if (value === null || value === undefined || value === false) {
            continue;
        }
        if (key === 'className') {
            el.className = String(value);
        } else if (key === 'textContent') {
            el.textContent = String(value);
        } else if (key === 'dataset' && typeof value === 'object') {
            for (const [dataKey, dataVal] of Object.entries(value)) {
                if (dataVal !== null && dataVal !== undefined) {
                    el.dataset[dataKey] = String(dataVal);
                }
            }
        } else if (value === true) {
            el.setAttribute(key, '');
        } else {
            el.setAttribute(key, String(value));
        }
    }

    for (const child of children) {
        if (child !== null && child !== undefined && child !== false) {
            el.append(child instanceof Node ? child : String(child));
        }
    }

    return el;
}
