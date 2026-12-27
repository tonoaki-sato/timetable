import { requestJson } from './api.js';
import { findOpenSpawnPosition } from './snapping.js';

const PAPER_DIMENSIONS_PT = {
    A3: { width: 1190.55, height: 841.89, label: 'A3横' },
    B4: { width: 1031.81, height: 728.50, label: 'B4横' },
    A4: { width: 841.89, height: 595.28, label: 'A4横' },
};

const PT_TO_PX = 96 / 72;
const PT_TO_MM = 25.4 / 72;

/**
 * VisitorMapPrintLayoutCalculator / VisitorMapCardRenderer と同一の算出式で
 * 印刷実寸相当（96dpi px・mm）のカードサイズを求める
 */
function computeActualCardPreviewMetrics(mapMeta, spots, section) {
    const paperKey = mapMeta?.paper_size || 'A3';
    const paper = PAPER_DIMENSIONS_PT[paperKey] || PAPER_DIMENSIONS_PT.A3;
    const marginPt = 22.68;
    const contentW = paper.width - marginPt * 2;
    const contentH = paper.height - marginPt * 2;
    const footerH = 20.0;
    const template = mapMeta?.layout_template || 'two_side_split';

    let cols = 5;
    let gap = 6.0;
    let cardHPt = 34.0;

    const visibleSpots = (spots || []).filter((s) => {
        if (!s.show_in_card_list) return false;
        if (template === 'two_side_split') {
            return (s.map_section || 'north') === section;
        }
        return true;
    });
    const spotCount = Math.max(1, visibleSpots.length);

    if (template === 'surround_6col') {
        cols = 6;
        gap = 6.0;
        cardHPt = 34.0;
    } else if (template === 'bottom_grid_4col') {
        cols = 4;
        gap = 7.0;
        const headerH = 44.0;
        const mapTop = headerH + 6.0;
        const mapH = Math.min(contentH * 0.40, contentW * (330.0 / 960.0));
        const cardsTop = mapTop + mapH + 8.0;
        const cardsAvailH = Math.max(80.0, contentH - cardsTop - footerH - 4.0);
        const rows = Math.max(1, Math.ceil(spotCount / cols));
        const rawRowH = (cardsAvailH - gap * Math.max(0, rows - 1)) / rows;
        cardHPt = Math.max(20.0, Math.min(44.0, rawRowH));
    } else {
        cols = 5;
        gap = 6.0;
        const topBandH = Math.min(contentH * 0.44, 326.0);
        const leftPanelW = contentW * 0.24;
        const mapW = contentW - leftPanelW - 10.0;
        const mapH = Math.min(topBandH, mapW * (330.0 / 960.0));
        const headerH = Math.max(mapH, 160.0);
        const cardsTop = headerH + 10.0;
        const cardsAvailH = Math.max(80.0, contentH - cardsTop - footerH - 4.0);
        const rows = Math.max(1, Math.ceil(spotCount / cols));
        const rawRowH = (cardsAvailH - gap * Math.max(0, rows - 1)) / rows;
        cardHPt = Math.max(20.0, Math.min(44.0, rawRowH));
    }

    const cardWPt = (contentW - gap * Math.max(0, cols - 1)) / cols;
    const titlePt = Math.max(6.6, Math.min(8.6, cardHPt * 0.24));
    const descPt = Math.max(5.8, Math.min(7.2, cardHPt * 0.19));
    const iconHPt = Math.max(6.8, Math.min(10.6, Math.min(titlePt * 1.25, (cardHPt - 5.6) / 2.0)));
    const iconWPt = Math.round(iconHPt * 1.65 * 100) / 100;
    const iconGapPt = Math.max(1.6, Math.min(2.4, cardHPt * 0.065));

    const widthMm = Math.round(cardWPt * PT_TO_MM);
    const heightMm = Math.round(cardHPt * PT_TO_MM);

    return {
        widthPx: Math.round(cardWPt * PT_TO_PX),
        heightPx: Math.round(cardHPt * PT_TO_PX),
        titlePx: Number((titlePt * PT_TO_PX).toFixed(1)),
        descPx: Number((descPt * PT_TO_PX).toFixed(1)),
        iconHPx: Number((iconHPt * PT_TO_PX).toFixed(1)),
        iconWPx: Number((iconWPt * PT_TO_PX).toFixed(1)),
        iconGapPx: Number((iconGapPt * PT_TO_PX).toFixed(1)),
        iconFontAsciiPx: Number((iconHPt * 0.56 * PT_TO_PX).toFixed(1)),
        iconFontJpPx: Number((iconHPt * 0.50 * PT_TO_PX).toFixed(1)),
        specLabel: `${paper.label} ${cols}列・実寸約 ${widthMm}×${heightMm}mm`,
    };
}

