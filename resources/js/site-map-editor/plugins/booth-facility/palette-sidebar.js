import { itemKey } from './context.js';

/**
 * ブース・設備配置図 左サイドバー（マスターパレット・吹き出し一覧）同期
 */
export function syncSidebarMasters(ctx) {
    const { paletteParticipationFilter, paletteSearch, paletteCountBadge } = ctx.dom;
    const placementByMasterId = new Map(
        ctx.state.placements.map((p) => [String(p.booth_facility_master_id), p]),
    );
    const selectedParticipation = (paletteParticipationFilter?.value || '').trim();
    const kw = (paletteSearch?.value || '').trim().toLowerCase();
    const filterMode = ctx.state.paletteFilter || 'all';
    const pendingId = ctx.state.pendingMasterId ? String(ctx.state.pendingMasterId) : null;

    const allItems = document.querySelectorAll('.master-palette-item');
    let placedTotal = 0;

    allItems.forEach((el) => {
        const id = el.dataset.masterId;
        const placement = placementByMasterId.get(id) || null;
        const placed = placement !== null;
        const isPending = !placed && pendingId === id;
        if (placed) placedTotal++;

        el.draggable = !placed;
        el.classList.toggle('opacity-70', placed);
        el.classList.toggle('ring-2', isPending);
        el.classList.toggle('ring-indigo-500', isPending);
        el.classList.toggle('bg-indigo-50', isPending);
        el.classList.toggle('border-indigo-400', isPending);
        el.classList.toggle('cursor-grab', !placed);
        el.classList.toggle('cursor-pointer', placed);

        const codeBadge = el.querySelector('.palette-code-badge');
        if (codeBadge) {
            const codeText = (placement?.code || '').trim();
            codeBadge.textContent = codeText;
            codeBadge.classList.toggle('hidden', codeText === '');
        }

        const badge = el.querySelector('.palette-placement-badge');
        if (badge) {
            if (isPending) {
                badge.textContent = '配置中...';
                badge.className = 'palette-placement-badge shrink-0 px-1.5 py-0.5 rounded text-[9px] font-bold bg-indigo-600 text-white';
            } else if (placed) {
                badge.textContent = '配置済';
                badge.className = 'palette-placement-badge shrink-0 px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200';
            } else {
                badge.textContent = '未配置';
                badge.className = 'palette-placement-badge shrink-0 px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 text-slate-500 border border-slate-200';
            }
        }

        const pDay = el.dataset.participationDays || 'both';
        const participationMatch =
            !selectedParticipation ||
            (selectedParticipation === 'day1_active' && (pDay === 'both' || pDay === 'day1')) ||
            (selectedParticipation === 'day2_active' && (pDay === 'both' || pDay === 'day2')) ||
            pDay === selectedParticipation;
        const searchHaystack = `${el.dataset.search || ''} ${(placement?.code || '').toLowerCase()}`;
        const textMatch = !kw || searchHaystack.includes(kw);
        const statusMatch =
            filterMode === 'all' ||
            (filterMode === 'placed' && placed) ||
            (filterMode === 'unplaced' && !placed);

        el.classList.toggle('hidden', !(participationMatch && textMatch && statusMatch));
    });

    document.querySelectorAll('.master-area-group').forEach((groupEl) => {
        const visibleChildren = groupEl.querySelectorAll('.master-palette-item:not(.hidden)');
        groupEl.classList.toggle('hidden', visibleChildren.length === 0);
    });

    if (paletteCountBadge) {
        paletteCountBadge.textContent = `${placedTotal}/${allItems.length}`;
    }
}

export function syncSidebarCallouts(ctx, deps) {
    const { boothCalloutsCount, boothCalloutsList } = ctx.dom;
    const callouts = ctx.state.callouts || [];
    if (boothCalloutsCount) {
        boothCalloutsCount.textContent = String(callouts.length);
    }
    if (!boothCalloutsList) return;
    boothCalloutsList.replaceChildren();

    if (callouts.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'text-center text-slate-400 py-6 text-[11px]';
        empty.textContent = '吹き出し・独立メモはまだありません。上のパレットや「💬」「📝」ボタンから配置できます。';
        boothCalloutsList.appendChild(empty);
        return;
    }

    callouts.forEach((c) => {
        const isSelected = ctx.state.selectedItems.has(itemKey('callout', c.id));
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = isSelected
            ? 'w-full text-left p-2 rounded-xl border border-indigo-400 bg-indigo-50/70 transition cursor-pointer space-y-0.5'
            : 'w-full text-left p-2 rounded-xl border border-slate-200 bg-white hover:border-indigo-300 hover:bg-indigo-50/30 transition cursor-pointer space-y-0.5';

        const top = document.createElement('div');
        top.className = 'flex items-center justify-between gap-1';

        const titleSpan = document.createElement('span');
        titleSpan.className = 'font-bold text-slate-800 truncate text-[11px]';
        const icon = c.show_leader === false ? '📝' : '💬';
        titleSpan.textContent = `${icon} ${c.title || (c.show_leader === false ? '独立メモ' : '吹き出し')}`;
        top.appendChild(titleSpan);

        if (c.target_placement_id) {
            const tp = ctx.state.placements.find((p) => p.id === c.target_placement_id);
            const badge = document.createElement('span');
            badge.className = 'px-1 py-0 rounded bg-amber-100 text-amber-800 font-bold text-[9px] shrink-0';
            badge.textContent = tp ? tp.code || tp.display_text || '追従' : '追従';
            top.appendChild(badge);
        }

        const bodyDiv = document.createElement('div');
        bodyDiv.className = 'text-[10px] text-slate-500 truncate';
        bodyDiv.textContent = c.body || '';

        btn.appendChild(top);
        btn.appendChild(bodyDiv);
        btn.addEventListener('click', () => deps.interactions.focusOnCallout?.(c));
        boothCalloutsList.appendChild(btn);
    });
}
