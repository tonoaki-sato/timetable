import { focusOnSvgPoint } from '../../../shared/svg-map-viewport.js';

function applyCssomSwatches() {
    document.querySelectorAll('.logistics-swatch[data-color-hex]').forEach((el) => {
        if (el.dataset.colorHex) {
            el.style.backgroundColor = el.dataset.colorHex;
        }
    });
}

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

    function syncLeftLists() {
        updateSummaryAndCounts();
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
                    const timeStr = [route.start_time, route.end_time].filter(Boolean).join('〜');
                    meta.textContent = `${route.day_phase_short_label || ''} ${timeStr} | ${route.direction_short_label || ''}`.trim();

                    card.appendChild(top);
                    card.appendChild(meta);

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

        // 2. ポイントリスト
        if (pointsListEl) {
            pointsListEl.replaceChildren();
            if (ctx.state.points.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'text-center text-slate-400 py-4 text-[11px]';
                empty.textContent = 'ポイントはまだ登録されていません。';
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
                    t.textContent = c.title || '（見出しなし）';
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

            const nameEl = document.createElement('span');
            nameEl.className = 'font-bold text-slate-800 text-[11px] truncate';
            nameEl.textContent = `${eq.equipment_name || '機材'} (${eq.equipment_unit || '個'})`;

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
            top.appendChild(nameEl);
            top.appendChild(controls);

            const notesInput = document.createElement('input');
            notesInput.type = 'text';
            notesInput.placeholder = '積載・運搬メモ（任意）';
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
            if (ctx.dom.inspRouteDirection) ctx.dom.inspRouteDirection.value = route.direction || 'inbound';
            if (ctx.dom.inspRouteDayPhase) ctx.dom.inspRouteDayPhase.value = route.day_phase || 'pre_day';
            if (ctx.dom.inspRouteStartTime) ctx.dom.inspRouteStartTime.value = route.start_time || '';
            if (ctx.dom.inspRouteEndTime) ctx.dom.inspRouteEndTime.value = route.end_time || '';
            if (ctx.dom.inspRouteTimingNote) ctx.dom.inspRouteTimingNote.value = route.timing_note || '';
            if (ctx.dom.inspRouteColor) ctx.dom.inspRouteColor.value = route.color_hex || '#2563eb';
            if (ctx.dom.inspRouteStrokeStyle) ctx.dom.inspRouteStrokeStyle.value = route.stroke_style || 'solid';
            if (ctx.dom.inspRouteStrokeWidth) ctx.dom.inspRouteStrokeWidth.value = String(route.stroke_width || 2.5);
            if (ctx.dom.inspRouteNotes) ctx.dom.inspRouteNotes.value = route.notes || '';
            syncPointSelectOptions(route.from_point_id, route.to_point_id);
            renderRouteEquipmentsRows(route);
            return;
        }

        if (sel.kind === 'point') {
            const pt = findPoint(sel.id);
            if (!pt) return;
            if (inspBadge) inspBadge.textContent = '拠点ポイント';
            if (ctx.dom.inspPointType) ctx.dom.inspPointType.value = pt.point_type || 'warehouse';
            if (ctx.dom.inspPointLabel) ctx.dom.inspPointLabel.value = pt.label || '';
            if (ctx.dom.inspPointLocation) ctx.dom.inspPointLocation.value = pt.location_id ? String(pt.location_id) : '';
            if (ctx.dom.inspPointColor) ctx.dom.inspPointColor.value = pt.color_hex || '#d97706';
            if (ctx.dom.inspPointNotes) ctx.dom.inspPointNotes.value = pt.notes || '';
            return;
        }

        if (sel.kind === 'callout') {
            const c = findCallout(sel.id);
            if (!c) return;
            if (inspBadge) inspBadge.textContent = '吹き出し';
            if (ctx.dom.inspCalloutTitle) ctx.dom.inspCalloutTitle.value = c.title || '';
            if (ctx.dom.inspCalloutBody) ctx.dom.inspCalloutBody.value = c.body || '';
            if (ctx.dom.inspCalloutFontSize) ctx.dom.inspCalloutFontSize.value = c.font_size ?? '';
            if (ctx.dom.inspCalloutWidth) ctx.dom.inspCalloutWidth.value = c.box_width ?? 64;
            if (ctx.dom.inspCalloutHeight) ctx.dom.inspCalloutHeight.value = c.box_height ?? 24;
            ctx.dom.inspCalloutColorBtns?.forEach((btn) => {
                const active = btn.dataset.logisticsCalloutColor === (c.color_theme || 'amber');
                btn.classList.toggle('ring-2', active);
                btn.classList.toggle('ring-indigo-600', active);
            });
            const hasTarget = Boolean(c.target_route_id || c.target_point_id);
            ctx.dom.inspCalloutTargetWrap?.classList.toggle('hidden', !hasTarget);
        }
    }

    function bindInspectorEvents() {
        const currentRoute = () => (ctx.state.selected?.kind === 'route' ? findRoute(ctx.state.selected.id) : null);
        const currentPoint = () => (ctx.state.selected?.kind === 'point' ? findPoint(ctx.state.selected.id) : null);
        const currentCallout = () => (ctx.state.selected?.kind === 'callout' ? findCallout(ctx.state.selected.id) : null);

        // 経路インスペクタ
        ctx.dom.inspRouteTitle?.addEventListener('change', () => {
            const r = currentRoute();
            const val = ctx.dom.inspRouteTitle.value.trim();
            if (r && val) deps.api.updateRoute(r, { title: val });
        });
        ctx.dom.inspRouteDirection?.addEventListener('change', () => {
            const r = currentRoute();
            if (r) deps.api.updateRoute(r, { direction: ctx.dom.inspRouteDirection.value });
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
                body: r.title || '注意事項を入力',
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
                body: '搬入・搬出注記を入力',
                color_theme: 'amber',
            });
        });
        ctx.dom.btnPointDelete?.addEventListener('click', () => {
            const pt = currentPoint();
            if (pt) deps.api.deletePoint(pt.id);
        });

        // 吹き出しインスペクタ
        ctx.dom.inspCalloutTitle?.addEventListener('change', () => {
            const c = currentCallout();
            if (c) deps.api.updateCallout(c, { title: ctx.dom.inspCalloutTitle.value.trim() || null });
        });
        ctx.dom.inspCalloutBody?.addEventListener('change', () => {
            const c = currentCallout();
            const val = ctx.dom.inspCalloutBody.value.trim();
            if (c && val) deps.api.updateCallout(c, { body: val });
        });
        ctx.dom.inspCalloutColorBtns?.forEach((btn) => {
            btn.addEventListener('click', () => {
                const c = currentCallout();
                if (c) deps.api.updateCallout(c, { color_theme: btn.dataset.logisticsCalloutColor });
            });
        });
        ctx.dom.inspCalloutFontSize?.addEventListener('change', () => {
            const c = currentCallout();
            if (c) deps.api.updateCallout(c, { font_size: ctx.dom.inspCalloutFontSize.value ? parseFloat(ctx.dom.inspCalloutFontSize.value) : null });
        });
        ctx.dom.inspCalloutWidth?.addEventListener('change', () => {
            const c = currentCallout();
            if (c) deps.api.updateCallout(c, { box_width: Math.max(20, Math.min(300, parseFloat(ctx.dom.inspCalloutWidth.value) || 64)) });
        });
        ctx.dom.inspCalloutHeight?.addEventListener('change', () => {
            const c = currentCallout();
            if (c) deps.api.updateCallout(c, { box_height: Math.max(12, Math.min(200, parseFloat(ctx.dom.inspCalloutHeight.value) || 24)) });
        });
        ctx.dom.btnCalloutUnlink?.addEventListener('click', () => {
            const c = currentCallout();
            if (c) deps.api.updateCallout(c, { target_route_id: null, target_point_id: null });
        });
        ctx.dom.btnCalloutDelete?.addEventListener('click', () => {
            const c = currentCallout();
            if (c) deps.api.deleteCallout(c.id);
        });
    }

    return {
        findRoute,
        findPoint,
        findCallout,
        setSelection,
        syncLeftLists,
        updateInspector,
        bindInspectorEvents,
    };
}
