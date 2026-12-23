import { apiRequest as shellApiRequest, showEditorToast } from '../../core/shell.js';
import { confirmDialog } from '../../../utils/ui.js';

export function createLogisticsApi(ctx, deps) {
    const { endpoints } = ctx.config;

    function refreshAll() {
        deps.renderer.renderAll();
        deps.inspector.syncLeftLists();
        deps.inspector.updateInspector();
    }

    function applyAffectedRoutes(affectedRoutes) {
        if (!Array.isArray(affectedRoutes)) return;
        affectedRoutes.forEach((updated) => {
            const target = ctx.state.routes.find((r) => r.id === updated.id);
            if (target) {
                Object.assign(target, updated);
            }
        });
    }

    async function createRoute(payload, recordHistory = true) {
        const data = await shellApiRequest(ctx, endpoints.routes_store, 'POST', payload);
        if (data.route) {
            ctx.state.routes.push(data.route);
            ctx.state.routes.sort((a, b) => (a.step_number || 0) - (b.step_number || 0) || a.id - b.id);
            ctx.state.selected = { kind: 'route', id: data.route.id };
            if (recordHistory) {
                deps.history.pushHistory({
                    type: 'create_route',
                    snapshot: deps.history.routeSnapshot(data.route),
                });
            }
            refreshAll();
            return data.route;
        }
        return null;
    }

    async function updateRoute(route, patch, recordHistory = true, beforeOverride = null) {
        const before = beforeOverride || deps.history.routeSnapshot(route);
        Object.assign(route, patch);
        deps.renderer.renderAll();

        const data = await shellApiRequest(ctx, `${endpoints.routes_base}/${route.id}`, 'PUT', patch);
        if (data.route) {
            Object.assign(route, data.route);
        }
        if (recordHistory) {
            const after = {};
            const beforePatch = {};
            Object.keys(patch).forEach((k) => {
                beforePatch[k] = before[k];
                after[k] = route[k] ?? null;
            });
            deps.history.pushHistory({
                type: 'update_route',
                id: route.id,
                before: beforePatch,
                after,
            });
        }
        refreshAll();
        return route;
    }

    async function deleteRoute(routeId, recordHistory = true) {
        const existing = ctx.state.routes.find((r) => r.id === routeId);
        const snapshot = existing ? deps.history.routeSnapshot(existing) : null;

        const data = await shellApiRequest(ctx, `${endpoints.routes_base}/${routeId}`, 'DELETE');
        if (Array.isArray(data.routes)) {
            ctx.state.routes = data.routes;
        } else {
            ctx.state.routes = ctx.state.routes.filter((r) => r.id !== routeId);
        }
        if (Array.isArray(data.callouts)) {
            ctx.state.callouts = data.callouts;
        }
        if (ctx.state.selected?.kind === 'route' && ctx.state.selected.id === routeId) {
            ctx.state.selected = null;
        }
        if (recordHistory && snapshot) {
            deps.history.pushHistory({
                type: 'delete_route',
                snapshot,
            });
        }
        refreshAll();
    }

    async function duplicateRoute(route, reverse = false) {
        if (!route) return null;
        const wps = Array.isArray(route.waypoints) ? route.waypoints.map((w) => ({ x: w.x, y: w.y })) : [];
        if (wps.length < 2) return null;

        let nextWps = wps;
        let nextDirection = route.direction;
        let nextFromId = route.from_point_id ?? null;
        let nextToId = route.to_point_id ?? null;
        let nextColor = route.color_hex || '#2563eb';
        let nextStyle = route.stroke_style || 'solid';
        let nextTitle = `${route.title}（コピー）`;
        let nextPhase = route.day_phase;

        if (reverse) {
            nextWps = [...wps].reverse();
            nextFromId = route.to_point_id ?? null;
            nextToId = route.from_point_id ?? null;
            if (route.direction === 'carry_in') {
                nextDirection = 'carry_out';
                nextColor = '#dc2626';
                nextStyle = 'dashed';
                nextPhase = 'day2_evening';
                nextTitle = route.title.includes('搬入') ? route.title.replace(/搬入/g, '搬出') : `${route.title}（搬出）`;
            } else if (route.direction === 'carry_out') {
                nextDirection = 'carry_in';
                nextColor = '#2563eb';
                nextStyle = 'solid';
                nextPhase = 'day1_morning';
                nextTitle = route.title.includes('搬出') ? route.title.replace(/搬出/g, '搬入') : `${route.title}（搬入）`;
            } else {
                nextTitle = `${route.title}（逆ルート）`;
            }
        } else {
            nextWps = wps.map((w) => ({ x: Math.round((w.x + 8) * 100) / 100, y: Math.round((w.y + 8) * 100) / 100 }));
            nextFromId = null;
            nextToId = null;
        }

        const created = await createRoute({
            day_phase: nextPhase,
            start_time: reverse ? null : route.start_time,
            end_time: reverse ? null : route.end_time,
            timing_note: route.timing_note,
            operator_label: route.operator_label,
            direction: nextDirection,
            title: nextTitle.slice(0, 100),
            from_point_id: nextFromId,
            to_point_id: nextToId,
            color_hex: nextColor,
            stroke_style: nextStyle,
            stroke_width: parseFloat(route.stroke_width) || 2.4,
            waypoints: nextWps,
            notes: route.notes,
        }, false);

        if (created && Array.isArray(route.equipments) && route.equipments.length > 0) {
            await syncRouteEquipments(
                created.id,
                route.equipments.map((eq) => ({
                    equipment_id: Number(eq.equipment_id),
                    quantity: Math.max(1, parseInt(eq.quantity, 10) || 1),
                    notes: eq.notes || null,
                })),
                false,
            );
        }

        if (created) {
            deps.history.pushHistory({
                type: 'create_route',
                snapshot: deps.history.routeSnapshot(created),
            });
            showEditorToast(ctx, reverse ? '逆ルートを複製しました（時間帯・注意点を調整してください）' : '経路を複製しました');
        }
        return created;
    }

    async function reorderRoutes(orderedIds, recordHistory = true) {
        const beforeIds = [...ctx.state.routes]
            .sort((a, b) => (a.step_number || 0) - (b.step_number || 0) || a.id - b.id)
            .map((r) => r.id);

        const data = await shellApiRequest(ctx, endpoints.routes_reorder, 'POST', { ordered_ids: orderedIds });
        if (Array.isArray(data.routes)) {
            ctx.state.routes = data.routes;
        }
        if (recordHistory) {
            deps.history.pushHistory({
                type: 'reorder_routes',
                before: beforeIds,
                after: orderedIds,
            });
        }
        refreshAll();
    }

    async function syncRouteEquipments(routeId, equipments, recordHistory = true) {
        const existing = ctx.state.routes.find((r) => r.id === routeId);
        const before = existing && Array.isArray(existing.equipments)
            ? existing.equipments.map((eq) => ({
                  equipment_id: Number(eq.equipment_id),
                  quantity: Number(eq.quantity),
                  notes: eq.notes ?? null,
              }))
            : [];

        const data = await shellApiRequest(ctx, `${endpoints.routes_base}/${routeId}/equipments`, 'PUT', {
            equipments,
        });
        if (data.route) {
            const target = ctx.state.routes.find((r) => r.id === routeId);
            if (target) Object.assign(target, data.route);
        }
        if (recordHistory) {
            deps.history.pushHistory({
                type: 'sync_route_equipments',
                routeId,
                before,
                after: equipments,
            });
        }
        refreshAll();
        return data.route || null;
    }

    async function createPoint(payload, recordHistory = true) {
        const data = await shellApiRequest(ctx, endpoints.points_store, 'POST', payload);
        if (data.point) {
            ctx.state.points.push(data.point);
            ctx.state.selected = { kind: 'point', id: data.point.id };
            if (recordHistory) {
                deps.history.pushHistory({
                    type: 'create_point',
                    snapshot: deps.history.pointSnapshot(data.point),
                });
            }
            refreshAll();
            return data.point;
        }
        return null;
    }

    async function updatePoint(point, patch, recordHistory = true, beforeOverride = null) {
        const before = beforeOverride || deps.history.pointSnapshot(point);
        Object.assign(point, patch);
        if (patch.pos_x !== undefined || patch.pos_y !== undefined) {
            ctx.state.callouts.forEach((c) => {
                if (c.target_point_id === point.id && c.show_leader !== false) {
                    c.anchor_x = point.pos_x;
                    c.anchor_y = point.pos_y;
                }
            });
        }
        deps.renderer.renderAll();

        const data = await shellApiRequest(ctx, `${endpoints.points_base}/${point.id}`, 'PUT', patch);
        if (data.point) Object.assign(point, data.point);
        applyAffectedRoutes(data.affected_routes);

        if (recordHistory) {
            const after = {};
            const beforePatch = {};
            Object.keys(patch).forEach((k) => {
                beforePatch[k] = before[k];
                after[k] = point[k] ?? null;
            });
            deps.history.pushHistory({
                type: 'update_point',
                id: point.id,
                before: beforePatch,
                after,
            });
        }
        refreshAll();
        return point;
    }

    async function deletePoint(pointId, recordHistory = true) {
        const existing = ctx.state.points.find((p) => p.id === pointId);
        const snapshot = existing ? deps.history.pointSnapshot(existing) : null;

        await shellApiRequest(ctx, `${endpoints.points_base}/${pointId}`, 'DELETE');
        ctx.state.points = ctx.state.points.filter((p) => p.id !== pointId);
        ctx.state.routes.forEach((r) => {
            if (r.from_point_id === pointId) r.from_point_id = null;
            if (r.to_point_id === pointId) r.to_point_id = null;
        });
        if (ctx.state.selected?.kind === 'point' && ctx.state.selected.id === pointId) {
            ctx.state.selected = null;
        }
        if (recordHistory && snapshot) {
            deps.history.pushHistory({
                type: 'delete_point',
                snapshot,
            });
        }
        refreshAll();
    }

    async function createCallout(payload, recordHistory = true) {
        const data = await shellApiRequest(ctx, endpoints.callouts_store, 'POST', payload);
        if (data.callout) {
            ctx.state.callouts.push(data.callout);
            ctx.state.selected = { kind: 'callout', id: data.callout.id };
            if (recordHistory) {
                deps.history.pushHistory({
                    type: 'create_callout',
                    snapshot: deps.history.calloutSnapshot(data.callout),
                });
            }
            refreshAll();
            return data.callout;
        }
        return null;
    }

    async function updateCallout(callout, patch, recordHistory = true, beforeOverride = null) {
        const before = beforeOverride || deps.history.calloutSnapshot(callout);
        Object.assign(callout, patch);
        if (patch.show_leader === false) {
            callout.target_route_id = null;
            callout.target_point_id = null;
        }
        deps.renderer.renderAll();

        const data = await shellApiRequest(ctx, `${endpoints.callouts_base}/${callout.id}`, 'PUT', patch);
        if (data.callout) Object.assign(callout, data.callout);
        if (recordHistory) {
            const after = {};
            const beforePatch = {};
            Object.keys(patch).forEach((k) => {
                beforePatch[k] = before[k];
                after[k] = callout[k] ?? null;
            });
            deps.history.pushHistory({
                type: 'update_callout',
                id: callout.id,
                before: beforePatch,
                after,
            });
        }
        refreshAll();
        return callout;
    }

    async function deleteCallout(calloutId, recordHistory = true) {
        const existing = ctx.state.callouts.find((c) => c.id === calloutId);
        const snapshot = existing ? deps.history.calloutSnapshot(existing) : null;

        await shellApiRequest(ctx, `${endpoints.callouts_base}/${calloutId}`, 'DELETE');
        ctx.state.callouts = ctx.state.callouts.filter((c) => c.id !== calloutId);
        if (ctx.state.selected?.kind === 'callout' && ctx.state.selected.id === calloutId) {
            ctx.state.selected = null;
        }
        if (recordHistory && snapshot) {
            deps.history.pushHistory({
                type: 'delete_callout',
                snapshot,
            });
        }
        refreshAll();
    }

    async function deleteSelected() {
        const sel = ctx.state.selected;
        if (!sel) return;
        if (sel.kind === 'route') await deleteRoute(sel.id);
        else if (sel.kind === 'point') await deletePoint(sel.id);
        else if (sel.kind === 'callout') await deleteCallout(sel.id);
    }

    async function clearAll() {
        const total = ctx.state.routes.length + ctx.state.points.length + ctx.state.callouts.length;
        if (total === 0) return;

        const ok = await confirmDialog(
            `登録済みの経路(${ctx.state.routes.length}本)・拠点(${ctx.state.points.length}箇所)・吹き出し(${ctx.state.callouts.length}件)をすべて削除しますか？`,
            { variant: 'danger', title: '全解除の確認', confirmText: 'すべて削除する' },
        );
        if (!ok) return;

        await shellApiRequest(ctx, endpoints.clear, 'POST');
        ctx.state.routes = [];
        ctx.state.points = [];
        ctx.state.callouts = [];
        ctx.state.selected = null;
        deps.history.clear();
        refreshAll();
    }

    return {
        createRoute,
        updateRoute,
        deleteRoute,
        duplicateRoute,
        reorderRoutes,
        syncRouteEquipments,
        createPoint,
        updatePoint,
        deletePoint,
        createCallout,
        updateCallout,
        deleteCallout,
        deleteSelected,
        clearAll,
    };
}
