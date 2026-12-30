import { bindCalloutInspectorEvents, populateCalloutInspector } from '../../shared/callout-inspector.js';
import { openInlineCalloutBodyEditor } from '../../shared/callout-renderer.js';
import { createLogisticsEquipmentEditor } from './equipment-editor.js';
import { createLogisticsSidebarLists } from './sidebar-lists.js';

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

    function setSelection(kind, id) {
        ctx.state.selected = kind && id ? { kind, id } : null;
        deps.renderer.renderAll();
        syncLeftLists();
        updateInspector();
    }

    const { updateSummaryAndCounts, syncLocationPalette, syncLeftLists } = createLogisticsSidebarLists(ctx, deps, {
        findPointTypeMeta,
        setSelection,
    });

    const {
        getTotalAssignedByEquipment,
        rebuildEquipmentSelectOptions,
        renderStorageEquipmentQuickChips,
        renderRouteEquipmentsRows,
    } = createLogisticsEquipmentEditor(ctx, deps, {
        findPoint,
        findLocation,
    });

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