function applyPastelCardStyle(cardEl, colorHex, isCancelled) {
    if (!cardEl) {
        return;
    }
    const hex = isCancelled ? '#94A3B8' : (colorHex || '#D9532F');
    cardEl.style.borderColor = hex;
    cardEl.style.borderLeftWidth = '4px';
    cardEl.style.backgroundColor = isCancelled ? '#F1F5F9' : `${hex}18`;
}

/**
 * 左ペイン一覧・右インスペクタ・リアルタイムカードプレビュー
 */
export function initEditorInspector(state, setStatus) {
    const spotsListEl = document.getElementById('spots-list-container');
    const facilitiesListEl = document.getElementById('facilities-list-container');
    const categoriesListEl = document.getElementById('categories-list-container');
    const searchInput = document.getElementById('spot-search-input');

    const emptyEl = document.getElementById('inspector-empty');
    const spotForm = document.getElementById('inspector-spot-form');
    const facForm = document.getElementById('inspector-facility-form');

    // スポットインスペクタ入力要素
    const inspSpotPinDot = document.getElementById('insp-spot-pin-dot');
    const inspSpotBadge = document.getElementById('insp-spot-badge');
    const inspBoothBadge = document.getElementById('insp-booth-badge');
    const inspSpotCoords = document.getElementById('insp-spot-coords');
    const inspSection = document.getElementById('insp-map-section');
    const inspPinNumber = document.getElementById('insp-pin-number');
    const inspCategoryId = document.getElementById('insp-category-id');
    const inspName = document.getElementById('insp-name');
    const inspSubCategory = document.getElementById('insp-sub-category');
    const inspDescription = document.getElementById('insp-description');
    const inspShowOnMap = document.getElementById('insp-show-on-map');
    const inspShowInCards = document.getElementById('insp-show-in-cards');
    const inspIsCancelled = document.getElementById('insp-is-cancelled');
    const inspShowLeader = document.getElementById('insp-show-leader');
    const inspHasFreeToilet = document.getElementById('insp-has-free-toilet');
    const inspHasPaidToilet = document.getElementById('insp-has-paid-toilet');
    const inspHasNursingRoom = document.getElementById('insp-has-nursing-room');
    const cardPreviewEl = document.getElementById('insp-card-preview');
    const cardPreviewTitle = document.getElementById('insp-card-preview-title');
    const cardPreviewBadges = document.getElementById('insp-card-preview-badges');
    const cardPreviewDesc = document.getElementById('insp-card-preview-desc');
    const cardPreviewSpec = document.getElementById('insp-card-preview-spec');

    // 施設インスペクタ入力要素
    const inspFacBadgeDot = document.getElementById('insp-fac-badge-dot');
    const inspFacKind = document.getElementById('insp-fac-kind');
    const inspFacLabel = document.getElementById('insp-fac-label');
    const inspFacSection = document.getElementById('insp-fac-section');
    const inspFacCoords = document.getElementById('insp-fac-coords');

    const updateLiveCardPreview = () => {
        const catId = Number(inspCategoryId?.value || 0);
        const cat = (state.data.categories || []).find((c) => c.id === catId);
        const color = cat?.color_hex || '#D9532F';
        const cancelled = Boolean(inspIsCancelled?.checked);
        const num = inspPinNumber?.value || '?';

        if (inspSpotPinDot) {
            inspSpotPinDot.textContent = String(num);
            inspSpotPinDot.style.backgroundColor = cancelled ? '#94A3B8' : color;
        }
        if (inspSpotBadge) {
            inspSpotBadge.textContent = `#${num}`;
        }

        if (!cardPreviewTitle || !cardPreviewDesc || !cardPreviewEl) {
            return;
        }
        const name = inspName?.value || '';
        const desc = cancelled ? '【当日休止】' : (inspDescription?.value || inspSubCategory?.value || '出店・展示コーナー');
        const targetSection = inspSection?.value || state.activeSection || 'north';
        const metrics = computeActualCardPreviewMetrics(state.data.map, state.data.spots || [], targetSection);

        cardPreviewEl.style.width = `${metrics.widthPx}px`;
        cardPreviewEl.style.minHeight = `${metrics.heightPx}px`;
        cardPreviewTitle.style.fontSize = `${metrics.titlePx}px`;
        cardPreviewDesc.style.fontSize = `${metrics.descPx}px`;
        if (cardPreviewSpec) {
            cardPreviewSpec.textContent = metrics.specLabel;
        }

        cardPreviewTitle.textContent = `${num}. ${name}`;
        cardPreviewDesc.textContent = desc;
        if (cardPreviewBadges) {
            cardPreviewBadges.replaceChildren();
            cardPreviewBadges.style.width = `${metrics.iconWPx}px`;
            cardPreviewBadges.style.gap = `${metrics.iconGapPx}px`;
            if (!cancelled) {
                const amenityDefs = state.data.options?.spot_amenities || {
                    free_toilet: { icon_text: 'WC', label: '無料トイレ', color_hex: '#0F766E' },
                    paid_toilet: { icon_text: 'WC', label: '100円トイレ', color_hex: '#B45309' },
                    nursing_room: { icon_text: '授乳', label: '授乳室', color_hex: '#BE185D' },
                };
                const selectedKeys = [];
                if (inspHasFreeToilet?.checked) {
                    selectedKeys.push('free_toilet');
                } else if (inspHasPaidToilet?.checked) {
                    selectedKeys.push('paid_toilet');
                }
                if (inspHasNursingRoom?.checked) {
                    selectedKeys.push('nursing_room');
                }
                selectedKeys.forEach((key) => {
                    const def = amenityDefs[key];
                    if (!def) return;
                    const iconText = String(def.icon_text || '').trim();
                    if (!iconText) return;
                    const badgeEl = document.createElement('span');
                    badgeEl.className = 'inline-flex items-center justify-center rounded-full font-extrabold text-white leading-none whitespace-nowrap shrink-0 box-border';
                    badgeEl.style.width = `${metrics.iconWPx}px`;
                    badgeEl.style.height = `${metrics.iconHPx}px`;
                    badgeEl.style.backgroundColor = def.color_hex;
                    badgeEl.style.boxShadow = '0 0 0 1px #FFFFFF';
                    badgeEl.style.fontSize = /^[\x20-\x7E]+$/.test(iconText)
                        ? `${metrics.iconFontAsciiPx}px`
                        : `${metrics.iconFontJpPx}px`;
                    badgeEl.title = def.label;
                    badgeEl.setAttribute('aria-label', def.label);
                    badgeEl.textContent = iconText;
                    cardPreviewBadges.appendChild(badgeEl);
                });
            }
        }
        applyPastelCardStyle(cardPreviewEl, color, cancelled);
        cardPreviewTitle.style.color = cancelled ? '#475569' : '#3E2723';
        cardPreviewDesc.style.color = cancelled ? '#B91C1C' : '#475569';
    };

    const renderLeftLists = () => {
        if (spotsListEl) {
            const q = (searchInput?.value || '').trim().toLowerCase();
            spotsListEl.innerHTML = '';

            const spots = (state.data.spots || []).filter((s) => {
                if (!q) return true;
                return String(s.pin_number).includes(q)
                    || (s.name || '').toLowerCase().includes(q)
                    || (s.booth_code || '').toLowerCase().includes(q);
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
                    dot.style.backgroundColor = spot.is_cancelled ? '#94A3B8' : (spot.category_color || '#D9532F');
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
            facilitiesListEl.innerHTML = '';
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
            categoriesListEl.innerHTML = '';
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
                            await requestJson(`${state.routes.categoriesBaseUrl}/${cat.id}`, 'PUT', {
                                color_hex: colorInput.value,
                            });
                            const refreshed = await requestJson(state.routes.data);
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
            inspCategoryId.innerHTML = '';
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
    };

    const syncRightInspector = () => {
        const spot = state.getSelectedSpot();
        const fac = state.getSelectedFacility();

        if (!spot && !fac) {
            emptyEl?.classList.remove('hidden');
            spotForm?.classList.add('hidden');
            facForm?.classList.add('hidden');
            return;
        }

        emptyEl?.classList.add('hidden');

        if (spot) {
            facForm?.classList.add('hidden');
            spotForm?.classList.remove('hidden');

            if (inspSpotBadge) inspSpotBadge.textContent = `#${spot.pin_number}`;
            if (inspBoothBadge) inspBoothBadge.textContent = spot.booth_code || '手動スポット';
            if (inspSpotCoords) {
                const px = spot.pin_x !== null ? Number(spot.pin_x).toFixed(1) : '-';
                const py = spot.pin_y !== null ? Number(spot.pin_y).toFixed(1) : '-';
                inspSpotCoords.textContent = `X: ${px} / Y: ${py}`;
            }
            if (inspSection) inspSection.value = spot.map_section || 'north';
            if (inspPinNumber) inspPinNumber.value = String(spot.pin_number || 1);
            if (inspCategoryId) inspCategoryId.value = spot.visitor_map_category_id ? String(spot.visitor_map_category_id) : '';
            if (inspName) inspName.value = spot.name || '';
            if (inspSubCategory) inspSubCategory.value = spot.sub_category || '';
            if (inspDescription) inspDescription.value = spot.description || '';
            if (inspShowOnMap) inspShowOnMap.checked = Boolean(spot.show_on_map);
            if (inspShowInCards) inspShowInCards.checked = Boolean(spot.show_in_card_list);
            if (inspIsCancelled) inspIsCancelled.checked = Boolean(spot.is_cancelled);
            if (inspShowLeader) inspShowLeader.checked = Boolean(spot.show_leader_line);
            if (inspHasFreeToilet) inspHasFreeToilet.checked = spot.toilet_type === 'free';
            if (inspHasPaidToilet) inspHasPaidToilet.checked = spot.toilet_type === 'paid';
            if (inspHasNursingRoom) inspHasNursingRoom.checked = Boolean(spot.has_nursing_room);
            updateLiveCardPreview();
            return;
        }

        if (fac) {
            spotForm?.classList.add('hidden');
            facForm?.classList.remove('hidden');
            if (inspFacBadgeDot) {
                inspFacBadgeDot.textContent = fac.short_badge || '施設';
                inspFacBadgeDot.style.backgroundColor = fac.color_hex || '#0F766E';
            }
            if (inspFacKind) inspFacKind.value = fac.facility_kind;
            if (inspFacLabel) inspFacLabel.value = fac.label || '';
            if (inspFacSection) inspFacSection.value = fac.map_section || 'north';
            if (inspFacCoords) {
                const fx = fac.pos_x !== null ? Number(fac.pos_x).toFixed(1) : '-';
                const fy = fac.pos_y !== null ? Number(fac.pos_y).toFixed(1) : '-';
                inspFacCoords.textContent = `X: ${fx} / Y: ${fy}`;
            }
        }
    };

    // 左ペインタブ切替
    document.querySelectorAll('.js-left-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.leftTab;
            document.querySelectorAll('.js-left-tab').forEach((t) => {
                const isActive = t.dataset.leftTab === target;
                t.className = isActive
                    ? 'js-left-tab py-1 rounded-md bg-white text-slate-900 shadow-2xs cursor-pointer'
                    : 'js-left-tab py-1 rounded-md text-slate-600 cursor-pointer';
            });
            ['spots', 'facilities', 'categories'].forEach((name) => {
                document.getElementById(`left-panel-${name}`)?.classList.toggle('hidden', name !== target);
            });
        });
    });

    searchInput?.addEventListener('input', renderLeftLists);
    [inspSection, inspCategoryId, inspPinNumber, inspName, inspSubCategory, inspDescription, inspIsCancelled].forEach((el) => {
        el?.addEventListener('input', updateLiveCardPreview);
        el?.addEventListener('change', updateLiveCardPreview);
    });

    inspHasFreeToilet?.addEventListener('change', () => {
        if (inspHasFreeToilet.checked && inspHasPaidToilet) {
            inspHasPaidToilet.checked = false;
        }
        updateLiveCardPreview();
    });
    inspHasPaidToilet?.addEventListener('change', () => {
        if (inspHasPaidToilet.checked && inspHasFreeToilet) {
            inspHasFreeToilet.checked = false;
        }
        updateLiveCardPreview();
    });
    inspHasNursingRoom?.addEventListener('change', updateLiveCardPreview);

    // スポット保存
    spotForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const spot = state.getSelectedSpot();
        if (!spot || !state.canEdit) return;

        const payload = {
            map_section: inspSection?.value,
            pin_number: Number(inspPinNumber?.value || spot.pin_number),
            visitor_map_category_id: inspCategoryId?.value ? Number(inspCategoryId.value) : null,
            name: inspName?.value,
            sub_category: inspSubCategory?.value,
            description: inspDescription?.value,
            show_on_map: Boolean(inspShowOnMap?.checked),
            show_in_card_list: Boolean(inspShowInCards?.checked),
            is_cancelled: Boolean(inspIsCancelled?.checked),
            show_leader_line: Boolean(inspShowLeader?.checked),
            toilet_type: inspHasFreeToilet?.checked ? 'free' : (inspHasPaidToilet?.checked ? 'paid' : null),
            has_nursing_room: Boolean(inspHasNursingRoom?.checked),
        };
        if (payload.show_leader_line && (spot.label_x === null || spot.label_y === null)) {
            payload.label_x = Number(spot.pin_x || 480);
            payload.label_y = Math.max(24, Number(spot.pin_y || 114) - 34);
        }

        try {
            setStatus('保存中...');
            const res = await requestJson(`${state.routes.spotsBaseUrl}/${spot.id}`, 'PUT', payload);
            state.activeSection = payload.map_section;
            state.setData(res.data, 'spot-saved');
            setStatus('変更を保存しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    // スポット新規追加（重ならない空き位置を自動探索）
    document.getElementById('btn-add-spot')?.addEventListener('click', async () => {
        if (!state.canEdit) return;
        const firstCat = (state.data.categories || [])[0];
        const pos = findOpenSpawnPosition({
            section: state.activeSection,
            preferredX: 480,
            preferredY: 114,
            type: 'spot',
            spots: state.data.spots,
            facilities: state.data.facilities,
            viewbox: state.data.map?.viewbox,
        });
        try {
            setStatus('スポット追加中...');
            const res = await requestJson(state.routes.spotsStore, 'POST', {
                map_section: state.activeSection,
                visitor_map_category_id: firstCat?.id || null,
                name: '新規スポット',
                sub_category: '会場内',
                description: '取扱品目・紹介文を入力',
                pin_x: pos.x,
                pin_y: pos.y,
            });
            state.selectedFacilityId = null;
            state.selectedSpotId = res.spot_id;
            state.setData(res.data, 'spot-added');
            setStatus('新規スポットを追加しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    // スポット削除
    document.getElementById('btn-delete-spot')?.addEventListener('click', async () => {
        const spot = state.getSelectedSpot();
        if (!spot || !state.canEdit || !window.confirm(`#${spot.pin_number} ${spot.name} を削除しますか？`)) return;
        try {
            setStatus('削除中...');
            const res = await requestJson(`${state.routes.spotsBaseUrl}/${spot.id}`, 'DELETE');
            state.selectedSpotId = null;
            state.setData(res.data, 'spot-deleted');
            setStatus('スポットを削除しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    // 施設新規配置（重ならない空き位置を自動探索）
    document.getElementById('btn-add-facility')?.addEventListener('click', async () => {
        if (!state.canEdit) return;
        const kindSelect = document.getElementById('new-facility-kind');
        const pos = findOpenSpawnPosition({
            section: state.activeSection,
            preferredX: 480,
            preferredY: 252,
            type: 'facility',
            spots: state.data.spots,
            facilities: state.data.facilities,
            viewbox: state.data.map?.viewbox,
        });
        try {
            setStatus('施設追加中...');
            const res = await requestJson(state.routes.facilitiesStore, 'POST', {
                map_section: state.activeSection,
                facility_kind: kindSelect?.value || 'toilet',
                pos_x: pos.x,
                pos_y: pos.y,
            });
            state.selectedSpotId = null;
            state.selectedFacilityId = res.facility_id;
            state.setData(res.data, 'facility-added');
            setStatus('施設アイコンを追加しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    // 施設保存
    facForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fac = state.getSelectedFacility();
        if (!fac || !state.canEdit) return;
        try {
            setStatus('施設更新中...');
            const res = await requestJson(`${state.routes.facilitiesBaseUrl}/${fac.id}`, 'PUT', {
                facility_kind: inspFacKind?.value,
                label: inspFacLabel?.value,
                map_section: inspFacSection?.value,
            });
            state.activeSection = inspFacSection?.value || state.activeSection;
            state.setData(res.data, 'facility-saved');
            setStatus('施設を保存しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    // 施設削除
    document.getElementById('btn-delete-facility')?.addEventListener('click', async () => {
        const fac = state.getSelectedFacility();
        if (!fac || !state.canEdit || !window.confirm(`施設「${fac.label}」を削除しますか？`)) return;
        try {
            const res = await requestJson(`${state.routes.facilitiesBaseUrl}/${fac.id}`, 'DELETE');
            state.selectedFacilityId = null;
            state.setData(res.data, 'facility-deleted');
            setStatus('施設を削除しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    // カテゴリ追加
    document.getElementById('form-add-category')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const nameInput = document.getElementById('new-cat-name');
        const colorInput = document.getElementById('new-cat-color');
        const name = (nameInput?.value || '').trim();
        if (!name || !state.canEdit) return;

        try {
            await requestJson(state.routes.categoriesStore, 'POST', {
                code: `custom_${Date.now()}`,
                name,
                color_hex: colorInput?.value || '#0D9488',
            });
            if (nameInput) nameInput.value = '';
            const refreshed = await requestJson(state.routes.data);
            state.setData(refreshed.data, 'category-added');
            setStatus('カテゴリを追加しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    state.subscribe(() => {
        renderLeftLists();
        syncRightInspector();
    });

    renderLeftLists();
    syncRightInspector();
}
