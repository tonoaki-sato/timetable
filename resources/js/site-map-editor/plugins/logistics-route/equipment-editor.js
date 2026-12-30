/**
 * 搬入・搬出経路図 経路別移動機材割当エディタ
 */
export function createLogisticsEquipmentEditor(ctx, deps, { findPoint, findLocation }) {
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

    function rebuildEquipmentSelectOptions() {
        const sel = ctx.dom.inspRouteEqAddSelect;
        if (!sel) return;
        const prevVal = sel.value;
        const showAll = Boolean(ctx.dom.inspRouteEqShowAll?.checked);
        const typeFilter = ctx.state.eqTypeFilter || 'all';
        const keyword = (ctx.dom.inspRouteEqSearch?.value || '').trim().toLowerCase();

        const sourceList =
            showAll || ((ctx.state.editionEquipments || []).length === 0 && showAll)
                ? ctx.state.allEquipments || []
                : ctx.state.editionEquipments || [];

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
            opt.textContent = req > 0 ? `${eq.name} (割当${assigned}/必要${req}${unit})` : `${eq.name} (${unit})`;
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
                    currentList.push({
                        equipment_id: Number(eq.equipment_id),
                        quantity: eq.required_quantity > 0 ? eq.required_quantity : 1,
                        notes: null,
                    });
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

    return {
        getTotalAssignedByEquipment,
        rebuildEquipmentSelectOptions,
        renderStorageEquipmentQuickChips,
        renderRouteEquipmentsRows,
    };
}
