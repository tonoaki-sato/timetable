import { copyTextToClipboard } from '../utils/clipboard.js';

/**
 * システム操作マニュアル コマンドブロックのコピー制御
 */
async function copyCommandBlock(button) {
    const block = button.closest('[data-command-block]');
    const codeEl = block ? block.querySelector('code') : null;
    if (!codeEl) {
        return;
    }

    const text = (codeEl.textContent || '').trim();
    if (!text) {
        return;
    }

    const defaultLabel = button.getAttribute('data-default-label') || '📋 コピー';

    const showFeedback = (label) => {
        button.textContent = label;
        const prevTimer = Number(button.getAttribute('data-copy-timer') || 0);
        if (prevTimer) {
            window.clearTimeout(prevTimer);
        }
        const timerId = window.setTimeout(() => {
            button.textContent = defaultLabel;
            button.removeAttribute('data-copy-timer');
        }, 1800);
        button.setAttribute('data-copy-timer', String(timerId));
    };

    const copied = await copyTextToClipboard(text);
    showFeedback(copied ? '✅ コピー済' : '⚠️ コピー失敗');
}

export function initManualCopyBlocks() {
    document.addEventListener('click', (e) => {
        const target = e.target;
        if (!(target instanceof Element)) {
            return;
        }

        const copyBtn = target.closest('[data-action="copy-command"]');
        if (copyBtn) {
            void copyCommandBlock(copyBtn);
        }
    });
}
