import { copyTextToClipboard } from '../utils/clipboard.js';

/**
 * 現場マイタイムテーブル 共通状態・URLコピー・トースト通知
 */
export function initCopyUrlButton() {
    const copyUrlBtn = document.getElementById('copyUrlBtn');
    if (!copyUrlBtn) {
        return;
    }

    copyUrlBtn.addEventListener('click', async () => {
        const url = window.location.href;
        const copied = await copyTextToClipboard(url, {
            fallbackPrompt: '以下のURLをコピーして保存してください:',
        });
        if (copied) {
            const originalHtml = copyUrlBtn.innerHTML;
            copyUrlBtn.innerHTML = '<span>✅</span><span>URLをコピーしました！</span>';
            setTimeout(() => {
                copyUrlBtn.innerHTML = originalHtml;
            }, 2500);
        }
    });
}

export function createMyShiftState() {
    const initialLeaderTab = document.querySelector('.leaderSectionTabBtn[aria-selected="true"]');
    let toastTimer = null;

    return {
        activeMainTab: 'shift',
        activeSectionFilter: 'all',
        activeLeaderSectionId: initialLeaderTab ? initialLeaderTab.dataset.leaderSectionTab || null : null,
        activeLeaderReqTabs: new Map(),
        isSyncing: false,
        showToast(message, isError = false) {
            const toast = document.getElementById('myshiftToast');
            const toastText = document.getElementById('myshiftToastText');
            if (!toast || !toastText) {
                return;
            }

            toastText.textContent = isError ? `⚠️ ${message}` : `✅ ${message}`;
            toast.classList.remove(
                'hidden',
                'bg-emerald-950/90',
                'border-emerald-500/50',
                'text-emerald-200',
                'bg-red-950/90',
                'border-red-500/50',
                'text-red-200'
            );

            if (isError) {
                toast.classList.add('bg-red-950/90', 'border-red-500/50', 'text-red-200');
            } else {
                toast.classList.add('bg-emerald-950/90', 'border-emerald-500/50', 'text-emerald-200');
            }

            if (toastTimer) {
                clearTimeout(toastTimer);
            }
            toastTimer = setTimeout(() => {
                toast.classList.add('hidden');
            }, 3500);
        },
    };
}
