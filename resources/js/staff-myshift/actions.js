import { getCsrfToken } from '../utils/api.js';
import {
    applyLeaderLaneTab,
    applyLeaderReqTab,
    applyMainTab,
    applyTimelineFilters,
} from './filters.js';

/**
 * 現場マイタイムテーブル 非同期操作・イベント委譲（タブ切替・班長要請送信）
 */
export function initMyShiftActions(state, { fetchRealtimeTimeline }) {

    document.addEventListener('click', (e) => {
        const mainTabBtn = e.target.closest('.myshiftMainTabBtn');
        if (mainTabBtn) {
            applyMainTab(state, mainTabBtn.dataset.mainTab || 'shift');
            return;
        }

        const laneFilterBtn = e.target.closest('.myshiftLaneFilterBtn');
        if (laneFilterBtn) {
            state.activeLaneFilter = laneFilterBtn.dataset.laneFilter || 'all';
            applyTimelineFilters(state);
            return;
        }

        if (e.target.closest('#myshiftResetFiltersBtn')) {
            state.activeLaneFilter = 'all';
            applyTimelineFilters(state);
            return;
        }

        const leaderLaneBtn = e.target.closest('.leaderLaneTabBtn');
        if (leaderLaneBtn) {
            applyLeaderLaneTab(state, leaderLaneBtn.dataset.leaderLaneTab || null);
            return;
        }

        const leaderReqBtn = e.target.closest('.leaderReqTabBtn');
        if (leaderReqBtn) {
            const laneId = leaderReqBtn.dataset.laneId;
            const reqTab = leaderReqBtn.dataset.leaderReqTab;
            if (laneId && reqTab) {
                applyLeaderReqTab(state, laneId, reqTab);
            }
            return;
        }

        const toggleBtn = e.target.closest('.taskDetailToggleBtn');
        if (toggleBtn) {
            const card = toggleBtn.closest('[data-task-card]');
            if (!card) {
                return;
            }
            const panel = card.querySelector('.taskDetailPanel');
            const icon = toggleBtn.querySelector('svg');
            if (panel) {
                const willOpen = panel.classList.contains('hidden');
                panel.classList.toggle('hidden');
                toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                if (icon) {
                    icon.classList.toggle('rotate-180', willOpen);
                }
            }
        }
    });

    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!form || !form.matches('form[data-async-lane-request]')) {
            return;
        }

        e.preventDefault();

        const submitBtn = form.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn ? submitBtn.textContent : '';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = '送信中...';
        }

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': getCsrfToken(),
                    Accept: 'application/json',
                },
                body: formData,
            });

            if (response.ok) {
                const data = await response.json().catch(() => ({}));
                form.reset();
                await fetchRealtimeTimeline({ skipLeaderPanelIfFocused: false });
                state.showToast(data.message || '管理者（本部）へ送信しました。');
            } else {
                const err = await response.json().catch(() => ({}));
                state.showToast(err.message || '申請の送信に失敗しました。入力内容をご確認ください。', true);
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalBtnText;
                }
            }
        } catch (err) {
            console.error('Lane request error:', err);
            state.showToast('通信エラーが発生しました。電波の良い場所で再度お試しください。', true);
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalBtnText;
            }
        }
    });
}
