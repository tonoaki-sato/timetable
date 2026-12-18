import { apiRequest as shellApiRequest } from '../../core/shell.js';
import { confirmDialog } from '../../../utils/ui.js';

export function createLogisticsApi(ctx, deps) {
    const { endpoints } = ctx.config;

    function refreshAll() {
        deps.renderer.renderAll();
        deps.inspector.syncLeftLists();
        deps.inspector.updateInspector();
    }

    async function createRoute(payload) {
        const data = await shellApiRequest(ctx, endpoints.routes_store, 'POST', payload);
        if (data.route) {
            ctx.state.routes.push(data.route);
            ctx.state.routes.sort((a, b) => (a.step_number || 0) - (b.step_number || 0) || a.id - b.id);
            ctx.state.selected = { kind: 'route', id: data.route.id };
            refreshAll();
            return data.route;
        }
        return null;
    }

    async function updateRoute(route, patch) {
        Object.assign(route, patch);
        deps.renderer.renderAll();

        const data = await shellApiRequest(ctx, `${endpoints.routes_base}/${route.id}`, 'PUT', patch);
        if (data.route) {
            Object.assign(route, data.route);
        }
        refreshAll();
        return route;
    }

    async function deleteRoute(routeId) {
        await shellApiRequest(ctx, `${endpoints.routes_base}/${routeId}`, 'DELETE');
        ctx.state.routes = ctx.state.routes.filter((r) => r.id !== routeId);
        if (ctx.state.selected?.kind === 'route' && ctx.state.selected.id === routeId) {
            ctx.state.selected = null;
        }
        refreshAll();
    }

    async function reorderRoutes(orderedIds) {
        const data = await shellApiRequest(ctx, endpoints.routes_reorder, 'POST', { ordered_ids: orderedIds });
        if (Array.isArray(data.routes)) {
            ctx.state.routes = data.routes;
        }
        refreshAll();
    }

    async function syncRouteEquipments(routeId, equipments) {
        const data = await shellApiRequest(ctx, `${endpoints.routes_base}/${routeId}/equipments`, 'PUT', {
            equipments,
        });
        if (data.route) {
            const existing = ctx.state.routes.find((r) => r.id === routeId);
            if (existing) Object.assign(existing, data.route);
        }
        refreshAll();
        return data.route || null;
    }

    async function createPoint(payload) {
        const data = await shellApiRequest(ctx, endpoints.points_store, 'POST', payload);
        if (data.point) {
            ctx.state.points.push(data.point);
            ctx.state.selected = { kind: 'point', id: data.point.id };
            refreshAll();
            return data.point;
        }
        return null;
    }

    async function updatePoint(point, patch) {
        Object.assign(point, patch);
        if (patch.pos_x !== undefined || patch.pos_y !== undefined) {
            ctx.state.callouts.forEach((c) => {
                if (c.target_point_id === point.id) {
                    c.anchor_x = point.pos_x;
                    c.anchor_y = point.pos_y;
                }
            });
        }
        deps.renderer.renderAll();

        const data = await shellApiRequest(ctx, `${endpoints.points_base}/${point.id}`, 'PUT', patch);
        if (data.point) Object.assign(point, data.point);
        refreshAll();
        return point;
    }

    async function deletePoint(pointId) {
        await shellApiRequest(ctx, `${endpoints.points_base}/${pointId}`, 'DELETE');
        ctx.state.points = ctx.state.points.filter((p) => p.id !== pointId);
        ctx.state.routes.forEach((r) => {
            if (r.from_point_id === pointId) r.from_point_id = null;
            if (r.to_point_id === pointId) r.to_point_id = null;
        });
        if (ctx.state.selected?.kind === 'point' && ctx.state.selected.id === pointId) {
            ctx.state.selected = null;
        }
        refreshAll();
    }

    async function createCallout(payload) {
        const data = await shellApiRequest(ctx, endpoints.callouts_store, 'POST', payload);
        if (data.callout) {
            ctx.state.callouts.push(data.callout);
            ctx.state.selected = { kind: 'callout', id: data.callout.id };
            refreshAll();
            return data.callout;
        }
        return null;
    }

    async function updateCallout(callout, patch) {
        Object.assign(callout, patch);
        if (patch.show_leader === false) {
            callout.target_route_id = null;
            callout.target_point_id = null;
        }
        deps.renderer.renderAll();

        const data = await shellApiRequest(ctx, `${endpoints.callouts_base}/${callout.id}`, 'PUT', patch);
        if (data.callout) Object.assign(callout, data.callout);
        refreshAll();
        return callout;
    }

    async function deleteCallout(calloutId) {
        await shellApiRequest(ctx, `${endpoints.callouts_base}/${calloutId}`, 'DELETE');
        ctx.state.callouts = ctx.state.callouts.filter((c) => c.id !== calloutId);
        if (ctx.state.selected?.kind === 'callout' && ctx.state.selected.id === calloutId) {
            ctx.state.selected = null;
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
        refreshAll();
    }

    return {
        createRoute,
        updateRoute,
        deleteRoute,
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
