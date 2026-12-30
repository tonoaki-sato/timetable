import { parseJsonDataset } from '../utils/dom.js';
import { openModal } from '../utils/modal.js';

/**
 * ござ市 申込台帳 審査・通知モーダル
 */
export function initGozaAppReviewModal(reviewModal) {
    const reviewForm = document.getElementById('form-goza-app-review');
    if (!reviewModal || !reviewForm) return;

    const setVal = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.value = val ?? '';
    };

    document.querySelectorAll('.btn-review-goza-app').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'application');
            if (!payload) return;

            reviewForm.action = payload.review_url || '';

            setVal('review_priority_rank', payload.priority_rank || '');
            setVal('review_status', payload.status || 'received');
            setVal('review_notification_status', payload.notification_status || 'pending');
            setVal('review_consultation_memo', payload.consultation_memo || '');
            const chk = document.getElementById('review_is_confirmed');
            if (chk) chk.checked = Boolean(payload.is_confirmed);

            const warnEl = document.getElementById('review-vendor-warning');
            if (warnEl) {
                const alerts = [];
                if (payload.vendor_is_watchlisted) alerts.push('★ 出店者に「要注意・出禁フラグ」が立っています');
                if (payload.latest_eval_symbol === '★') alerts.push('前回評価が ★（要注意）です');
                if (payload.vendor_contact_method === 'phone_only') alerts.push('📞 連絡手段が「電話のみ」の事業者です');

                if (alerts.length > 0) {
                    warnEl.textContent = alerts.join(' ／ ');
                    warnEl.classList.remove('hidden');
                } else {
                    warnEl.classList.add('hidden');
                }
            }

            openModal(reviewModal);
        });
    });
}
