import { requestJson, requestJsonResult } from '../utils/api.js';

/**
 * 人員配置モーダル・ワークスペース共通 API クライアント
 */

/**
 * タスク詳細および優先順位付き候補スタッフ一覧を取得する
 *
 * @param {number|string} taskId
 * @returns {Promise<object>}
 */
export async function fetchAssignModalData(taskId) {
    return requestJson(`/timetable-tasks/${taskId}/assign-modal-data`, { method: 'GET' });
}

/**
 * 選択スタッフを一括配置する
 *
 * @param {number|string} taskId
 * @param {{ staffIds: number[], roleDescription?: string, force?: boolean }} options
 * @returns {Promise<{ ok: boolean, status: number, hasConflict: boolean, message: string, data: object }>}
 */
export async function bulkAssignStaff(taskId, { staffIds, roleDescription = '', force = false }) {
    const res = await requestJsonResult(`/timetable-tasks/${taskId}/assign-bulk`, {
        method: 'POST',
        body: {
            staff_ids: staffIds,
            role_description: roleDescription,
            force: force ? 1 : 0,
        },
    });
    return {
        ...res,
        hasConflict: Boolean(res.data?.has_conflict),
    };
}

/**
 * 担当班の空きメンバーから不足分を自動配置する
 *
 * @param {number|string} taskId
 * @returns {Promise<{ ok: boolean, status: number, message: string, data: object }>}
 */
export async function assignLanePool(taskId) {
    return requestJsonResult(`/timetable-tasks/${taskId}/assign-lane-pool`, {
        method: 'POST',
    });
}

/**
 * タスクから指定スタッフの配置を解除する
 *
 * @param {number|string} taskId
 * @param {number|string} staffId
 * @returns {Promise<{ ok: boolean, status: number, message: string, data: object }>}
 */
export async function removeAssignedStaff(taskId, staffId) {
    return requestJsonResult(`/timetable-tasks/${taskId}/staff/${staffId}`, {
        method: 'DELETE',
    });
}

/**
 * 配置済みスタッフの出欠・稼働ステータスを更新する
 *
 * @param {number|string} taskId
 * @param {number|string} assignmentId
 * @param {string} attendanceStatus
 * @returns {Promise<{ ok: boolean, status: number, message: string, data: object }>}
 */
export async function updateAssignmentAttendance(taskId, assignmentId, attendanceStatus) {
    return requestJsonResult(`/timetable-tasks/${taskId}/assignments/${assignmentId}`, {
        method: 'PATCH',
        body: { attendance_status: attendanceStatus },
    });
}
