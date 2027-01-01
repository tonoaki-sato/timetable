import { focusOnSvgPoint } from '../../../shared/svg-map-viewport.js';
import { initSortableRows } from '../../../utils/sortable-rows.js';

/**
 * 搬入・搬出経路図 左サイドバー一覧・件数サマリー・拠点パレット同期
 */
export function createLogisticsSidebarLists(ctx, deps, { findPointTypeMeta, setSelection }) {
    let isReorderingRoutes = false;

    if (ctx.dom.routesListEl && ctx.config.canEdit) {
        initSortableRows(ctx.dom.routesListEl, {
            itemSelector: '.logistics-route-card',
            idDataKey: 'routeId',
            canDrag: () => Boolean(ctx.config.canEdit) && !isReorderingRoutes,
            onReorder: async (cards, { revert }) => {
                const visibleIds = cards
                    .map((card) => Number(card.dataset.routeId))
                    .filter((id) => !Number.isNaN(id) && id > 0);
                const orderedAll = [...ctx.state.routes]
                    .sort((a, b) => (a.step_number || 0) - (b.step_number || 0) || a.id - b.id)
                    .map((r) => Number(r.id));

                const visibleSet = new Set(visibleIds);
                let cursor = 0;
                const nextOrder = orderedAll.map((id) => (visibleSet.has(id) ? visibleIds[cursor++] : id));

                const isUnchanged = nextOrder.length === orderedAll.length && nextOrder.every((id, idx) => id === orderedAll[idx]);
                if (isUnchanged || visibleIds.length === 0) {
                    return;
                }

                isReorderingRoutes = true;
                try {
                    await deps.api.reorderRoutes(nextOrder);
                } catch {
                    revert();
                } finally {
                    isReorderingRoutes = false;
                }
            },
        });
    }
    function updateSummaryAndCounts() {
        const {
            routesCountEl,
            pointsCountEl,
            calloutsCountEl,
            sumRoutesEl,
            sumPointsEl,
            sumCalloutsEl,
            sumEqLinesEl,
        } = ctx.dom;

        const rCount = ctx.state.routes.length;
        const pCount = ctx.state.points.length;
        const cCount = ctx.state.callouts.length;
        const eqLines = ctx.state.routes.reduce((acc, r) => acc + (r.equipments?.length || 0), 0);

        if (routesCountEl) routesCountEl.textContent = String(rCount);
        if (pointsCountEl) pointsCountEl.textContent = String(pCount);
        if (calloutsCountEl) calloutsCountEl.textContent = String(cCount);
        if (sumRoutesEl) sumRoutesEl.textContent = `${rCount}本`;
        if (sumPointsEl) sumPointsEl.textContent = `${pCount}箇所`;
        if (sumCalloutsEl) sumCalloutsEl.textContent = `${cCount}件`;
        if (sumEqLinesEl) sumEqLinesEl.textContent = `${eqLines}件`;
    }

    function syncLocationPalette() {
        const { locationPaletteEl } = ctx.dom;
        if (!locationPaletteEl) return;
        locationPaletteEl.replaceChildren();

        const placedByLocationId = new Map();
        ctx.state.points.forEach((pt) => {
            if (pt.location_id) {
                placedByLocationId.set(Number(pt.location_id), pt);
            }
        });

        (ctx.state.locations || []).forEach((loc) => {
            const placedPoint = placedByLocationId.get(Number(loc.id));
            const typeMeta = findPointTypeMeta(loc.suggested_point_type);
            const colorHex = typeMeta?.default_color_hex || '#0f766e';
            const icon = typeMeta?.icon || '📍';
            const storedCount = Array.isArray(loc.stored_equipment_ids) ? loc.stored_equipment_ids.length : 0;

            const item = document.createElement('div');
            item.draggable = !placedPoint;
            item.className = placedPoint
                ? 'p-1.5 bg-emerald-50/70 border border-emerald-200 rounded-lg cursor-pointer flex items-center justify-between gap-1.5 transition hover:border-emerald-400'
                : 'p-1.5 bg-white hover:bg-indigo-50/60 border border-slate-200 hover:border-indigo-300 rounded-lg cursor-grab active:cursor-grabbing flex items-center justify-between gap-1.5 transition select-none';

            const left = document.createElement('div');
            left.className = 'min-w-0 flex-1 space-y-0.5 pointer-events-none';

            const titleRow = document.createElement('div');
            titleRow.className = 'flex items-center space-x-1';
            const dot = document.createElement('span');
            dot.className = 'w-2 h-2 rounded-full shrink-0';
            dot.style.backgroundColor = colorHex;
            const labelEl = document.createElement('span');
            labelEl.className = 'font-bold text-slate-800 truncate text-[11px]';
            labelEl.textContent = `${icon} ${loc.name}`;
            titleRow.appendChild(dot);
            titleRow.appendChild(labelEl);
            left.appendChild(titleRow);

            const metaParts = [loc.type_label || '拠点'];
            if (storedCount > 0) metaParts.push(`保管機材${storedCount}種`);
            if (loc.schedules_summary) metaParts.push(loc.schedules_summary);
            const metaEl = document.createElement('div');
            metaEl.className = 'text-[9px] text-slate-500 truncate';
            metaEl.textContent = metaParts.join(' / ');
            left.appendChild(metaEl);

            const badge = document.createElement('span');
            badge.className = placedPoint
                ? 'text-[9px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 shrink-0 pointer-events-none'
                : 'text-[9px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 shrink-0 pointer-events-none';
            badge.textContent = placedPoint ? '配置済✓' : '配置';

            item.appendChild(left);
            item.appendChild(badge);

            if (placedPoint) {
                item.addEventListener('click', () => {
                    setSelection('point', placedPoint.id);
                    focusOnSvgPoint(ctx, parseFloat(placedPoint.pos_x), parseFloat(placedPoint.pos_y), 2.2);
                });
            } else {
                item.addEventListener('dragstart', (e) => {
                    e.dataTransfer.setData(
                        'application/json',
                        JSON.stringify({
                            kind: 'logistics_location',
                            location_id: loc.id,
                            point_type: loc.suggested_point_type || 'staging',
                            label: loc.name,
                            color_hex: colorHex,
                            notes: loc.notes || null,
                        }),
                    );
                    e.dataTransfer.effectAllowed = 'copy';
                });
                item.addEventListener('click', () => {
                    ctx.state.pendingPointType = loc.suggested_point_type || 'staging';
                    ctx.state.pendingPointLabel = loc.name;
                    ctx.state.pendingPointColor = colorHex;
                    ctx.state.pendingLocationId = loc.id;
                    ctx.state.pendingPointNotes = loc.notes || null;
                    deps.interactions.setToolMode('place_point');
                });
            }

            locationPaletteEl.appendChild(item);
        });
    }

    function syncLeftLists() {
        updateSummaryAndCounts();
        syncLocationPalette();
        const { routesListEl, pointsListEl, calloutsListEl } = ctx.dom;

        if (routesListEl) {
            const filterPhase = ctx.state.activePhaseFilter || 'all';
            const orderedAll = [...ctx.state.routes].sort((a, b) => (a.step_number || 0) - (b.step_number || 0) || a.id - b.id);
            const filtered = orderedAll.filter((r) => filterPhase === 'all' || r.day_phase === filterPhase);

            routesListEl.replaceChildren();
            if (filtered.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-center text-slate-400 py-4 text-[11px]';
                empty.textContent = '該当する経路がありません。「＋ 経路を追加」から描画してください。';
                routesListEl.appendChild(empty);
            } else {
                filtered.forEach((route) => {
                    const isSelected = ctx.state.selected?.kind === 'route' && ctx.state.selected.id === route.id;
                    const card = document.createElement('div');
                    card.className = `logistics-route-card p-2 rounded-xl border transition cursor-pointer space-y-1 ${
                        isSelected ? 'bg-indigo-50/70 border-indigo-400 ring-1 ring-indigo-300' : 'bg-white border-slate-200 hover:border-indigo-300'
                    }`;
                    card.dataset.routeId = String(route.id);
                    if (ctx.config.canEdit) {
                        card.draggable = true;
                    }

                    const top = document.createElement('div');
                    top.className = 'flex items-center justify-between gap-1.5';

                    const leftInfo = document.createElement('div');
                    leftInfo.className = 'flex items-center space-x-1.5 min-w-0';

                    if (ctx.config.canEdit) {
                        const dragHandle = document.createElement('span');
                        dragHandle.className = 'drag-handle cursor-grab active:cursor-grabbing text-slate-400 hover:text-indigo-600 select-none font-bold text-xs shrink-0';
                        dragHandle.title = 'ドラッグして工程順を変更';
                        dragHandle.textContent = '⋮⋮';
                        leftInfo.appendChild(dragHandle);
                    }

                    const badge = document.createElement('span');
                    badge.className = 'inline-flex items-center justify-center w-5 h-5 rounded-full text-white font-mono text-[10px] font-bold shrink-0';
                    badge.style.backgroundColor = route.color_hex || '#2563eb';
                    badge.textContent = String(route.step_number || '');

                    const title = document.createElement('span');
                    title.className = 'font-bold text-slate-800 truncate text-[11px]';
                    title.textContent = route.title;

                    leftInfo.appendChild(badge);
                    leftInfo.appendChild(title);
                    top.appendChild(leftInfo);

                    const meta = document.createElement('div');
                    meta.className = 'flex flex-wrap items-center gap-1 text-[10px] text-slate-500';
                    const timeStr = [route.start_time, route.end_time].filter(Boolean).join('-');
                    const opStr = route.operator_label ? ` [${route.operator_label}]` : '';
                    meta.textContent = `${route.day_phase_short_label || ''} ${timeStr} | ${route.direction_short_label || ''}${opStr}`.trim();

                    card.appendChild(top);
                    card.appendChild(meta);

                    if (route.from_point_label || route.to_point_label) {
                        const ft = document.createElement('div');
                        ft.className = 'text-[10px] text-slate-600 truncate';
                        ft.textContent = `📍 ${route.from_point_label || '（始点）'} → ${route.to_point_label || '（終点）'}`;
                        card.appendChild(ft);
                    }

                    if (Array.isArray(route.equipments) && route.equipments.length > 0) {
                        const eqBadge = document.createElement('div');
                        eqBadge.className = 'text-[10px] font-bold text-indigo-700 truncate';
                        eqBadge.textContent = `📦 ${route.equipments.map((eq) => `${eq.equipment_name}×${eq.quantity}`).join(', ')}`;
                        card.appendChild(eqBadge);
                    }

                    card.addEventListener('click', () => {
                        setSelection('route', route.id);
                        const mid = route.waypoints?.[Math.floor((route.waypoints?.length || 0) / 2)];
                        if (mid) focusOnSvgPoint(ctx, parseFloat(mid.x), parseFloat(mid.y), 1.8);
                    });

                    routesListEl.appendChild(card);
                });
            }
        }

        if (pointsListEl) {
            pointsListEl.replaceChildren();
            if (ctx.state.points.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-center text-slate-400 py-3 text-[11px]';
                empty.textContent = '配置済みのポイントはまだありません。';
                pointsListEl.appendChild(empty);
            } else {
                ctx.state.points.forEach((pt) => {
                    const isSelected = ctx.state.selected?.kind === 'point' && ctx.state.selected.id === pt.id;
                    const item = document.createElement('div');
                    item.className = `p-2 rounded-lg border cursor-pointer flex items-center justify-between gap-2 ${
                        isSelected ? 'bg-indigo-50 border-indigo-400' : 'bg-white border-slate-200 hover:border-indigo-300'
                    }`;

                    const left = document.createElement('div');
                    left.className = 'flex items-center space-x-1.5 min-w-0';
                    const dot = document.createElement('span');
                    dot.className = 'w-2.5 h-2.5 rounded-full shrink-0';
                    dot.style.backgroundColor = pt.color_hex || '#d97706';
                    const name = document.createElement('span');
                    name.className = 'font-bold text-slate-800 truncate text-[11px]';
                    name.textContent = `${pt.point_type_icon || '📍'} ${pt.label}`;
                    left.appendChild(dot);
                    left.appendChild(name);

                    const typeTag = document.createElement('span');
                    typeTag.className = 'text-[9px] text-slate-500 shrink-0';
                    typeTag.textContent = pt.point_type_short_label || '';

                    item.appendChild(left);
                    item.appendChild(typeTag);
                    item.addEventListener('click', () => {
                        setSelection('point', pt.id);
                        focusOnSvgPoint(ctx, parseFloat(pt.pos_x), parseFloat(pt.pos_y), 2.2);
                    });
                    pointsListEl.appendChild(item);
                });
            }
        }

        if (calloutsListEl) {
            calloutsListEl.replaceChildren();
            if (ctx.state.callouts.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-center text-slate-400 py-4 text-[11px]';
                empty.textContent = '吹き出しはまだ登録されていません。';
                calloutsListEl.appendChild(empty);
            } else {
                ctx.state.callouts.forEach((c) => {
                    const isSelected = ctx.state.selected?.kind === 'callout' && ctx.state.selected.id === c.id;
                    const item = document.createElement('div');
                    item.className = `p-2 rounded-lg border cursor-pointer space-y-0.5 ${
                        isSelected ? 'bg-amber-50 border-amber-400' : 'bg-white border-slate-200 hover:border-amber-300'
                    }`;
                    const t = document.createElement('div');
                    t.className = 'font-bold text-slate-800 truncate text-[11px]';
                    const icon = c.show_leader === false ? '📝' : '💬';
                    t.textContent = `${icon} ${c.title || (c.show_leader === false ? '独立メモ' : '（見出しなし）')}`;
                    const b = document.createElement('div');
                    b.className = 'text-[10px] text-slate-500 truncate';
                    b.textContent = c.body || '';
                    item.appendChild(t);
                    item.appendChild(b);
                    item.addEventListener('click', () => {
                        setSelection('callout', c.id);
                        focusOnSvgPoint(ctx, parseFloat(c.box_x), parseFloat(c.box_y), 2.2);
                    });
                    calloutsListEl.appendChild(item);
                });
            }
        }
    }

    return {
        updateSummaryAndCounts,
        syncLocationPalette,
        syncLeftLists,
    };
}
