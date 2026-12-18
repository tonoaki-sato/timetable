import { requestJsonResult } from '../../../utils/api.js';
import { confirmDialog } from '../../../utils/ui.js';
import { itemKey, setSaveStatus, showToast } from './context.js';
import { renderHygieneCirclesAndCheck } from './hygiene.js';
import { findCalloutNodeElement, findPlacementNodeElement } from './svg-renderer.js';

/**
 * 配置オブジェクト・吹き出し CRUD・一括更新・全クリア API 通信層
 */
export function createPlacementApi(ctx, deps) {
    const { storeUrl, bulkUrl, clearUrl, placementBaseUrl, calloutsStoreUrl, calloutsBaseUrl } = ctx.config;

    function syncCalloutsFromResponse(callouts) {
        if (!Array.isArray(callouts)) return;
        ctx.state.callouts = callouts;
        callouts.forEach((c) => deps.renderer.renderCalloutNode(c));
        deps.inspector.syncSidebarCallouts?.();
    }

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
                deps.inspector.setSingleSelection('placement', data.placement.id);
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
        const prevColorTheme = placement.color_theme;
        const before = beforeOverride || [
            {
                id: placement.id,
                code: placement.code ?? null,
                shape: placement.shape,
                color_override: placement.color_override ?? null,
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
        if ('color_override' in patch) {
            placement.color_theme = patch.color_override || placement.default_color_theme || 'black';
        }
        deps.renderer.renderPlacementNode(placement);
        renderHygieneCirclesAndCheck(ctx);
        deps.inspector.updateInspector();

        setSaveStatus(ctx, 'saving');
        try {
            const { ok, data, message } = await requestJsonResult(`${placementBaseUrl}/${placement.id}`, {
                method: 'PUT',
                body: patch,
            });
            if (!ok) throw new Error(message || '更新に失敗しました');
            if (data.placement) {
                Object.assign(placement, data.placement);
            }
            if (Array.isArray(data.callouts)) {
                syncCalloutsFromResponse(data.callouts);
            }
            if (recordHistory) {
                const after = [
                    {
                        id: placement.id,
                        code: placement.code ?? null,
                        shape: placement.shape,
                        color_override: placement.color_override ?? null,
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
            if (before[0]) {
                Object.assign(placement, before[0]);
                placement.color_theme = prevColorTheme;
                deps.renderer.renderPlacementNode(placement);
                renderHygieneCirclesAndCheck(ctx);
                deps.inspector.updateInspector();
                deps.inspector.syncSidebarMasters();
            }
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
            }
            if (data.success && Array.isArray(data.callouts)) {
                syncCalloutsFromResponse(data.callouts);
            }
            if (data.success && recordHistory && beforeSnapshot) {
                deps.history.pushHistory({ type: 'update', before: beforeSnapshot, after: items });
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
            const { ok, message } = await requestJsonResult(`${placementBaseUrl}/${id}`, {
                method: 'DELETE',
            });
            if (!ok) throw new Error(message || '配置解除に失敗しました');

            ctx.state.placements = ctx.state.placements.filter((p) => p.id !== id);
            ctx.state.selectedItems.delete(itemKey('placement', id));
            const node = findPlacementNodeElement(ctx, id);
            if (node) node.remove();

            // 対象配置を削除した場合、紐づいていた吹き出しはDB側で nullOnDelete されるため同期
            ctx.state.callouts.forEach((c) => {
                if (c.target_placement_id === id) {
                    c.target_placement_id = null;
                    deps.renderer.renderCalloutNode(c);
                }
            });

            if (refreshUi) {
                renderHygieneCirclesAndCheck(ctx);
                deps.inspector.updateInspector();
                deps.inspector.syncSidebarMasters();
                deps.inspector.syncSidebarCallouts?.();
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

    async function apiCreateCallout(payload, recordHistory = true) {
        if (!calloutsStoreUrl) return null;
        setSaveStatus(ctx, 'saving');
        try {
            const { ok, data, message } = await requestJsonResult(calloutsStoreUrl, {
                method: 'POST',
                body: payload,
            });
            if (!ok) throw new Error(message || '吹き出し・メモの作成に失敗しました');
            if (data.success && data.callout) {
                ctx.state.callouts.push(data.callout);
                deps.renderer.renderCalloutNode(data.callout);
                deps.inspector.setSingleSelection('callout', data.callout.id);
                deps.inspector.syncSidebarCallouts?.();
                if (recordHistory) {
                    deps.history.pushHistory({ type: 'create_callout', created: { ...data.callout } });
                }
                setSaveStatus(ctx, 'saved');
                return data.callout;
            }
        } catch (err) {
            console.error(err);
            setSaveStatus(ctx, 'error');
            showToast(ctx, err.message || '吹き出し・メモの作成に失敗しました');
        }
        return null;
    }

    async function applyCalloutUpdate(callout, patch, recordHistory = true, beforeOverride = null) {
        const before = beforeOverride || {
            target_placement_id: callout.target_placement_id ?? null,
            show_leader: callout.show_leader !== false,
            anchor_x: callout.anchor_x,
            anchor_y: callout.anchor_y,
            box_x: callout.box_x,
            box_y: callout.box_y,
            box_width: callout.box_width,
            box_height: callout.box_height,
            title: callout.title,
            body: callout.body,
            color_theme: callout.color_theme,
            font_size: callout.font_size,
        };

        Object.assign(callout, patch);
        if (patch.show_leader === false) {
            callout.target_placement_id = null;
        }
        deps.renderer.renderCalloutNode(callout);
        deps.inspector.updateInspector();
        deps.inspector.syncSidebarCallouts?.();

        setSaveStatus(ctx, 'saving');
        try {
            const { ok, data, message } = await requestJsonResult(`${calloutsBaseUrl}/${callout.id}`, {
                method: 'PUT',
                body: patch,
            });
            if (!ok) throw new Error(message || '吹き出しの更新に失敗しました');
            if (data.callout) {
                Object.assign(callout, data.callout);
            }
            if (recordHistory) {
                deps.history.pushHistory({
                    type: 'update_callout',
                    id: callout.id,
                    before,
                    after: {
                        target_placement_id: callout.target_placement_id ?? null,
                        show_leader: callout.show_leader !== false,
                        anchor_x: callout.anchor_x,
                        anchor_y: callout.anchor_y,
                        box_x: callout.box_x,
                        box_y: callout.box_y,
                        box_width: callout.box_width,
                        box_height: callout.box_height,
                        title: callout.title,
                        body: callout.body,
                        color_theme: callout.color_theme,
                        font_size: callout.font_size,
                    },
                });
            }
            deps.renderer.renderCalloutNode(callout);
            deps.inspector.updateInspector();
            deps.inspector.syncSidebarCallouts?.();
            setSaveStatus(ctx, 'saved');
            return callout;
        } catch (err) {
            console.error(err);
            Object.assign(callout, before);
            deps.renderer.renderCalloutNode(callout);
            deps.inspector.updateInspector();
            deps.inspector.syncSidebarCallouts?.();
            setSaveStatus(ctx, 'error');
            showToast(ctx, err.message || '吹き出しの更新に失敗しました');
            return null;
        }
    }

    async function apiDeleteCallout(id, recordHistory = true, refreshUi = true) {
        const target = ctx.state.callouts.find((c) => c.id === id);
        if (!target) return;
        const snapshot = { ...target };

        setSaveStatus(ctx, 'saving');
        try {
            const { ok, message } = await requestJsonResult(`${calloutsBaseUrl}/${id}`, {
                method: 'DELETE',
            });
            if (!ok) throw new Error(message || '吹き出しの削除に失敗しました');

            ctx.state.callouts = ctx.state.callouts.filter((c) => c.id !== id);
            ctx.state.selectedItems.delete(itemKey('callout', id));
            const node = findCalloutNodeElement(ctx, id);
            if (node) node.remove();

            if (refreshUi) {
                deps.inspector.updateInspector();
                deps.inspector.syncSidebarCallouts?.();
            }
            if (recordHistory) {
                deps.history.pushHistory({ type: 'delete_callout', snapshot });
                showToast(ctx, `「${snapshot.title || '吹き出し・メモ'}」を削除しました`, deps.history.performUndo);
            }
            setSaveStatus(ctx, 'saved');
        } catch (err) {
            console.error(err);
            setSaveStatus(ctx, 'error');
        }
    }

    async function deleteSelectedItems() {
        const items = [...ctx.state.selectedItems.values()];
        if (items.length === 0) return;

        const placementIds = items.filter((it) => it.kind === 'placement').map((it) => it.id);
        const calloutIds = items.filter((it) => it.kind === 'callout').map((it) => it.id);

        await Promise.all([
            ...placementIds.map((id) => apiDeletePlacement(id, true, false)),
            ...calloutIds.map((id) => apiDeleteCallout(id, true, false)),
        ]);

        renderHygieneCirclesAndCheck(ctx);
        deps.inspector.updateInspector();
        deps.inspector.syncSidebarMasters();
        deps.inspector.syncSidebarCallouts?.();
    }

    function bindBaseMapAndClearActions() {
        const { btnClearAllPlacements } = ctx.dom;

        if (btnClearAllPlacements && clearUrl) {
            btnClearAllPlacements.addEventListener('click', async () => {
                if (ctx.state.placements.length === 0 && ctx.state.callouts.length === 0) {
                    showToast(ctx, '配置オブジェクト・吹き出しはありません');
                    return;
                }
                if (
                    !(await confirmDialog(
                        `現在の白地図に配置中のオブジェクト（${ctx.state.placements.length}件）と吹き出し・メモ（${ctx.state.callouts.length}件）をすべて解除・削除しますか？（マスター台帳のデータ自体は削除されません）`,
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
                        ctx.state.callouts = [];
                        ctx.state.selectedItems.clear();
                        ctx.state.undoStack = [];
                        ctx.state.redoStack = [];
                        ctx.state.inspLabelBefore = null;
                        deps.renderer.renderAllPlacements();
                        showToast(ctx, '白地図上の配置と吹き出し・メモをすべて解除しました');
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
        apiCreateCallout,
        applyCalloutUpdate,
        apiDeleteCallout,
        deleteSelectedItems,
        bindBaseMapAndClearActions,
    };
}
