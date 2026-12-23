/**
 * 搬入・搬出経路図 Undo / Redo ヒストリー管理（最大30手）
 */
const MAX_HISTORY = 30;

export function createLogisticsHistory(ctx, deps) {
    function syncButtons() {
        if (ctx.dom.btnUndo) {
            ctx.dom.btnUndo.disabled = ctx.state.undoStack.length === 0;
        }
        if (ctx.dom.btnRedo) {
            ctx.dom.btnRedo.disabled = ctx.state.redoStack.length === 0;
        }
    }

    function pushHistory(action) {
        if (ctx.state.isApplyingHistory) return;
        ctx.state.undoStack.push(action);
        if (ctx.state.undoStack.length > MAX_HISTORY) {
            ctx.state.undoStack.shift();
        }
        ctx.state.redoStack = [];
        syncButtons();
    }

    function routeSnapshot(route) {
        return {
            id: route.id,
            step_number: route.step_number,
            day_phase: route.day_phase,
            start_time: route.start_time ?? null,
            end_time: route.end_time ?? null,
            timing_note: route.timing_note ?? null,
            operator_label: route.operator_label ?? null,
            direction: route.direction,
            title: route.title,
            from_point_id: route.from_point_id ?? null,
            to_point_id: route.to_point_id ?? null,
            color_hex: route.color_hex,
            stroke_style: route.stroke_style,
            stroke_width: parseFloat(route.stroke_width) || 2.4,
            waypoints: Array.isArray(route.waypoints) ? route.waypoints.map((w) => ({ x: w.x, y: w.y })) : [],
            label_pos_x: route.label_pos_x ?? null,
            label_pos_y: route.label_pos_y ?? null,
            notes: route.notes ?? null,
            equipments: Array.isArray(route.equipments)
                ? route.equipments.map((eq) => ({
                      equipment_id: Number(eq.equipment_id),
                      quantity: Number(eq.quantity),
                      notes: eq.notes ?? null,
                  }))
                : [],
        };
    }

    function pointSnapshot(point) {
        return {
            id: point.id,
            location_id: point.location_id ?? null,
            point_type: point.point_type,
            label: point.label,
            pos_x: parseFloat(point.pos_x) || 0,
            pos_y: parseFloat(point.pos_y) || 0,
            color_hex: point.color_hex ?? null,
            notes: point.notes ?? null,
            display_order: point.display_order ?? 10,
        };
    }

    function calloutSnapshot(callout) {
        return {
            id: callout.id,
            target_route_id: callout.target_route_id ?? null,
            target_point_id: callout.target_point_id ?? null,
            show_leader: callout.show_leader !== false,
            anchor_x: parseFloat(callout.anchor_x) || 0,
            anchor_y: parseFloat(callout.anchor_y) || 0,
            box_x: parseFloat(callout.box_x) || 0,
            box_y: parseFloat(callout.box_y) || 0,
            box_width: parseFloat(callout.box_width) || 80,
            box_height: parseFloat(callout.box_height) || 28,
            title: callout.title ?? null,
            body: callout.body ?? '',
            color_theme: callout.color_theme || 'amber',
            font_size: callout.font_size ?? null,
        };
    }

    async function applyAction(action, isUndo) {
        ctx.state.isApplyingHistory = true;
        try {
            if (action.type === 'create_route') {
                if (isUndo) {
                    const targetId = action.restoredId || action.snapshot.id;
                    await deps.api.deleteRoute(targetId, false);
                } else {
                    const created = await deps.api.createRoute(action.snapshot, false);
                    if (created) {
                        action.restoredId = created.id;
                        if (action.snapshot.equipments?.length) {
                            await deps.api.syncRouteEquipments(created.id, action.snapshot.equipments, false);
                        }
                    }
                }
            } else if (action.type === 'delete_route') {
                if (isUndo) {
                    const created = await deps.api.createRoute(action.snapshot, false);
                    if (created) {
                        action.restoredId = created.id;
                        if (action.snapshot.equipments?.length) {
                            await deps.api.syncRouteEquipments(created.id, action.snapshot.equipments, false);
                        }
                    }
                } else {
                    const targetId = action.restoredId || action.snapshot.id;
                    await deps.api.deleteRoute(targetId, false);
                }
            } else if (action.type === 'update_route') {
                const route = ctx.state.routes.find((r) => r.id === action.id);
                if (route) {
                    await deps.api.updateRoute(route, isUndo ? action.before : action.after, false);
                }
            } else if (action.type === 'sync_route_equipments') {
                await deps.api.syncRouteEquipments(action.routeId, isUndo ? action.before : action.after, false);
            } else if (action.type === 'reorder_routes') {
                await deps.api.reorderRoutes(isUndo ? action.before : action.after, false);
            } else if (action.type === 'create_point') {
                if (isUndo) {
                    const targetId = action.restoredId || action.snapshot.id;
                    await deps.api.deletePoint(targetId, false);
                } else {
                    const created = await deps.api.createPoint(action.snapshot, false);
                    if (created) action.restoredId = created.id;
                }
            } else if (action.type === 'delete_point') {
                if (isUndo) {
                    const created = await deps.api.createPoint(action.snapshot, false);
                    if (created) action.restoredId = created.id;
                } else {
                    const targetId = action.restoredId || action.snapshot.id;
                    await deps.api.deletePoint(targetId, false);
                }
            } else if (action.type === 'update_point') {
                const point = ctx.state.points.find((p) => p.id === action.id);
                if (point) {
                    await deps.api.updatePoint(point, isUndo ? action.before : action.after, false);
                }
            } else if (action.type === 'create_callout') {
                if (isUndo) {
                    const targetId = action.restoredId || action.snapshot.id;
                    await deps.api.deleteCallout(targetId, false);
                } else {
                    const created = await deps.api.createCallout(action.snapshot, false);
                    if (created) action.restoredId = created.id;
                }
            } else if (action.type === 'delete_callout') {
                if (isUndo) {
                    const created = await deps.api.createCallout(action.snapshot, false);
                    if (created) action.restoredId = created.id;
                } else {
                    const targetId = action.restoredId || action.snapshot.id;
                    await deps.api.deleteCallout(targetId, false);
                }
            } else if (action.type === 'update_callout') {
                const callout = ctx.state.callouts.find((c) => c.id === action.id);
                if (callout) {
                    await deps.api.updateCallout(callout, isUndo ? action.before : action.after, false);
                }
            }
        } finally {
            ctx.state.isApplyingHistory = false;
            syncButtons();
        }
    }

    async function undo() {
        const action = ctx.state.undoStack.pop();
        if (!action) return;
        ctx.state.redoStack.push(action);
        syncButtons();
        await applyAction(action, true);
    }

    async function redo() {
        const action = ctx.state.redoStack.pop();
        if (!action) return;
        ctx.state.undoStack.push(action);
        syncButtons();
        await applyAction(action, false);
    }

    function clear() {
        ctx.state.undoStack = [];
        ctx.state.redoStack = [];
        syncButtons();
    }

    return {
        pushHistory,
        routeSnapshot,
        pointSnapshot,
        calloutSnapshot,
        undo,
        redo,
        clear,
        syncButtons,
    };
}
