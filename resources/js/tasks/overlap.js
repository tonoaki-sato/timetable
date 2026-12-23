/**
 * YYYY-MM-DD と HH:MM をローカル日時タイムスタンプ（ms）へ変換する
 *
 * @param {string} dateStr
 * @param {string} timeStr
 * @returns {number|null}
 */
export function dateTimeToMs(dateStr, timeStr) {
    if (!dateStr || !timeStr) {
        return null;
    }
    const iso = `${dateStr}T${timeStr}:00`;
    const ms = Date.parse(iso);
    return Number.isNaN(ms) ? null : ms;
}

/**
 * ISO日時文字列（YYYY-MM-DDTHH:MM）をミリ秒タイムスタンプへ変換
 *
 * @param {string} isoStr
 * @returns {number|null}
 */
function isoToMs(isoStr) {
    if (!isoStr || typeof isoStr !== 'string') {
        return null;
    }
    const ms = Date.parse(isoStr.length === 16 ? `${isoStr}:00` : isoStr);
    return Number.isNaN(ms) ? null : ms;
}

/**
 * 既存タスクリストを取得
 *
 * @returns {Array<{id:number, task_group_id:number, section_id:number|null, title:string, start_at:string, end_at:string, date_time_range:string}>}
 */
function readTasksSummary() {
    const workspace = document.getElementById('tasks-workspace');
    if (!workspace || !workspace.dataset.tasksSummary) {
        return [];
    }
    try {
        const parsed = JSON.parse(workspace.dataset.tasksSummary);
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

/**
 * 同一タスクグループ内の日時重複警告を更新する（日跨ぎ対応）
 *
 * @param {HTMLElement} modalEl
 * @param {number|null} excludeTaskId
 */
export function checkAndRenderOverlapWarning(modalEl, excludeTaskId = null) {
    const warningEl = modalEl.querySelector('#task-form-overlap-warning');
    const groupSelect = modalEl.querySelector('#task-form-group-id');
    const startDateInput = modalEl.querySelector('#task-form-start-date');
    const startTimeInput = modalEl.querySelector('#task-form-start-time');
    const endDateInput = modalEl.querySelector('#task-form-end-date');
    const endTimeInput = modalEl.querySelector('#task-form-end-time');

    if (!warningEl || !groupSelect || !startDateInput || !startTimeInput || !endDateInput || !endTimeInput) {
        return;
    }

    const groupId = Number.parseInt(groupSelect.value, 10);
    const startMs = dateTimeToMs(startDateInput.value, startTimeInput.value);
    const endMs = dateTimeToMs(endDateInput.value, endTimeInput.value);

    if (!groupId || startMs === null || endMs === null || endMs <= startMs) {
        warningEl.classList.add('hidden');
        warningEl.textContent = '';
        return;
    }

    const tasks = readTasksSummary();
    const overlapping = tasks.filter((task) => {
        if (excludeTaskId && task.id === excludeTaskId) {
            return false;
        }
        if (task.task_group_id !== groupId) {
            return false;
        }
        const tStart = isoToMs(task.start_at);
        const tEnd = isoToMs(task.end_at);
        if (tStart === null || tEnd === null) {
            return false;
        }
        return startMs < tEnd && endMs > tStart;
    });

    if (overlapping.length === 0) {
        warningEl.classList.add('hidden');
        warningEl.textContent = '';
        return;
    }

    const labels = overlapping
        .slice(0, 3)
        .map((t) => `「${t.title}」(${t.date_time_range || t.start_at})`)
        .join('、');
    const suffix = overlapping.length > 3 ? ` 他${overlapping.length - 3}件` : '';

    warningEl.textContent = `⚠️ 同じタスクグループに日時が重複するタスクがあります: ${labels}${suffix}（登録自体は可能です）`;
    warningEl.classList.remove('hidden');
}

/**
 * 開始日・開始時刻を変更した際に終了日時を自動調整する
 */
export function ensureEndAfterStart(startDateInput, startTimeInput, endDateInput, endTimeInput) {
    if (startDateInput.value && (!endDateInput.value || endDateInput.value < startDateInput.value)) {
        endDateInput.value = startDateInput.value;
    }

    const startMs = dateTimeToMs(startDateInput.value, startTimeInput.value);
    const endMs = dateTimeToMs(endDateInput.value, endTimeInput.value);
    if (startMs === null) {
        return;
    }

    if (endMs === null || endMs <= startMs) {
        const nextDate = new Date(startMs + 60 * 60 * 1000);
        const y = nextDate.getFullYear();
        const mo = String(nextDate.getMonth() + 1).padStart(2, '0');
        const d = String(nextDate.getDate()).padStart(2, '0');
        const h = String(nextDate.getHours()).padStart(2, '0');
        const mi = String(nextDate.getMinutes()).padStart(2, '0');
        endDateInput.value = `${y}-${mo}-${d}`;
        endTimeInput.value = `${h}:${mi}`;
    }
}
