import { showToast } from './ui.js';

/**
 * 共通クリップボードコピーユーティリティ (Strict CSP準拠)
 *
 * @param {string} text
 * @param {{ successMessage?: string|null, errorMessage?: string|null, fallbackPrompt?: string|null }} options
 * @returns {Promise<boolean>}
 */
export async function copyTextToClipboard(
    text,
    { successMessage = null, errorMessage = null, fallbackPrompt = null } = {},
) {
    let copied = false;

    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        try {
            await navigator.clipboard.writeText(text);
            copied = true;
        } catch {
            copied = false;
        }
    }

    if (!copied) {
        try {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.className = 'sr-only';
            document.body.appendChild(textarea);
            textarea.select();
            copied = document.execCommand('copy');
            document.body.removeChild(textarea);
        } catch {
            copied = false;
        }
    }

    if (copied) {
        if (successMessage) {
            showToast(successMessage, 'success');
        }
        return true;
    }

    if (fallbackPrompt) {
        window.prompt(fallbackPrompt, text);
    } else if (errorMessage) {
        showToast(errorMessage, 'error');
    }

    return false;
}
