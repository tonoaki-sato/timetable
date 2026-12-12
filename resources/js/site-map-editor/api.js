import { requestJsonResult } from '../utils/api.js';
import { confirmDialog } from '../utils/ui.js';
import { setSaveStatus, showToast } from './context.js';
import { renderHygieneCirclesAndCheck } from './hygiene.js';
import { findPlacementNodeElement } from './svg-renderer.js';

/**
 * 配置オブジェクト CRUD・一括更新・全クリア・白地図切替 API 通信層
 */
export function createPlacementApi(ctx, deps) {
    const { storeUrl, bulkUrl, clearUrl, baseMapUpdateUrl } = ctx.config;

    async function apiCreatePlacement(payload, recordHistory = false) {
        setSaveStatus(ctx, 'saving');
        try {
            const { ok, data, message } = await requestJsonResult(storeUrl, {
                method: 'POST',
                body: payload,
            });
            if (!ok) throw new Error(message || '配置の作成に失敗しました');
            if (data.success && data.placement) {
                ctx.state.placements.push(data.placement);
                deps.renderer.renderPlacementNode(data.placement);
                deps.inspector.setSingleSelection(data.placement.id);
                renderHygieneCirclesAndCheck(ctx);
                deps.inspector.syncSidebarMasters();
                if (recordHistory) deps.history.pushHistory({ type: 'create', created: { ...data.placement } });
                setSaveStatus(ctx, 'saved');
                return data.placement;
            }
        } catch (err) {
            console.error(err);
            setSaveStatus(ctx, 'error');
            showToast(ctx, err.message || '配置の作成に失敗しました');
        }
        return null;
    }

    async function applySingleUpdate(placement, patch, recordHistory = true, beforeOverride = null) {
        const before = beforeOverride || [
            {
                id: placement.id,
                shape: placement.shape,
                label_override: placement.label_override,
                font_size: placement.font_size,
                pos_x: placement.pos_x,
                pos_y: placement.pos_y,
                width: placement.width,
                height: placement.height,
                rotation: placement.rotation,
                is_rotation_locked: placement.is_rotation_locked,
                show_hygiene_circle: placement.show_hygiene_circle,
                arc_start_angle: placement.arc_start_angle,
                arc_end_angle: placement.arc_end_angle,
            },
        ];

        Object.assign(placement, patch);
        deps.renderer.renderPlacementNode(placement);
        renderHygieneCirclesAndCheck(ctx);
        deps.inspector.updateInspector();

        setSaveStatus(ctx, 'saving');
        try {
            const { ok, data, message } = await requestJsonResult(`${storeUrl}/${placement.id}`, {
                method: 'PUT',
                body: patch,
            });
            if (!ok) throw new Error(message || '更新に失敗しました');
            if (data.placement) {
                Object.assign(placement, data.placement);
            }
            if (recordHistory) {
                const after = [
                    {
                        id: placement.id,
                        shape: placement.shape,
                        label_override: placement.label_override,
                        font_size: placement.font_size,
                        pos_x: placement.pos_x,
                        pos_y: placement.pos_y,
                        width: placement.width,
                        height: placement.height,
                        rotation: placement.rotation,
                        is_rotation_locked: placement.is_rotation_locked,
                        show_hygiene_circle: placement.show_hygiene_circle,
                        arc_start_angle: placement.arc_start_angle,
                        arc_end_angle: placement.arc_end_angle,
                    },
                ];
                deps.history.pushHistory({ type: 'update', before, after });
            }
            deps.renderer.renderPlacementNode(placement);
            renderHygieneCirclesAndCheck(ctx);
            deps.inspector.updateInspector();
            deps.inspector.syncSidebarMasters();
            setSaveStatus(ctx, 'saved');
        } catch (err) {
            console.error(err);
            setSaveStatus(ctx, 'error');
            showToast(ctx, err.message || '配置の更新に失敗しました');
        }
    }

    async function apiBulkUpdate(items, recordHistory = false, beforeSnapshot = null) {
        if (!items || items.length === 0) return;
        setSaveStatus(ctx, 'saving');
        try {
            const { ok, data, message } = await requestJsonResult(bulkUrl, {
                method: 'PUT',
                body: { items },
            });
            if (!ok) throw new Error(message || '一括更新に失敗しました');
            if (data.success && Array.isArray(data.placements)) {
                const updatedById = new Map(data.placements.map((p) => [p.id, p]));
                ctx.state.placements = ctx.state.placements.map((existing) => updatedById.get(existing.id) || existing);
                deps.renderer.renderAllPlacements();
                if (recordHistory && beforeSnapshot) {
                    deps.history.pushHistory({ type: 'update', before: beforeSnapshot, after: items });
                }
            }
            setSaveStatus(ctx, 'saved');
        } catch (err) {
            console.error(err);
            setSaveStatus(ctx, 'error');
        }
    }

    async function apiDeletePlacement(id, recordHistory = true, refreshUi = true) {
        const target = ctx.state.placements.find((p) => p.id === id);
        if (!target) return;
        const snapshot = { ...target };

        setSaveStatus(ctx, 'saving');
        try {
            const { ok, message } = await requestJsonResult(`${storeUrl}/${id}`, {
                method: 'DELETE',
            });
            if (!ok) throw new Error(message || '配置解除に失敗しました');

            ctx.state.placements = ctx.state.placements.filter((p) => p.id !== id);
            ctx.state.selectedIds.delete(id);
            const node = findPlacementNodeElement(ctx, id);
            if (node) node.remove();

            if (refreshUi) {
                renderHygieneCirclesAndCheck(ctx);
                deps.inspector.updateInspector();
                deps.inspector.syncSidebarMasters();
            }
            if (recordHistory) {
                deps.history.pushHistory({ type: 'delete', snapshot });
                showToast(ctx, `「${snapshot.display_text || 'オブジェクト'}」の配置を解除しました`, deps.history.performUndo);
            }
            setSaveStatus(ctx, 'saved');
        } catch (err) {
            console.error(err);
            setSaveStatus(ctx, 'error');
        }
    }

    async function deleteSelectedPlacements() {
        const ids = [...ctx.state.selectedIds];
        if (ids.length === 0) return;

        await Promise.all(ids.map((id) => apiDeletePlacement(id, true, false)));
        renderHygieneCirclesAndCheck(ctx);
        deps.inspector.updateInspector();
        deps.inspector.syncSidebarMasters();
    }

    function bindBaseMapAndClearActions() {
        const { btnClearAllPlacements, selectTimetableBaseMap } = ctx.dom;

        if (selectTimetableBaseMap && baseMapUpdateUrl) {
            selectTimetableBaseMap.addEventListener('change', async () => {
                const newId = selectTimetableBaseMap.value;
                const prevId = selectTimetableBaseMap.dataset.currentBaseMapId;
                if (!newId || newId === prevId) return;

                const selectedLabel = selectTimetableBaseMap.options[selectTimetableBaseMap.selectedIndex]?.textContent?.trim() || '選択した白地図';
                const okConfirm = await confirmDialog(
                    `使用する白地図を「${selectedLabel}」に切り替えますか？\n切り替え後は図面エディタを再読み込みします。`,
                    { variant: 'primary', icon: '🗺️', title: '使用白地図の切り替え', confirmText: '切り替える' },
                );
                if (!okConfirm) {
                    selectTimetableBaseMap.value = prevId;
                    return;
                }

                setSaveStatus(ctx, 'saving');
                try {
                    const { ok, data, message } = await requestJsonResult(baseMapUpdateUrl, {
                        method: 'PATCH',
                        body: { site_base_map_id: parseInt(newId, 10) },
                    });
                    if (!ok || !data.success) {
                        showToast(ctx, message || '白地図の切り替えに失敗しました');
                        selectTimetableBaseMap.value = prevId;
                        setSaveStatus(ctx, 'error');
                        return;
                    }
                    window.location.reload();
                } catch (err) {
                    console.error('Failed to switch base map:', err);
                    showToast(ctx, '通信エラーが発生しました');
                    selectTimetableBaseMap.value = prevId;
                    setSaveStatus(ctx, 'error');
                }
            });
        }

        if (btnClearAllPlacements) {
            btnClearAllPlacements.addEventListener('click', async () => {
                if (ctx.state.placements.length === 0) {
                    showToast(ctx, '配置オブジェクトはありません');
                    return;
                }
                if (
                    !(await confirmDialog(
                        `現在の白地図に配置中のオブジェクト（${ctx.state.placements.length}件）をすべて配置解除しますか？（マスター台帳のデータ自体は削除されません）`,
                        { variant: 'danger', title: '全配置解除の確認', confirmText: 'すべて解除する' },
                    ))
                ) {
                    return;
                }
                setSaveStatus(ctx, 'saving');
                try {
                    const { ok, data, message } = await requestJsonResult(clearUrl, { method: 'POST' });
                    if (!ok) throw new Error(message || '全解除に失敗しました');
                    if (data.success) {
                        ctx.state.placements = [];
                        ctx.state.selectedIds.clear();
                        ctx.state.undoStack = [];
                        ctx.state.redoStack = [];
                        ctx.state.inspLabelBefore = null;
                        deps.renderer.renderAllPlacements();
                        showToast(ctx, '白地図上の配置をすべて解除しました');
                    }
                    setSaveStatus(ctx, 'saved');
                } catch (err) {
                    console.error(err);
                    setSaveStatus(ctx, 'error');
                }
            });
        }
    }

    return {
        apiCreatePlacement,
        applySingleUpdate,
        apiBulkUpdate,
        apiDeletePlacement,
        deleteSelectedPlacements,
        bindBaseMapAndClearActions,
    };
}
