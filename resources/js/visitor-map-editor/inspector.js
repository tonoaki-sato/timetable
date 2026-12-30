import { requestJson } from '../utils/api.js';
import { confirmDialog } from '../utils/ui.js';
import { applyPastelCardStyle, computeActualCardPreviewMetrics } from './card-preview.js';
import { renderInspectorLeftLists } from './sidebar-lists.js';
import { findOpenSpawnPosition } from './snapping.js';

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

    const renderLeftLists = () =>
        renderInspectorLeftLists(state, setStatus, {
            spotsListEl,
            facilitiesListEl,
            categoriesListEl,
            searchInput,
            inspCategoryId,
        });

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
            const res = await requestJson(`${state.routes.spotsBaseUrl}/${spot.id}`, {
                method: 'PUT',
                body: payload,
            });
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
            const res = await requestJson(state.routes.spotsStore, {
                method: 'POST',
                body: {
                    map_section: state.activeSection,
                    visitor_map_category_id: firstCat?.id || null,
                    name: '新規スポット',
                    sub_category: '会場内',
                    description: '取扱品目・紹介文を入力',
                    pin_x: pos.x,
                    pin_y: pos.y,
                },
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
        if (!spot || !state.canEdit) return;
        const ok = await confirmDialog(`#${spot.pin_number} ${spot.name} を削除しますか？`, {
            variant: 'danger',
            confirmText: '削除する',
        });
        if (!ok) return;
        try {
            setStatus('削除中...');
            const res = await requestJson(`${state.routes.spotsBaseUrl}/${spot.id}`, { method: 'DELETE' });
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
            const res = await requestJson(state.routes.facilitiesStore, {
                method: 'POST',
                body: {
                    map_section: state.activeSection,
                    facility_kind: kindSelect?.value || 'toilet',
                    pos_x: pos.x,
                    pos_y: pos.y,
                },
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
            const res = await requestJson(`${state.routes.facilitiesBaseUrl}/${fac.id}`, {
                method: 'PUT',
                body: {
                    facility_kind: inspFacKind?.value,
                    label: inspFacLabel?.value,
                    map_section: inspFacSection?.value,
                },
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
        if (!fac || !state.canEdit) return;
        const ok = await confirmDialog(`施設「${fac.label}」を削除しますか？`, {
            variant: 'danger',
            confirmText: '削除する',
        });
        if (!ok) return;
        try {
            const res = await requestJson(`${state.routes.facilitiesBaseUrl}/${fac.id}`, { method: 'DELETE' });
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
            await requestJson(state.routes.categoriesStore, {
                method: 'POST',
                body: {
                    code: `custom_${Date.now()}`,
                    name,
                    color_hex: colorInput?.value || '#0D9488',
                },
            });
            if (nameInput) nameInput.value = '';
            const refreshed = await requestJson(state.routes.data, { method: 'GET' });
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
