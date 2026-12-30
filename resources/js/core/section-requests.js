import { requestJson } from '../utils/api.js';
import { showToast } from '../utils/ui.js';

let isSectionRequestsInitialized = false;

/**
 * 班長からの現場要請（人員応援・必要機材）の即時手配/完了アクションを実行する
 *
 * @param {HTMLButtonElement} btn
 */
export async function handleSectionRequestClick(btn) {
    const card = btn.closest('[data-section-request-card]');
    const requestId = card?.getAttribute('data-section-request-card');
    const status = btn.getAttribute('data-section-request-action');
    const url = btn.getAttribute('data-update-url');
    if (!requestId || !status || !url) {
        return;
    }

    btn.disabled = true;
    try {
        const data = await requestJson(url, {
            method: 'PATCH',
            body: { status },
        });

        syncSectionRequestCards(requestId, data);
        syncSectionRequestCounters(data);

        if (data.message) {
            showToast(String(data.message), 'success');
        }
    } catch (err) {
        btn.disabled = false;
        showToast(err.message || '現場要請ステータスの更新に失敗しました。', 'error');
    }
}

/**
 * 班長からの現場要請（人員応援・必要機材）の即時手配/完了ハンドラ
 * 通知ベル・当日コックピット・運行詳細の全カードと件数バッジを同期更新する (Strict CSP準拠)
 */
export function initSectionRequests() {
    if (isSectionRequestsInitialized) {
        return;
    }
    isSectionRequestsInitialized = true;

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-section-request-action]');
        if (!btn) {
            return;
        }
        void handleSectionRequestClick(btn);
    });
}

function syncSectionRequestCards(requestId, data) {
    const cards = Array.from(document.querySelectorAll(`[data-section-request-card="${requestId}"]`));
    const newStatus = String(data.status || '');
    const statusLabel = String(data.status_label || '');

    cards.forEach((card) => {
        const listEl = card.closest('[data-section-request-list]');

        if (newStatus === 'resolved' || newStatus === 'rejected') {
            card.remove();
            if (listEl) {
                const remaining = listEl.querySelectorAll('[data-section-request-card]').length;
                if (remaining === 0) {
                    const container = listEl.parentElement;
                    container?.querySelector('[data-section-request-empty]')?.classList.remove('hidden');
                    listEl.classList.add('hidden');
                }
            }
            return;
        }

        const badge = card.querySelector('[data-section-request-status-badge]');
        if (badge) {
            badge.textContent = statusLabel || '手配中';
            badge.className = badge.dataset.approvedClasses
                || 'shrink-0 px-1.5 py-0.5 rounded text-[10px] font-bold border bg-sky-50 text-sky-800 border-sky-200';
        }

        card.querySelectorAll('button[data-section-request-action="approved"]').forEach((approveBtn) => {
            approveBtn.remove();
        });
    });
}

function syncSectionRequestCounters(data) {
    if (typeof data.pending_count === 'number') {
        const globalCount = data.pending_count;
        document.querySelectorAll('[data-section-request-count="global"]').forEach((el) => {
            const format = el.dataset.countFormat || 'number';
            if (format === 'badge-cap') {
                el.textContent = globalCount > 99 ? '99+' : String(globalCount);
                el.classList.toggle('hidden', globalCount === 0);
            } else {
                el.textContent = String(globalCount);
            }
        });
    }

    if (typeof data.timetable_pending_count === 'number') {
        const timetableCount = data.timetable_pending_count;
        document.querySelectorAll('[data-section-request-count="timetable"]').forEach((el) => {
            el.textContent = String(timetableCount);
        });
    }
}
