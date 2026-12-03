import { showToast } from '../utils/ui.js';

/**
 * 共有告知テキスト（LINE告知用）モーダルモジュール (CSP準拠・Vanilla JS)
 */
function syncBodyScrollLock() {
    const hasOpenModal = [
        'modal-schedule-form',
        'modal-schedule-detail',
        'modal-schedule-share',
    ].some((id) => {
        const el = document.getElementById(id);
        return el && !el.classList.contains('hidden');
    });

    document.body.classList.toggle('overflow-hidden', hasOpenModal);
}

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

        modal.classList.remove('hidden');
        syncBodyScrollLock();
    }

    function close() {
        modal.classList.add('hidden');
        syncBodyScrollLock();
    }

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-action="close-schedule-share-modal"]')) {
            close();
            return;
        }

        if (e.target.closest('[data-action="copy-share-modal-text"]')) {
            const text = textBox ? textBox.textContent : '';
            if (!text) return;

            navigator.clipboard.writeText(text).then(() => {
                if (copyLabel) copyLabel.textContent = 'コピーしました！';
                if (copyBtn) {
                    copyBtn.classList.remove('bg-emerald-600', 'hover:bg-emerald-500', 'text-white');
                    copyBtn.classList.add('bg-white', 'text-slate-900');
                }
                showToast('告知文をクリップボードにコピーしました！', 'success');

                if (resetTimerId) clearTimeout(resetTimerId);
                resetTimerId = setTimeout(resetCopyButtonState, 2000);
            }).catch(() => {
                showToast('クリップボードへのコピーに失敗しました。手動でコピーしてください。', 'error');
            });
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            close();
        }
    });

    return {
        openShare,
        close,
    };
}
