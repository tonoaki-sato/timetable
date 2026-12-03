import { showToast as showAppToast } from './utils/ui.js';
import { initScheduleFormModal } from './schedules/form-modal.js';

/**
 * 総合カレンダー 対話スクリプト
 */
document.addEventListener('DOMContentLoaded', () => {
    const formModal = initScheduleFormModal();
    initCalendar(formModal);
});

function initCalendar(formModal) {
    let currentDetailEvent = null;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const eventDetailModal = document.getElementById('eventDetailModal');

    // 1. クリックイベント委任（イベント詳細・クイック操作）
    document.addEventListener('click', (e) => {
        const pill = e.target.closest('.event-pill');
        if (pill && pill.dataset.eventJson) {
            try {
                const eventData = JSON.parse(pill.dataset.eventJson);
                openEventDetailModal(eventData);
            } catch (err) {
                console.error('Failed to parse event JSON', err);
            }
            return;
        }

        if (e.target.closest('[data-action="close-event-detail-modal"]')) {
            closeEventDetailModal();
            return;
        }

        if (e.target.closest('[data-action="save-quick-assign-host"]')) {
            saveQuickAssignHost();
            return;
        }

        if (e.target.closest('[data-action="copy-detail-line-text"]')) {
            copyDetailLineText();
            return;
        }

        if (e.target.closest('[data-action="edit-calendar-schedule"]')) {
            if (currentDetailEvent && currentDetailEvent.source === 'schedule') {
                const targetEvent = { ...currentDetailEvent };
                closeEventDetailModal();
                formModal.openEdit(targetEvent);
            }
        }
    });

    function openEventDetailModal(event) {
        currentDetailEvent = event;
        if (!eventDetailModal) return;

        const detailIcon = document.getElementById('detailIcon');
        const detailCategoryLabel = document.getElementById('detailCategoryLabel');
        const detailTitle = document.getElementById('detailTitle');
        const detailDatetime = document.getElementById('detailDatetime');
        const detailLocation = document.getElementById('detailLocation');
        const staffEl = document.getElementById('detailAssignedStaff');
        const quickAssignContainer = document.getElementById('quickAssignHostContainer');
        const detailDescription = document.getElementById('detailDescription');
        const lineSection = document.getElementById('detailLineShareContainer');
        const detailLineText = document.getElementById('detailLineText');
        const detailShowLink = document.getElementById('detailShowLink');
        const detailEditLink = document.getElementById('detailEditLink');
        const detailEditScheduleBtn = document.getElementById('detailEditScheduleBtn');

        if (detailIcon) detailIcon.textContent = event.icon || '📅';
        if (detailCategoryLabel) detailCategoryLabel.textContent = event.category_label || '予定';
        if (detailTitle) detailTitle.textContent = event.title;

        let datetimeStr = event.start_date;
        if (event.is_period && event.end_date) {
            datetimeStr += ` 〜 ${event.end_date} (期間)`;
        } else if (event.time) {
            datetimeStr += ` ${event.time}`;
        }
        if (detailDatetime) detailDatetime.textContent = `📅 ${datetimeStr}`;
        if (detailLocation) detailLocation.textContent = event.location ? `📍 ${event.location}` : '';

        if (staffEl && quickAssignContainer) {
            if (event.has_unassigned_host) {
                staffEl.innerHTML = '<span class="px-2 py-0.5 rounded text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">主催者・担当者 未定（後から設定可）</span>';
                quickAssignContainer.classList.remove('hidden');
            } else {
                staffEl.innerHTML = `<span class="text-slate-900 font-bold">👤 ${event.staff_name || '未設定'}</span>`;
                quickAssignContainer.classList.add('hidden');
            }
        }

        if (detailDescription) detailDescription.textContent = event.description || '詳細内容の登録はありません。';

        if (lineSection && detailLineText) {
            if (event.share_text) {
                lineSection.classList.remove('hidden');
                detailLineText.textContent = event.share_text;
            } else {
                lineSection.classList.add('hidden');
            }
        }

        if (event.source === 'schedule') {
            if (detailShowLink) {
                detailShowLink.href = event.index_url || '#';
                detailShowLink.textContent = 'スケジュール管理で見る';
            }
            detailEditLink?.classList.add('hidden');
            detailEditScheduleBtn?.classList.remove('hidden');
        } else {
            if (detailShowLink) {
                detailShowLink.href = event.show_url || '#';
                detailShowLink.textContent = '運行詳細を開く';
            }
            if (detailEditLink) {
                detailEditLink.href = event.edit_url || '#';
                detailEditLink.classList.remove('hidden');
            }
            detailEditScheduleBtn?.classList.add('hidden');
        }

        eventDetailModal.classList.remove('hidden');
    }

    function closeEventDetailModal() {
        if (eventDetailModal) eventDetailModal.classList.add('hidden');
        currentDetailEvent = null;
    }

    function saveQuickAssignHost() {
        if (!currentDetailEvent) return;
        const select = document.getElementById('quickAssignStaffSelect');
        const staffId = select?.value;
        if (!staffId) {
            showAppToast('設定するスタッフを選択してください。', 'warning');
            return;
        }

        const url = currentDetailEvent.update_url;
        if (!url) return;

        showToast('担当・主催者を更新中...', '⏳');

        const payload = {
            _method: 'PUT',
            staff_id: staffId,
            title: currentDetailEvent.title,
            start_date: currentDetailEvent.start_date,
            end_date: currentDetailEvent.end_date,
            start_time: currentDetailEvent.start_time,
            end_time: currentDetailEvent.end_time,
            category: currentDetailEvent.category,
            status: currentDetailEvent.status,
            has_announcement: Boolean(currentDetailEvent.has_announcement),
            location: currentDetailEvent.location,
        };

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify(payload),
        })
            .then(() => {
                showToast('主催者を設定しました！', '✔');
                setTimeout(() => {
                    window.location.reload();
                }, 600);
            })
            .catch(() => {
                window.location.reload();
            });
    }

    function copyDetailLineText() {
        if (!currentDetailEvent || !currentDetailEvent.share_text) return;
        navigator.clipboard.writeText(currentDetailEvent.share_text).then(() => {
            const btn = document.getElementById('copyLineTextBtn');
            if (btn) {
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<span>✔</span><span>コピー完了!</span>';
                btn.classList.replace('bg-emerald-600', 'bg-emerald-800');
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.classList.replace('bg-emerald-800', 'bg-emerald-600');
                }, 2000);
            }
            showToast('告知文をクリップボードにコピーしました！', '📋');
        });
    }

    function showToast(message, icon = '✔') {
        const toast = document.getElementById('toastNotification');
        const msgEl = document.getElementById('toastMessage');
        const iconEl = document.getElementById('toastIcon');
        if (!toast) return;

        if (msgEl) msgEl.textContent = message;
        if (iconEl) iconEl.textContent = icon;
        toast.classList.remove('hidden', 'translate-y-2');
        setTimeout(() => {
            toast.classList.add('hidden', 'translate-y-2');
        }, 3000);
    }
}
