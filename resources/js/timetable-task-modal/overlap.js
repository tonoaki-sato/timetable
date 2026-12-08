/**
 * 時刻文字列（HH:MM）を分単位の整数へ変換する
 *
 * @param {string} timeStr
 * @returns {number|null}
 */
export function timeToMinutes(timeStr) {
    if (!timeStr || typeof timeStr !== 'string') {
        return null;
    }
    const parts = timeStr.split(':');
    if (parts.length < 2) {
        return null;
    }
    const h = Number.parseInt(parts[0], 10);
    const m = Number.parseInt(parts[1], 10);
    if (Number.isNaN(h) || Number.isNaN(m)) {
        return null;
    }
    return h * 60 + m;
}

/**
 * 既存のタスク時刻リストを取得する
 *
 * @returns {Array<{id:number, timetable_lane_id:number, title:string, start_time:string, end_time:string}>}
 */
function readTasksSummary() {
    const workspace = document.getElementById('timetable-tasks-workspace');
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
 * 同一担当班・時間帯の重複警告を更新する
 *
 * @param {HTMLElement} modalEl
 * @param {number|null} excludeTaskId
 */
export function checkAndRenderOverlapWarning(modalEl, excludeTaskId = null) {
    const warningEl = modalEl.querySelector('#task-form-overlap-warning');
    const laneSelect = modalEl.querySelector('#task-form-lane-id');
    const startInput = modalEl.querySelector('#task-form-start-time');
    const endInput = modalEl.querySelector('#task-form-end-time');

    if (!warningEl || !laneSelect || !startInput || !endInput) {
        return;
    }

    const laneId = Number.parseInt(laneSelect.value, 10);
    const startMin = timeToMinutes(startInput.value);
    const endMin = timeToMinutes(endInput.value);

    if (!laneId || startMin === null || endMin === null || endMin <= startMin) {
        warningEl.classList.add('hidden');
        warningEl.textContent = '';
        return;
    }

    const tasks = readTasksSummary();
    const overlapping = tasks.filter((task) => {
        if (excludeTaskId && task.id === excludeTaskId) {
            return false;
        }
        if (task.timetable_lane_id !== laneId) {
            return false;
        }
        const tStart = timeToMinutes(task.start_time);
        const tEnd = timeToMinutes(task.end_time);
        if (tStart === null || tEnd === null) {
            return false;
        }
        return startMin < tEnd && endMin > tStart;
    });

    if (overlapping.length === 0) {
        warningEl.classList.add('hidden');
        warningEl.textContent = '';
        return;
    }

    const titles = overlapping
        .slice(0, 3)
        .map((t) => `「${t.title}」(${t.start_time}〜${t.end_time})`)
        .join('、');
    const suffix = overlapping.length > 3 ? ` 他${overlapping.length - 3}件` : '';

    warningEl.textContent = `⚠️ 同じ担当班に時間帯が重複するタスクがあります: ${titles}${suffix}（登録自体は可能です）`;
    warningEl.classList.remove('hidden');
}

/**
 * 開始時刻を変更した際、終了時刻が逆転していたら自動調整する
 *
 * @param {HTMLInputElement} startInput
 * @param {HTMLInputElement} endInput
 */
export function ensureEndAfterStart(startInput, endInput) {
    const s = timeToMinutes(startInput.value);
    const e = timeToMinutes(endInput.value);
    if (s === null) {
        return;
    }
    if (e === null || e <= s) {
        const nextMin = Math.min(s + 60, 23 * 60 + 59);
        const h = String(Math.floor(nextMin / 60)).padStart(2, '0');
        const m = String(nextMin % 60).padStart(2, '0');
        endInput.value = `${h}:${m}`;
    }
}
