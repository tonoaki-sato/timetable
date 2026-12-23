import { focusOnSvgPoint } from '../../../shared/svg-map-viewport.js';
import { bindCalloutInspectorEvents, populateCalloutInspector } from '../../shared/callout-inspector.js';
import { openInlineCalloutBodyEditor } from '../../shared/callout-renderer.js';

function applyCssomSwatches() {
    document.querySelectorAll('.logistics-swatch[data-color-hex]').forEach((el) => {
        if (el.dataset.colorHex) {
            el.style.backgroundColor = el.dataset.colorHex;
        }
    });
}

const DIRECTION_STYLE_PRESETS = {
    carry_in: { color_hex: '#2563eb', stroke_style: 'solid' },
    carry_out: { color_hex: '#dc2626', stroke_style: 'dashed' },
    transfer: { color_hex: '#d97706', stroke_style: 'dotted' },
};

export function createLogisticsInspector(ctx, deps) {
    applyCssomSwatches();

    function findRoute(id) {
        return ctx.state.routes.find((r) => r.id === id) || null;
    }

    function findPoint(id) {
        return ctx.state.points.find((p) => p.id === id) || null;
    }

    function findCallout(id) {
        return ctx.state.callouts.find((c) => c.id === id) || null;
    }

    function findLocation(id) {
        return (ctx.state.locations || []).find((l) => l.id === id) || null;
    }

    function findPointTypeMeta(pointType) {
        return (ctx.state.pointTypes || []).find((pt) => pt.value === pointType) || null;
    }

    function getTotalAssignedByEquipment() {
        const totals = new Map();
        ctx.state.routes.forEach((route) => {
            (route.equipments || []).forEach((eq) => {
                const eqId = Number(eq.equipment_id);
                totals.set(eqId, (totals.get(eqId) || 0) + (Number(eq.quantity) || 0));
            });
        });
        return totals;
    }

    function setSelection(kind, id) {
        ctx.state.selected = kind && id ? { kind, id } : null;
        deps.renderer.renderAll();
        syncLeftLists();
        updateInspector();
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

        // 1. 経路リスト（LogisticsDayPhase 絞り込み適用 + 工程順並べ替え）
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
                    card.className = `p-2 rounded-xl border transition cursor-pointer space-y-1 ${
                        isSelected ? 'bg-indigo-50/70 border-indigo-400 ring-1 ring-indigo-300' : 'bg-white border-slate-200 hover:border-indigo-300'
                    }`;

                    const top = document.createElement('div');
                    top.className = 'flex items-center justify-between gap-1.5';

                    const leftInfo = document.createElement('div');
                    leftInfo.className = 'flex items-center space-x-1.5 min-w-0';

                    const badge = document.createElement('span');
                    badge.className = 'inline-flex items-center justify-center w-5 h-5 rounded-full text-white font-mono text-[10px] font-bold shrink-0';
                    badge.style.backgroundColor = route.color_hex || '#2563eb';
                    badge.textContent = String(route.step_number || '');

                    const title = document.createElement('span');
                    title.className = 'font-bold text-slate-800 truncate text-[11px]';
                    title.textContent = route.title;

                    leftInfo.appendChild(badge);
                    leftInfo.appendChild(title);

                    const orderBtns = document.createElement('div');
                    orderBtns.className = 'flex items-center space-x-0.5 shrink-0';
                    const idxInAll = orderedAll.findIndex((r) => r.id === route.id);

                    const makeMoveBtn = (label, delta, disabled) => {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.textContent = label;
                        b.disabled = disabled;
                        b.className = 'px-1 py-0.5 bg-slate-100 hover:bg-indigo-100 text-slate-600 rounded text-[10px] font-bold disabled:opacity-30 cursor-pointer';
                        b.addEventListener('click', (e) => {
                            e.stopPropagation();
                            const nextOrder = orderedAll.map((r) => r.id);
                            const targetIdx = idxInAll + delta;
                            if (targetIdx < 0 || targetIdx >= nextOrder.length) return;
                            [nextOrder[idxInAll], nextOrder[targetIdx]] = [nextOrder[targetIdx], nextOrder[idxInAll]];
                            deps.api.reorderRoutes(nextOrder);
                        });
                        return b;
                    };

                    orderBtns.appendChild(makeMoveBtn('↑', -1, idxInAll <= 0));
                    orderBtns.appendChild(makeMoveBtn('↓', 1, idxInAll >= orderedAll.length - 1));
                    top.appendChild(leftInfo);
                    top.appendChild(orderBtns);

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

        // 2. 配置済みポイントリスト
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

        // 3. 吹き出しリスト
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

    function syncPointSelectOptions(selectedFromId, selectedToId) {
        const { inspRouteFromPoint, inspRouteToPoint } = ctx.dom;
        [
            [inspRouteFromPoint, selectedFromId],
            [inspRouteToPoint, selectedToId],
        ].forEach(([selectEl, currentVal]) => {
            if (!selectEl) return;
            selectEl.replaceChildren();
            const noneOpt = document.createElement('option');
            noneOpt.value = '';
            noneOpt.textContent = '（指定なし）';
            selectEl.appendChild(noneOpt);
            ctx.state.points.forEach((pt) => {
                const opt = document.createElement('option');
                opt.value = String(pt.id);
                opt.textContent = `${pt.point_type_icon || '📍'} ${pt.label}`;
                selectEl.appendChild(opt);
            });
            selectEl.value = currentVal ? String(currentVal) : '';
        });
    }

    function rebuildEquipmentSelectOptions() {
        const sel = ctx.dom.inspRouteEqAddSelect;
        if (!sel) return;
        const prevVal = sel.value;
        const showAll = Boolean(ctx.dom.inspRouteEqShowAll?.checked);
        const typeFilter = ctx.state.eqTypeFilter || 'all';
        const keyword = (ctx.dom.inspRouteEqSearch?.value || '').trim().toLowerCase();

        const sourceList = showAll || (ctx.state.editionEquipments || []).length === 0 && showAll
            ? (ctx.state.allEquipments || [])
            : (ctx.state.editionEquipments || []);

        const totalAssigned = getTotalAssignedByEquipment();

        sel.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = sourceList.length > 0 ? '-- 資機材を選択 --' : '-- 該当する資機材がありません --';
        sel.appendChild(placeholder);

        sourceList.forEach((eq) => {
            if (typeFilter !== 'all' && eq.type !== typeFilter) return;
            if (keyword !== '' && !String(eq.name || '').toLowerCase().includes(keyword)) return;

            const assigned = totalAssigned.get(Number(eq.equipment_id)) || 0;
            const req = Number(eq.required_quantity) || 0;
            const unit = eq.unit || '個';
            const opt = document.createElement('option');
            opt.value = String(eq.equipment_id);
            opt.dataset.name = eq.name || '';
            opt.dataset.unit = unit;
            opt.dataset.requiredQty = String(req);
            opt.textContent = req > 0
                ? `${eq.name} (割当${assigned}/必要${req}${unit})`
                : `${eq.name} (${unit})`;
            sel.appendChild(opt);
        });

        if (prevVal && [...sel.options].some((o) => o.value === prevVal)) {
            sel.value = prevVal;
        }
    }

    function renderStorageEquipmentQuickChips(route) {
        const container = ctx.dom.inspRouteStorageEqQuick;
        if (!container) return;
        container.replaceChildren();

        const fromPoint = route.from_point_id ? findPoint(Number(route.from_point_id)) : null;
        const loc = fromPoint?.location_id ? findLocation(Number(fromPoint.location_id)) : null;
        const storedIds = Array.isArray(loc?.stored_equipment_ids) ? loc.stored_equipment_ids : [];
        if (!loc || storedIds.length === 0) {
            container.classList.add('hidden');
            return;
        }

        const eqMap = new Map((ctx.state.allEquipments || []).map((e) => [Number(e.equipment_id), e]));
        const items = storedIds.map((id) => eqMap.get(Number(id))).filter(Boolean);
        if (items.length === 0) {
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');
        const heading = document.createElement('div');
        heading.className = 'text-[10px] font-bold text-teal-900';
        heading.textContent = `🏭 ${loc.name} の保管機材からクイック追加`;
        container.appendChild(heading);

        const chipsWrap = document.createElement('div');
        chipsWrap.className = 'flex flex-wrap gap-1';
        items.slice(0, 12).forEach((eq) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'px-1.5 py-0.5 bg-white hover:bg-teal-100 text-teal-800 border border-teal-300 rounded text-[10px] font-bold cursor-pointer transition';
            btn.textContent = `＋ ${eq.name}`;
            btn.addEventListener('click', () => {
                const currentList = Array.isArray(route.equipments) ? [...route.equipments] : [];
                const idx = currentList.findIndex((item) => Number(item.equipment_id) === Number(eq.equipment_id));
                if (idx >= 0) {
                    currentList[idx] = { ...currentList[idx], quantity: Number(currentList[idx].quantity || 0) + 1 };
                } else {
                    currentList.push({ equipment_id: Number(eq.equipment_id), quantity: eq.required_quantity > 0 ? eq.required_quantity : 1, notes: null });
                }
                deps.api.syncRouteEquipments(
                    route.id,
                    currentList.map((item) => ({
                        equipment_id: Number(item.equipment_id),
                        quantity: Math.max(1, parseInt(item.quantity, 10) || 1),
                        notes: item.notes || null,
                    })),
                );
            });
            chipsWrap.appendChild(btn);
        });
        container.appendChild(chipsWrap);
    }

    function renderRouteEquipmentsRows(route) {
        const { inspRouteEquipmentsRows } = ctx.dom;
        if (!inspRouteEquipmentsRows) return;
        inspRouteEquipmentsRows.replaceChildren();

        const currentList = Array.isArray(route.equipments) ? route.equipments : [];
        if (currentList.length === 0) {
            const p = document.createElement('p');
            p.className = 'text-[10px] text-slate-400 py-1';
            p.textContent = 'この経路にはまだ移動機材が割り当てられていません。';
            inspRouteEquipmentsRows.appendChild(p);
            return;
        }

        const totalAssigned = getTotalAssignedByEquipment();
        const reqMap = new Map((ctx.state.allEquipments || []).map((e) => [Number(e.equipment_id), Number(e.required_quantity) || 0]));

        const commitList = (nextList) => {
            deps.api.syncRouteEquipments(
                route.id,
                nextList.map((eq) => ({
                    equipment_id: Number(eq.equipment_id),
                    quantity: Math.max(1, parseInt(eq.quantity, 10) || 1),
                    notes: eq.notes || null,
                })),
            );
        };

        currentList.forEach((eq, idx) => {
            const row = document.createElement('div');
            row.className = 'p-2 bg-slate-50 border border-slate-200 rounded-lg space-y-1';

            const top = document.createElement('div');
            top.className = 'flex items-center justify-between gap-1.5';

            const nameWrap = document.createElement('div');
            nameWrap.className = 'min-w-0 flex-1';
            const nameEl = document.createElement('div');
            nameEl.className = 'font-bold text-slate-800 text-[11px] truncate';
            nameEl.textContent = `${eq.equipment_name || '機材'} (${eq.equipment_unit || '個'})`;
            nameWrap.appendChild(nameEl);

            const eqId = Number(eq.equipment_id);
            const reqQty = reqMap.get(eqId) || 0;
            const assignedAll = totalAssigned.get(eqId) || 0;
            if (reqQty > 0) {
                const statusEl = document.createElement('div');
                statusEl.className = assignedAll >= reqQty ? 'text-[9px] text-emerald-700 font-mono' : 'text-[9px] text-amber-700 font-mono';
                statusEl.textContent = `全経路割当 ${assignedAll} / 必要 ${reqQty}${eq.equipment_unit || ''}`;
                nameWrap.appendChild(statusEl);
            }

            const controls = document.createElement('div');
            controls.className = 'flex items-center space-x-1 shrink-0';

            const qtyInput = document.createElement('input');
            qtyInput.type = 'number';
            qtyInput.min = '1';
            qtyInput.max = '99999';
            qtyInput.value = String(eq.quantity || 1);
            qtyInput.className = 'w-14 px-1.5 py-0.5 text-[11px] font-mono bg-white border border-slate-300 rounded text-right';
            qtyInput.addEventListener('change', () => {
                const updated = currentList.map((item, i) =>
                    i === idx ? { ...item, quantity: Math.max(1, parseInt(qtyInput.value, 10) || 1) } : item,
                );
                commitList(updated);
            });

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.textContent = '✕';
            removeBtn.className = 'px-1.5 py-0.5 bg-white hover:bg-red-50 text-red-600 border border-slate-200 rounded text-[10px] font-bold cursor-pointer';
            removeBtn.addEventListener('click', () => {
                const updated = currentList.filter((_, i) => i !== idx);
                commitList(updated);
            });

            controls.appendChild(qtyInput);
            controls.appendChild(removeBtn);
            top.appendChild(nameWrap);
            top.appendChild(controls);

            const notesInput = document.createElement('input');
            notesInput.type = 'text';
            notesInput.placeholder = '積載・運搬メモ（例: 軽トラ1台、台車2台分）';
            notesInput.maxLength = 255;
            notesInput.value = eq.notes || '';
            notesInput.className = 'w-full px-1.5 py-0.5 text-[10px] bg-white border border-slate-200 rounded';
            notesInput.addEventListener('change', () => {
                const updated = currentList.map((item, i) => (i === idx ? { ...item, notes: notesInput.value.trim() || null } : item));
                commitList(updated);
            });

            row.appendChild(top);
            row.appendChild(notesInput);
            inspRouteEquipmentsRows.appendChild(row);
        });
    }

    function renderPointLocationInfo(pt) {
        const box = ctx.dom.inspPointLocationInfo;
        if (!box) return;
        const loc = pt.location_id ? findLocation(Number(pt.location_id)) : null;
        if (!loc) {
            box.classList.add('hidden');
            box.replaceChildren();
            return;
        }

        box.classList.remove('hidden');
        box.replaceChildren();
        const heading = document.createElement('div');
        heading.className = 'font-bold text-teal-900';
        heading.textContent = `🗂️ 連携拠点: ${loc.name}（${loc.type_label || '拠点'}）`;
        box.appendChild(heading);

        if (loc.schedules_summary) {
            const sched = document.createElement('div');
            sched.className = 'text-[10px] text-teal-800';
            sched.textContent = `利用時間: ${loc.schedules_summary}`;
            box.appendChild(sched);
        }

        if (Array.isArray(loc.stored_equipment_ids) && loc.stored_equipment_ids.length > 0) {
            const eqMap = new Map((ctx.state.allEquipments || []).map((e) => [Number(e.equipment_id), e.name]));
            const names = loc.stored_equipment_ids.map((id) => eqMap.get(Number(id))).filter(Boolean);
            if (names.length > 0) {
                const eqLine = document.createElement('div');
                eqLine.className = 'text-[10px] text-teal-800';
                eqLine.textContent = `保管機材: ${names.slice(0, 6).join('、')}${names.length > 6 ? ` 他${names.length - 6}種` : ''}`;
                box.appendChild(eqLine);
            }
        }
    }

    function updateInspector() {
        const {
            inspBadge,
            inspEmpty,
            inspRouteForm,
            inspPointForm,
            inspCalloutForm,
            btnDeleteSelected,
        } = ctx.dom;

        const sel = ctx.state.selected;
        if (btnDeleteSelected) btnDeleteSelected.disabled = !sel;

        inspEmpty?.classList.toggle('hidden', Boolean(sel));
        inspRouteForm?.classList.toggle('hidden', sel?.kind !== 'route');
        inspRouteForm?.classList.toggle('flex', sel?.kind === 'route');
        inspPointForm?.classList.toggle('hidden', sel?.kind !== 'point');
        inspPointForm?.classList.toggle('flex', sel?.kind === 'point');
        inspCalloutForm?.classList.toggle('hidden', sel?.kind !== 'callout');
        inspCalloutForm?.classList.toggle('flex', sel?.kind === 'callout');

        if (!sel) {
            if (inspBadge) inspBadge.textContent = '未選択';
            updateSummaryAndCounts();
            return;
        }

        if (sel.kind === 'route') {
            const route = findRoute(sel.id);
            if (!route) return;
            if (inspBadge) inspBadge.textContent = `経路 #${route.step_number}`;
            if (ctx.dom.inspRouteStepBadge) {
                ctx.dom.inspRouteStepBadge.textContent = String(route.step_number || '');
                ctx.dom.inspRouteStepBadge.style.backgroundColor = route.color_hex || '#2563eb';
            }
            if (ctx.dom.inspRouteVertexCount) {
                ctx.dom.inspRouteVertexCount.textContent = `頂点 ${(route.waypoints || []).length} 点`;
            }
            if (ctx.dom.inspRouteTitle) ctx.dom.inspRouteTitle.value = route.title || '';
            if (ctx.dom.inspRouteDirection) ctx.dom.inspRouteDirection.value = route.direction || 'carry_in';
            if (ctx.dom.inspRouteDayPhase) ctx.dom.inspRouteDayPhase.value = route.day_phase || 'day1_morning';
            if (ctx.dom.inspRouteStartTime) ctx.dom.inspRouteStartTime.value = route.start_time || '';
            if (ctx.dom.inspRouteEndTime) ctx.dom.inspRouteEndTime.value = route.end_time || '';
            if (ctx.dom.inspRouteOperatorLabel) ctx.dom.inspRouteOperatorLabel.value = route.operator_label || '';
            if (ctx.dom.inspRouteTimingNote) ctx.dom.inspRouteTimingNote.value = route.timing_note || '';
            if (ctx.dom.inspRouteColor) ctx.dom.inspRouteColor.value = route.color_hex || '#2563eb';
            if (ctx.dom.inspRouteStrokeStyle) ctx.dom.inspRouteStrokeStyle.value = route.stroke_style || 'solid';
            if (ctx.dom.inspRouteStrokeWidth) ctx.dom.inspRouteStrokeWidth.value = String(route.stroke_width || 2.5);
            if (ctx.dom.inspRouteNotes) ctx.dom.inspRouteNotes.value = route.notes || '';
            if (ctx.dom.btnRouteResetLabel) {
                const hasManual = route.label_pos_x !== null && route.label_pos_x !== undefined;
                ctx.dom.btnRouteResetLabel.disabled = !hasManual;
                ctx.dom.btnRouteResetLabel.classList.toggle('opacity-40', !hasManual);
            }
            syncPointSelectOptions(route.from_point_id, route.to_point_id);
            renderStorageEquipmentQuickChips(route);
            renderRouteEquipmentsRows(route);
            rebuildEquipmentSelectOptions();
            return;
        }

        if (sel.kind === 'point') {
            const pt = findPoint(sel.id);
            if (!pt) return;
            if (inspBadge) inspBadge.textContent = '拠点ポイント';
            if (ctx.dom.inspPointType) ctx.dom.inspPointType.value = pt.point_type || 'storage';
            if (ctx.dom.inspPointLabel) ctx.dom.inspPointLabel.value = pt.label || '';
            if (ctx.dom.inspPointLocation) ctx.dom.inspPointLocation.value = pt.location_id ? String(pt.location_id) : '';
            if (ctx.dom.inspPointColor) ctx.dom.inspPointColor.value = pt.color_hex || '#d97706';
            if (ctx.dom.inspPointNotes) ctx.dom.inspPointNotes.value = pt.notes || '';
            renderPointLocationInfo(pt);
            return;
        }

        if (sel.kind === 'callout') {
            const c = findCallout(sel.id);
            if (!c) return;
            if (inspBadge) inspBadge.textContent = c.title || (c.show_leader === false ? '独立メモ' : '吹き出し');
            const targetLabel = c.target_route_id
                ? '移動経路へ追従中'
                : c.target_point_id
                  ? '拠点ポイントへ追従中'
                  : '';
            populateCalloutInspector(c, targetLabel);
        }
    }

    function openInlineCalloutEditor(callout) {
        openInlineCalloutBodyEditor(ctx, callout, (c, nextBody) => {
            return deps.api.updateCallout(c, { body: nextBody });
        });
    }

    function bindInspectorEvents() {
        const currentRoute = () => (ctx.state.selected?.kind === 'route' ? findRoute(ctx.state.selected.id) : null);
        const currentPoint = () => (ctx.state.selected?.kind === 'point' ? findPoint(ctx.state.selected.id) : null);
        const currentCallout = () => (ctx.state.selected?.kind === 'callout' ? findCallout(ctx.state.selected.id) : null);

        // 経路インスペクタ
        ctx.dom.btnRouteReverseClone?.addEventListener('click', () => {
            const r = currentRoute();
            if (r) deps.api.duplicateRoute(r, true);
        });
        ctx.dom.btnRouteDuplicate?.addEventListener('click', () => {
            const r = currentRoute();
            if (r) deps.api.duplicateRoute(r, false);
        });
        ctx.dom.btnRouteResetLabel?.addEventListener('click', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { label_pos_x: null, label_pos_y: null });
        });
        ctx.dom.inspRouteTitle?.addEventListener('change', () => {
            const r = currentRoute();
            const val = ctx.dom.inspRouteTitle.value.trim();
            if (r && val) deps.api.updateRoute(r, { title: val });
        });
        ctx.dom.inspRouteDirection?.addEventListener('change', () => {
            const r = currentRoute();
            if (!r) return;
            const nextDir = ctx.dom.inspRouteDirection.value;
            const preset = DIRECTION_STYLE_PRESETS[nextDir] || {};
            deps.api.updateRoute(r, { direction: nextDir, ...preset });
        });
        ctx.dom.inspRouteDayPhase?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { day_phase: ctx.dom.inspRouteDayPhase.value });
        });
        ctx.dom.inspRouteStartTime?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { start_time: ctx.dom.inspRouteStartTime.value.trim() || null });
        });
        ctx.dom.inspRouteEndTime?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { end_time: ctx.dom.inspRouteEndTime.value.trim() || null });
        });
        ctx.dom.inspRouteOperatorLabel?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { operator_label: ctx.dom.inspRouteOperatorLabel.value.trim() || null });
        });
        ctx.dom.inspRouteTimingNote?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { timing_note: ctx.dom.inspRouteTimingNote.value.trim() || null });
        });
        ctx.dom.inspRouteFromPoint?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { from_point_id: ctx.dom.inspRouteFromPoint.value ? parseInt(ctx.dom.inspRouteFromPoint.value, 10) : null });
        });
        ctx.dom.inspRouteToPoint?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { to_point_id: ctx.dom.inspRouteToPoint.value ? parseInt(ctx.dom.inspRouteToPoint.value, 10) : null });
        });
        ctx.dom.inspRouteColor?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { color_hex: ctx.dom.inspRouteColor.value });
        });
        ctx.dom.inspRouteSwatches?.forEach((btn) => {
            btn.addEventListener('click', () => {
                const r = currentRoute();
                if (r && btn.dataset.routeColor) {
                    deps.api.updateRoute(r, { color_hex: btn.dataset.routeColor });
                }
            });
        });
        ctx.dom.inspRouteStrokeStyle?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { stroke_style: ctx.dom.inspRouteStrokeStyle.value });
        });
        ctx.dom.inspRouteStrokeWidth?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { stroke_width: Math.max(0.5, Math.min(10, parseFloat(ctx.dom.inspRouteStrokeWidth.value) || 2.5)) });
        });
        ctx.dom.inspRouteNotes?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { notes: ctx.dom.inspRouteNotes.value.trim() || null });
        });

        // 機材フィルタ・検索
        ctx.dom.inspRouteEqShowAll?.addEventListener('change', rebuildEquipmentSelectOptions);
        ctx.dom.inspRouteEqSearch?.addEventListener('input', rebuildEquipmentSelectOptions);
        ctx.dom.inspEqTypeChips?.forEach((chip) => {
            chip.addEventListener('click', () => {
                ctx.state.eqTypeFilter = chip.dataset.eqType || 'all';
                ctx.dom.inspEqTypeChips.forEach((c) => {
                    const active = (c.dataset.eqType || 'all') === ctx.state.eqTypeFilter;
                    c.className = active
                        ? 'insp-eq-type-chip px-1.5 py-0.5 rounded bg-indigo-600 text-white cursor-pointer'
                        : 'insp-eq-type-chip px-1.5 py-0.5 rounded bg-white text-slate-600 border border-slate-200 cursor-pointer';
                });
                rebuildEquipmentSelectOptions();
            });
        });

        ctx.dom.btnRouteEqAdd?.addEventListener('click', () => {
            const r = currentRoute();
            const sel = ctx.dom.inspRouteEqAddSelect;
            const qtyEl = ctx.dom.inspRouteEqAddQty;
            if (!r || !sel || !sel.value) return;

            const eqId = parseInt(sel.value, 10);
            const addQty = Math.max(1, parseInt(qtyEl?.value || '1', 10) || 1);
            const currentList = Array.isArray(r.equipments) ? [...r.equipments] : [];
            const existingIdx = currentList.findIndex((item) => Number(item.equipment_id) === eqId);

            if (existingIdx >= 0) {
                currentList[existingIdx] = {
                    ...currentList[existingIdx],
                    quantity: Number(currentList[existingIdx].quantity || 0) + addQty,
                };
            } else {
                currentList.push({
                    equipment_id: eqId,
                    quantity: addQty,
                    notes: null,
                });
            }

            deps.api.syncRouteEquipments(
                r.id,
                currentList.map((item) => ({
                    equipment_id: Number(item.equipment_id),
                    quantity: Math.max(1, parseInt(item.quantity, 10) || 1),
                    notes: item.notes || null,
                })),
            );
            sel.value = '';
            if (qtyEl) qtyEl.value = '1';
        });

        ctx.dom.btnRouteAddCallout?.addEventListener('click', () => {
            const r = currentRoute();
            if (!r || !r.waypoints?.length) return;
            const mid = r.waypoints[Math.floor(r.waypoints.length / 2)];
            const ax = parseFloat(mid.x) || 200;
            const ay = parseFloat(mid.y) || 200;
            deps.api.createCallout({
                target_route_id: r.id,
                anchor_x: ax,
                anchor_y: ay,
                box_x: Math.round((ax + 14) * 100) / 100,
                box_y: Math.round((ay - 30) * 100) / 100,
                title: `経路#${r.step_number}`,
                body: r.notes || r.title || '注意事項を入力',
                color_theme: 'amber',
            });
        });

        ctx.dom.btnRouteDelete?.addEventListener('click', () => {
            const r = currentRoute();
            if (r) deps.api.deleteRoute(r.id);
        });

        // 拠点ポイントインスペクタ
        ctx.dom.inspPointType?.addEventListener('change', () => {
            const pt = currentPoint();
            if (!pt) return;
            const selectedOpt = ctx.dom.inspPointType.options[ctx.dom.inspPointType.selectedIndex];
            const patch = { point_type: ctx.dom.inspPointType.value };
            if (selectedOpt?.dataset?.defaultColor) {
                patch.color_hex = selectedOpt.dataset.defaultColor;
            }
            deps.api.updatePoint(pt, patch);
        });
        ctx.dom.inspPointLabel?.addEventListener('change', () => {
            const pt = currentPoint();
            const val = ctx.dom.inspPointLabel.value.trim();
            if (pt && val) deps.api.updatePoint(pt, { label: val });
        });
        ctx.dom.inspPointLocation?.addEventListener('change', () => {
            const pt = currentPoint();
            if (pt) {
                deps.api.updatePoint(pt, { location_id: ctx.dom.inspPointLocation.value ? parseInt(ctx.dom.inspPointLocation.value, 10) : null });
            }
        });
        ctx.dom.inspPointColor?.addEventListener('change', () => {
            const pt = currentPoint();
            if (pt) deps.api.updatePoint(pt, { color_hex: ctx.dom.inspPointColor.value });
        });
        ctx.dom.inspPointNotes?.addEventListener('change', () => {
            const pt = currentPoint();
            if (pt) deps.api.updatePoint(pt, { notes: ctx.dom.inspPointNotes.value.trim() || null });
        });
        ctx.dom.btnPointAddCallout?.addEventListener('click', () => {
            const pt = currentPoint();
            if (!pt) return;
            const ax = parseFloat(pt.pos_x) || 200;
            const ay = parseFloat(pt.pos_y) || 200;
            deps.api.createCallout({
                target_point_id: pt.id,
                anchor_x: ax,
                anchor_y: ay,
                box_x: Math.round((ax + 14) * 100) / 100,
                box_y: Math.round((ay - 30) * 100) / 100,
                title: pt.label || '拠点',
                body: pt.notes || '搬入・搬出注記を入力',
                color_theme: 'amber',
            });
        });
        ctx.dom.btnPointDelete?.addEventListener('click', () => {
            const pt = currentPoint();
            if (pt) deps.api.deletePoint(pt.id);
        });

        // 吹き出し・独立メモインスペクタ（共通フォームバインド）
        bindCalloutInspectorEvents({
            getSelectedCallout: currentCallout,
            onUpdate: (c, patch) => deps.api.updateCallout(c, patch),
            onUnlink: (c) => deps.api.updateCallout(c, { target_route_id: null, target_point_id: null }),
            onDelete: (c) => deps.api.deleteCallout(c.id),
        });
    }

    return {
        findRoute,
        findPoint,
        findCallout,
        setSelection,
        syncLeftLists,
        updateInspector,
        openInlineCalloutEditor,
        bindInspectorEvents,
    };
}
