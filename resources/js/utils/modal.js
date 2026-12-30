/**
 * 共通モーダル開閉・スクロールロック・Escape制御ユーティリティ (Strict CSP準拠)
 */

const DEFAULT_ESCAPE_EXCLUDE_IDS = ['mobileMenuModal', 'appConfirmModal'];

/**
 * 要素または ID 文字列からモーダル要素を解決する
 *
 * @param {HTMLElement|string|null|undefined} modalOrId
 * @returns {HTMLElement|null}
 */
export function resolveModal(modalOrId) {
    if (!modalOrId) {
        return null;
    }
    if (typeof modalOrId === 'string') {
        return document.getElementById(modalOrId);
    }
    return modalOrId instanceof HTMLElement ? modalOrId : null;
}

/**
 * 表示中のダイアログ有無に合わせて body のスクロールロックを同期する
 */
export function syncBodyScrollLock() {
    const hasOpenDialog = document.querySelectorAll('[role="dialog"]:not(.hidden)').length > 0;
    document.body.classList.toggle('overflow-hidden', hasOpenDialog);
}

/**
 * モーダルを表示し、必要であれば指定要素へフォーカスする
 *
 * @param {HTMLElement|string|null|undefined} modalOrId
 * @param {{ focusSelector?: string|null }} options
 */
export function openModal(modalOrId, { focusSelector = null } = {}) {
    const modal = resolveModal(modalOrId);
    if (!modal) {
        return;
    }
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');

    if (focusSelector) {
        const focusTarget = modal.querySelector(focusSelector);
        if (focusTarget instanceof HTMLElement) {
            focusTarget.focus();
        }
    }
}

/**
 * モーダルを非表示にし、他に開いているダイアログがなければスクロールロックを解除する
 *
 * @param {HTMLElement|string|null|undefined} modalOrId
 */
export function closeModal(modalOrId) {
    const modal = resolveModal(modalOrId);
    if (!modal) {
        return;
    }
    modal.classList.add('hidden');
    syncBodyScrollLock();
}

/**
 * 表示中の固定ダイアログを一括で閉じる（グローバル Escape ハンドラ用）
 *
 * @param {{ excludeIds?: string[] }} options
 */
export function closeVisibleDialogs({ excludeIds = DEFAULT_ESCAPE_EXCLUDE_IDS } = {}) {
    const excludeSet = new Set(excludeIds);
    document.querySelectorAll('[role="dialog"].fixed.inset-0:not(.hidden)').forEach((dialog) => {
        if (excludeSet.has(dialog.id)) {
            return;
        }
        dialog.classList.add('hidden');
    });
    syncBodyScrollLock();
}

/**
 * 閉じるボタン・バックドロップクリックによるモーダル閉じる処理をバインドする
 *
 * @param {HTMLElement|string|null|undefined} modalOrId
 * @param {string} closeSelector
 * @param {(() => void)|null} onClose
 */
export function bindModalDismiss(modalOrId, closeSelector, onClose = null) {
    const modal = resolveModal(modalOrId);
    if (!modal || !closeSelector) {
        return;
    }
    modal.addEventListener('click', (e) => {
        if (e.target.closest(closeSelector)) {
            closeModal(modal);
            if (typeof onClose === 'function') {
                onClose();
            }
        }
    });
}
