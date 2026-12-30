import { updateTransform } from '../../../shared/svg-map-viewport.js';
import { itemKey, showToast } from './context.js';
import { isAlongStreet } from './snap.js';

/**
 * ブース・設備配置図 連番隣接配置・吹き出し複製・整列・フォーカス・URL意図処理
 */
export function createPlacementActions(ctx, deps, { setPendingMaster }) {
    function parseCodeParts(code) {
        const m = String(code || '').trim().toUpperCase().match(/^([A-Z-]+?)0*(\d+)(?:-(\d+))?$/);
        if (!m) return null;
        return { prefix: m[1], number: parseInt(m[2], 10), sub: m[3] ? parseInt(m[3], 10) : 0 };
    }

    function findNextUnplacedMasterMeta(currentMeta) {
        if (!currentMeta) return null;
        const usedIds = new Set(ctx.state.placements.map((p) => Number(p.booth_facility_master_id)));
        const unplacedMetas = Object.values(ctx.mastersMeta || {}).filter((m) => !usedIds.has(Number(m.id)));
        if (unplacedMetas.length === 0) return null;

        return unplacedMetas.find((m) => m.area_id === currentMeta.area_id) || unplacedMetas[0] || null;
    }

    function suggestNextPlacementCode(sourceCode) {
        const parsed = parseCodeParts(sourceCode);
        if (!parsed) return null;
        const usedCodes = new Set(
            ctx.state.placements
                .map((p) => String(p.code || '').trim().toUpperCase())
                .filter(Boolean),
        );
        let num = parsed.number + 1;
        while (num <= 999) {
            const candidate = `${parsed.prefix}${String(num).padStart(2, '0')}`;
            if (!usedCodes.has(candidate)) {
                return candidate;
            }
            num += 1;
        }
        return null;
    }

    async function duplicateSelectedCallout(src) {
        const created = await deps.api.apiCreateCallout(
            {
                show_leader: src.show_leader !== false,
                anchor_x: Math.round((parseFloat(src.anchor_x) + 18) * 100) / 100,
                anchor_y: Math.round((parseFloat(src.anchor_y) + 18) * 100) / 100,
                box_x: Math.round((parseFloat(src.box_x) + 18) * 100) / 100,
                box_y: Math.round((parseFloat(src.box_y) + 18) * 100) / 100,
                box_width: parseFloat(src.box_width) || 76,
                box_height: parseFloat(src.box_height) || 28,
                title: src.title || null,
                body: src.body || '注意事項',
                color_theme: src.color_theme || 'amber',
                font_size: src.font_size || null,
            },
            true,
        );
        if (created) {
            showToast(ctx, '吹き出し・メモを複製しました');
        }
    }

    async function placeNextAdjacent() {
        if (ctx.state.selectedItems.size !== 1) return;
        const sel = [...ctx.state.selectedItems.values()][0];
        if (sel.kind === 'callout') {
            const srcCallout = ctx.state.callouts.find((c) => c.id === sel.id);
            if (srcCallout) await duplicateSelectedCallout(srcCallout);
            return;
        }
        const src = ctx.state.placements.find((p) => p.id === sel.id);
        if (!src) return;

        const srcMeta = ctx.mastersMeta?.[String(src.booth_facility_master_id)];
        const nextMeta = findNextUnplacedMasterMeta(srcMeta);
        if (!nextMeta) {
            showToast(ctx, '隣接配置できる次の未配置マスターが見つかりません');
            return;
        }

        const srcW = parseFloat(src.width);
        const srcH = parseFloat(src.height);
        const nextW = parseFloat(nextMeta.default_width) || srcW;
        const nextH = parseFloat(nextMeta.default_height) || srcH;
        const isVerticalColumn = isAlongStreet(parseFloat(src.pos_x), parseFloat(src.pos_y), srcW);
        const newX = isVerticalColumn ? parseFloat(src.pos_x) : parseFloat(src.pos_x) + srcW;
        const newY = isVerticalColumn ? parseFloat(src.pos_y) + srcH : parseFloat(src.pos_y);
        const inStreet = isAlongStreet(newX, newY, nextW);
        const nextCode = suggestNextPlacementCode(src.code);

        const created = await deps.api.apiCreatePlacement(
            {
                booth_facility_master_id: nextMeta.id,
                ...(nextCode ? { code: nextCode } : {}),
                pos_x: Math.round(newX * 100) / 100,
                pos_y: Math.round(newY * 100) / 100,
                width: nextW,
                height: nextH,
                rotation: src.rotation,
                is_rotation_locked: inStreet || src.is_rotation_locked,
            },
            true,
        );
        if (created) {
            const label = created.code ? `${created.code}: ${nextMeta.display_name}` : nextMeta.display_name;
            showToast(ctx, `「${label}」を隣接配置しました`);
        }
    }

    async function alignSelected(mode) {
        const nodes = ctx.state.placements.filter((p) => ctx.state.selectedItems.has(itemKey('placement', p.id)));
        if (nodes.length < 2) return;

        const before = nodes.map((p) => ({ id: p.id, pos_x: p.pos_x, pos_y: p.pos_y }));
        const items = [];

        if (mode === 'left') {
            const minX = Math.min(...nodes.map((n) => parseFloat(n.pos_x)));
            nodes.forEach((n) => items.push({ id: n.id, pos_x: minX, pos_y: n.pos_y }));
        } else if (mode === 'top') {
            const minY = Math.min(...nodes.map((n) => parseFloat(n.pos_y)));
            nodes.forEach((n) => items.push({ id: n.id, pos_x: n.pos_x, pos_y: minY }));
        } else if (mode === 'pack_vert') {
            const sorted = [...nodes].sort((a, b) => parseFloat(a.pos_y) - parseFloat(b.pos_y));
            const baseX = parseFloat(sorted[0].pos_x);
            let curY = parseFloat(sorted[0].pos_y);
            sorted.forEach((n) => {
                items.push({ id: n.id, pos_x: baseX, pos_y: Math.round(curY * 100) / 100 });
                curY += parseFloat(n.height);
            });
        } else if (mode === 'pack_horiz') {
            const sorted = [...nodes].sort((a, b) => parseFloat(a.pos_x) - parseFloat(b.pos_x));
            let curX = parseFloat(sorted[0].pos_x);
            const baseY = parseFloat(sorted[0].pos_y);
            sorted.forEach((n) => {
                items.push({ id: n.id, pos_x: Math.round(curX * 100) / 100, pos_y: baseY });
                curX += parseFloat(n.width);
            });
        }

        await deps.api.apiBulkUpdate(items, true, before);
        showToast(ctx, '整列を適用しました');
    }

    function focusOnPlacement(placement) {
        const { canvasContainer } = ctx.dom;
        if (!placement || !canvasContainer) return;
        deps.inspector.setSingleSelection('placement', placement.id);
        const rect = canvasContainer.getBoundingClientRect();
        ctx.state.scale = 3.0;
        ctx.state.x = rect.width / 2 - (parseFloat(placement.pos_x) + parseFloat(placement.width) / 2) * ctx.state.scale;
        ctx.state.y = rect.height / 2 - (parseFloat(placement.pos_y) + parseFloat(placement.height) / 2) * ctx.state.scale;
        updateTransform(ctx);
    }

    function focusOnCallout(callout) {
        const { canvasContainer } = ctx.dom;
        if (!callout || !canvasContainer) return;
        deps.inspector.setSingleSelection('callout', callout.id);
        const rect = canvasContainer.getBoundingClientRect();
        ctx.state.scale = Math.max(ctx.state.scale || 1.0, 2.2);
        const cx = (parseFloat(callout.box_x) || 0) + (parseFloat(callout.box_width) || 76) / 2;
        const cy = (parseFloat(callout.box_y) || 0) + (parseFloat(callout.box_height) || 28) / 2;
        ctx.state.x = rect.width / 2 - cx * ctx.state.scale;
        ctx.state.y = rect.height / 2 - cy * ctx.state.scale;
        updateTransform(ctx);
    }

    function handleInitialUrlIntent() {
        const params = new URLSearchParams(window.location.search);
        const focusMasterId = params.get('focus_master');
        const placeMasterId = params.get('place_master');

        if (focusMasterId) {
            const target = ctx.state.placements.find((p) => Number(p.booth_facility_master_id) === Number(focusMasterId));
            if (target) {
                focusOnPlacement(target);
            }
            return;
        }

        if (placeMasterId) {
            const mid = Number(placeMasterId);
            const existing = ctx.state.placements.find((p) => Number(p.booth_facility_master_id) === mid);
            if (existing) {
                focusOnPlacement(existing);
                return;
            }
            setPendingMaster(mid);
        }
    }

    return {
        placeNextAdjacent,
        alignSelected,
        focusOnPlacement,
        focusOnCallout,
        handleInitialUrlIntent,
    };
}
