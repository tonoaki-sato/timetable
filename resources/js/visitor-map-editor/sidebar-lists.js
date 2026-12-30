import { requestJson } from '../utils/api.js';

/**
 * 来場者マップエディタ 左ペイン一覧（スポット・施設・カテゴリ）描画
 */
export function renderInspectorLeftLists(
    state,
    setStatus,
    { spotsListEl, facilitiesListEl, categoriesListEl, searchInput, inspCategoryId },
) {
    if (spotsListEl) {
        const q = (searchInput?.value || '').trim().toLowerCase();
        spotsListEl.replaceChildren();

        const spots = (state.data.spots || []).filter((s) => {
            if (!q) return true;
            return (
                String(s.pin_number).includes(q) ||
                (s.name || '').toLowerCase().includes(q) ||
                (s.booth_code || '').toLowerCase().includes(q)
            );
        });

        spots.forEach((spot) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            const active = state.selectedSpotId === spot.id;
            const isHidden = !spot.show_on_map && !spot.show_in_card_list;
            btn.className = `w-full text-left px-2.5 py-1.5 rounded-lg border transition cursor-pointer flex items-center justify-between gap-2 ${
                active ? 'border-indigo-500 bg-indigo-50/70' : 'border-slate-200 bg-white hover:bg-slate-50'
            } ${isHidden ? 'opacity-60' : ''}`;

            const left = document.createElement('div');
            left.className = 'min-w-0 flex items-center gap-2';

            const dot = document.createElement('span');
            dot.className = 'w-5 h-5 rounded-full font-extrabold text-[11px] inline-flex items-center justify-center shrink-0';
            if (isHidden) {
                dot.style.backgroundColor = '#CBD5E1';
                dot.style.color = '#475569';
            } else {
                dot.style.backgroundColor = spot.is_cancelled ? '#94A3B8' : spot.category_color || '#D9532F';
                dot.style.color = '#FFFFFF';
            }
            dot.textContent = String(spot.pin_number);

            const info = document.createElement('div');
            info.className = 'min-w-0';
            const nm = document.createElement('div');
            nm.className = `font-bold truncate ${spot.is_cancelled ? 'line-through text-slate-400' : 'text-slate-800'}`;
            nm.textContent = spot.name;
            const sub = document.createElement('div');
            sub.className = 'text-[10px] text-slate-500 truncate';
            sub.textContent = `${spot.booth_code || '-'} ・ ${spot.category_name || ''}`;
            info.appendChild(nm);
            info.appendChild(sub);

            left.appendChild(dot);
            left.appendChild(info);

            const rightBadges = document.createElement('div');
            rightBadges.className = 'flex items-center gap-1 shrink-0';
            if (isHidden) {
                const hiddenBadge = document.createElement('span');
                hiddenBadge.className = 'text-[10px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 font-bold';
                hiddenBadge.textContent = '非表示';
                rightBadges.appendChild(hiddenBadge);
            }

            const badge = document.createElement('span');
            badge.className = 'text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-bold';
            badge.textContent = spot.map_section === 'south' ? '南側' : '北側';
            rightBadges.appendChild(badge);

            btn.appendChild(left);
            btn.appendChild(rightBadges);
            btn.addEventListener('click', () => {
                if (state.activeSection !== spot.map_section) {
                    state.activeSection = spot.map_section;
                }
                state.selectedFacilityId = null;
                state.selectedSpotId = spot.id;
                state.notify('selection');
            });
            spotsListEl.appendChild(btn);
        });
    }

    if (facilitiesListEl) {
        facilitiesListEl.replaceChildren();
        (state.data.facilities || []).forEach((fac) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            const active = state.selectedFacilityId === fac.id;
            btn.className = `w-full text-left px-2.5 py-1.5 rounded-lg border transition cursor-pointer flex items-center justify-between gap-2 ${
                active ? 'border-indigo-500 bg-indigo-50/70' : 'border-slate-200 bg-white hover:bg-slate-50'
            }`;

            const left = document.createElement('div');
            left.className = 'min-w-0 flex items-center gap-2';

            const pill = document.createElement('span');
            pill.className = 'px-1.5 py-0.5 rounded text-white font-extrabold text-[10px] shrink-0';
            pill.style.backgroundColor = fac.color_hex || '#0F766E';
            pill.textContent = fac.short_badge;

            const lbl = document.createElement('span');
            lbl.className = 'font-bold text-slate-800 truncate';
            lbl.textContent = fac.label;

            left.appendChild(pill);
            left.appendChild(lbl);

            const sec = document.createElement('span');
            sec.className = 'text-[10px] text-slate-500 shrink-0';
            sec.textContent = fac.map_section === 'south' ? '南側' : '北側';

            btn.appendChild(left);
            btn.appendChild(sec);
            btn.addEventListener('click', () => {
                if (state.activeSection !== fac.map_section) {
                    state.activeSection = fac.map_section;
                }
                state.selectedSpotId = null;
                state.selectedFacilityId = fac.id;
                state.notify('selection');
            });
            facilitiesListEl.appendChild(btn);
        });
    }

    if (categoriesListEl) {
        categoriesListEl.replaceChildren();
        (state.data.categories || []).forEach((cat) => {
            const row = document.createElement('div');
            row.className = 'p-2 rounded-lg border border-slate-200 bg-white flex items-center justify-between gap-2';

            const left = document.createElement('div');
            left.className = 'flex items-center gap-2 min-w-0';
            const swatch = document.createElement('span');
            swatch.className = 'w-4 h-4 rounded-full shrink-0 border border-slate-200';
            swatch.style.backgroundColor = cat.color_hex;
            const nm = document.createElement('span');
            nm.className = 'font-bold text-slate-800 truncate';
            nm.textContent = cat.name;
            left.appendChild(swatch);
            left.appendChild(nm);

            row.appendChild(left);

            if (state.canEdit) {
                const colorInput = document.createElement('input');
                colorInput.type = 'color';
                colorInput.value = cat.color_hex;
                colorInput.className = 'w-8 h-7 p-0.5 rounded-md border border-slate-300 bg-white cursor-pointer';
                colorInput.addEventListener('change', async () => {
                    try {
                        setStatus('カテゴリ更新中...');
                        await requestJson(`${state.routes.categoriesBaseUrl}/${cat.id}`, {
                            method: 'PUT',
                            body: {
                                color_hex: colorInput.value,
                            },
                        });
                        const refreshed = await requestJson(state.routes.data, { method: 'GET' });
                        state.setData(refreshed.data, 'category-updated');
                        setStatus('カテゴリ色を更新しました');
                    } catch (err) {
                        setStatus(err.message, true);
                    }
                });
                row.appendChild(colorInput);
            }

            categoriesListEl.appendChild(row);
        });
    }

    if (inspCategoryId) {
        const currentVal = inspCategoryId.value;
        inspCategoryId.replaceChildren();
        (state.data.categories || []).forEach((cat) => {
            const opt = document.createElement('option');
            opt.value = String(cat.id);
            opt.textContent = cat.name;
            inspCategoryId.appendChild(opt);
        });
        if (currentVal) {
            inspCategoryId.value = currentVal;
        }
    }
}
