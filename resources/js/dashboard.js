/**
 * 本部運行総合ダッシュボード専用スクリプト
 * (CSP完全準拠・Vanilla JS・グローバル変数非公開)
 */

let clockInitialized = false;
let realtimeInitialized = false;
let dashboardTimeOffset = 0;

document.addEventListener('DOMContentLoaded', () => {
    initRealtimeClock();
    initDashboardRealtime();
});

/**
 * ダッシュボードの現在日時リアルタイム時計
 */
function initRealtimeClock() {
    const clockElement = document.getElementById('realtime-clock');
    if (!clockElement || clockInitialized) return;
    clockInitialized = true;

    const serverTimeMs = parseInt(clockElement.dataset.serverTime, 10);
    const clientTimeMs = Date.now();
    dashboardTimeOffset = Number.isNaN(serverTimeMs) ? 0 : serverTimeMs - clientTimeMs;
    const dayNames = ['日', '月', '火', '水', '木', '金', '土'];

    function updateClock() {
        const now = new Date(Date.now() + dashboardTimeOffset);
        const month = now.getMonth() + 1;
        const date = now.getDate();
        const day = dayNames[now.getDay()];
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');

        clockElement.textContent = `${month}月${date}日 (${day}) ${hours}:${minutes}:${seconds}`;
    }

    updateClock();
    setInterval(updateClock, 1000);
}

/**
 * ダッシュボードのサーバー時刻・ライブメトリクス同期（当日モード対応）
 */
function initDashboardRealtime() {
    const rootEl = document.getElementById('dashboard-realtime-root');
    if (!rootEl || realtimeInitialized) return;
    realtimeInitialized = true;

    const realtimeUrl = rootEl.dataset.realtimeUrl;
    if (!realtimeUrl) return;

    const statusTextEl = document.getElementById('dashboard-realtime-status');
    const refreshBtn = document.getElementById('dashboard-manual-refresh');
    const refreshIcon = document.getElementById('dashboard-refresh-icon');

    let isFetching = false;

    const setTextIfPresent = (id, value) => {
        if (value === undefined || value === null) return;
        const el = document.getElementById(id);
        if (el) {
            el.textContent = String(value);
        }
    };

    async function fetchHeartbeat() {
        if (isFetching) return;
        isFetching = true;

        if (refreshIcon) refreshIcon.classList.add('animate-spin');
        if (statusTextEl) statusTextEl.textContent = '同期中...';

        try {
            const response = await fetch(realtimeUrl, {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const data = await response.json();
            if (typeof data.server_time_ms === 'number') {
                dashboardTimeOffset = data.server_time_ms - Date.now();
            }

            setTextIfPresent('ops-pending-requests-count', data.pending_requests_count);
            setTextIfPresent('ops-staff-checkedin-count', data.checked_in_staff_count);
            setTextIfPresent('ops-staff-assigned-count', data.assigned_staff_count);
            setTextIfPresent('ops-now-tasks-count', data.now_tasks_count);
            setTextIfPresent('ops-goza-checkedin-count', data.goza_checked_in_count);
            setTextIfPresent('ops-goza-unpaid-count', data.goza_unpaid_count);
            setTextIfPresent('ops-goza-incidents-count', data.goza_incidents_count);

            if (typeof data.checked_in_staff_count === 'number' && typeof data.assigned_staff_count === 'number') {
                const rate = data.assigned_staff_count > 0
                    ? Math.min(100, Math.round((data.checked_in_staff_count / data.assigned_staff_count) * 100))
                    : 0;
                setTextIfPresent('ops-staff-checkin-rate', rate);
            }

            if (statusTextEl) {
                statusTextEl.textContent = data.updated_at_label ? `${data.updated_at_label} 同期済` : 'オンライン';
            }
        } catch {
            if (statusTextEl) statusTextEl.textContent = '再接続待機中';
        } finally {
            isFetching = false;
            if (refreshIcon) refreshIcon.classList.remove('animate-spin');
        }
    }

    refreshBtn?.addEventListener('click', () => {
        fetchHeartbeat();
    });

    setInterval(fetchHeartbeat, 60000);
}
