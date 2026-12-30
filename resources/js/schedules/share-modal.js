import { copyTextToClipboard } from '../utils/clipboard.js';
import { closeModal, openModal } from '../utils/modal.js';

/**
 * 招集テキスト（LINE招集用）モーダルモジュール (CSP準拠・Vanilla JS)
 */
export function initScheduleShareModal() {
    const modal = document.getElementById('modal-schedule-share');
    if (!modal) {
        return {
            openShare: () => {},
            close: () => {},
        };
    }

    const titleEl = document.getElementById('shareModalScheduleTitle');
    const datetimeEl = document.getElementById('shareModalScheduleDatetime');
    const textBox = document.getElementById('shareModalTextBox');
    const copyBtn = document.getElementById('btn-copy-share-text');
    const copyLabel = document.getElementById('shareCopyBtnLabel');
    let resetTimerId = null;

    function resetCopyButtonState() {
        if (resetTimerId) {
            clearTimeout(resetTimerId);
            resetTimerId = null;
        }
        if (copyLabel) copyLabel.textContent = '文面をコピー';
        if (copyBtn) {
            copyBtn.classList.remove('bg-white', 'text-slate-900');
            copyBtn.classList.add('bg-emerald-600', 'hover:bg-emerald-500', 'text-white');
        }
    }

    function openShare(payload) {
        if (!payload || !payload.has_announcement || !payload.share_text) return;

        resetCopyButtonState();

        if (titleEl) titleEl.textContent = payload.title || '';
        if (datetimeEl) datetimeEl.textContent = payload.formatted_datetime ? `📅 ${payload.formatted_datetime}` : '';
        if (textBox) textBox.textContent = payload.share_text || '';

        openModal(modal);
    }

    function close() {
        closeModal(modal);
    }

    document.addEventListener('click', async (e) => {
        if (e.target.closest('[data-action="close-schedule-share-modal"]')) {
            close();
            return;
        }

        if (e.target.closest('[data-action="copy-share-modal-text"]')) {
            const text = textBox ? textBox.textContent : '';
            if (!text) return;

            const copied = await copyTextToClipboard(text, {
                successMessage: '招集文をクリップボードにコピーしました！',
                errorMessage: 'クリップボードへのコピーに失敗しました。手動でコピーしてください。',
            });
            if (copied) {
                if (copyLabel) copyLabel.textContent = 'コピーしました！';
                if (copyBtn) {
                    copyBtn.classList.remove('bg-emerald-600', 'hover:bg-emerald-500', 'text-white');
                    copyBtn.classList.add('bg-white', 'text-slate-900');
                }

                if (resetTimerId) clearTimeout(resetTimerId);
                resetTimerId = setTimeout(resetCopyButtonState, 2000);
            }
        }
    });

    return {
        openShare,
        close,
    };
}
