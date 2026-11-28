/**
 * 搬出入計画 進捗ステータス共通ヘルパー (Strict CSP準拠・重複定義排除)
 */

const LIST_STATUS_STYLES = {
    completed: {
        classes: 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border bg-emerald-100 text-emerald-800 border-emerald-200',
        text: '✅ 完了',
    },
    in_progress: {
        classes: 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border bg-amber-100 text-amber-800 border-amber-200',
        text: '🏃 進行中',
    },
    cancelled: {
        classes: 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border bg-red-100 text-red-700 border-red-200',
        text: '⛔ 中止',
    },
    planned: {
        classes: 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border bg-slate-100 text-slate-600 border-slate-200',
        text: '⚪ 計画中',
    },
};

/**
 * ステータス表示用のクラスとテキストを取得
 *
 * @param {string} status
 * @param {string} [label]
 * @returns {{ classes: string, text: string }}
 */
export function statusBadgeInfo(status, label = '') {
    const base = LIST_STATUS_STYLES[status] || LIST_STATUS_STYLES.planned;
    if (!label) {
        return base;
    }
    const icon = base.text.split(' ')[0];
    return {
        classes: base.classes,
        text: `${icon} ${label}`,
    };
}

/**
 * 1タップ進捗サイクルの次のステータスを返す (計画中 -> 進行中 -> 完了 -> 計画中)
 *
 * @param {string} currentStatus
 * @returns {'planned'|'in_progress'|'completed'}
 */
export function nextCycleStatus(currentStatus) {
    if (currentStatus === 'planned') return 'in_progress';
    if (currentStatus === 'in_progress') return 'completed';
    return 'planned';
}

/**
 * タイムラインカード用の進捗ラベルを取得
 *
 * @param {string} status
 * @param {{ witnessRequired?: boolean, operatorFallback?: string }} [options]
 * @returns {{ text: string, badgeClass: string }}
 */
export function timelineProgressInfo(status, { witnessRequired = false, operatorFallback = '委員会' } = {}) {
    if (status === 'completed') {
        return {
            text: '✅ 完了',
            badgeClass: 'px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300',
        };
    }
    if (status === 'in_progress') {
        return {
            text: '⏳ 進行中',
            badgeClass: 'px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300',
        };
    }
    if (status === 'cancelled') {
        return {
            text: '⛔ 中止',
            badgeClass: 'px-1.5 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700 border border-red-200',
        };
    }
    return {
        text: witnessRequired ? '👁️ 立会要' : `⚪ ${operatorFallback}`,
        badgeClass: 'px-1.5 py-0.5 rounded text-[10px] font-bold bg-white/80 text-slate-700 border border-slate-300',
    };
}
