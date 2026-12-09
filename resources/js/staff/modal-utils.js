/**
 * スタッフモーダル共通開閉・ペイロード取得ヘルパー
 */
export function openModal(modal) {
    if (!modal) {
        return;
    }
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
}

export function closeModal(modal) {
    if (!modal) {
        return;
    }
    modal.classList.add('hidden');
    const visibleModals = document.querySelectorAll('[role="dialog"]:not(.hidden)');
    if (visibleModals.length === 0) {
        document.body.classList.remove('overflow-hidden');
    }
}

export function parseRowPayload(element) {
    const row = element?.closest('tr.staff-row');
    if (!row || !row.dataset.staff) {
        return null;
    }
    try {
        return JSON.parse(row.dataset.staff);
    } catch (e) {
        console.error('Failed to parse staff payload:', e);
        return null;
    }
}
