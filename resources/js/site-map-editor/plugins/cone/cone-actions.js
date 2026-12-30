import { BARRICADE_SPECS } from './constants.js';
import { showToast } from './context.js';

/**
 * コーン図 複製・整列アクション
 */
export async function duplicateSelected(ctx, deps) {
    const { scaleRatio } = ctx.config;
    if (ctx.state.selectedItems.size !== 1) return;
    const { kind, id } = [...ctx.state.selectedItems.values()][0];
    const entity = deps.inspector.findEntity(kind, id);
    if (!entity) return;

    if (kind === 'cone') {
        await deps.api.createCone(
            {
                pos_x: Math.round((parseFloat(entity.pos_x) + 2.0 * scaleRatio) * 100) / 100,
                pos_y: parseFloat(entity.pos_y),
                color: entity.color,
                label: entity.label || null,
                notes: entity.notes || null,
            },
            true,
        );
    } else if (kind === 'barricade') {
        const spec = BARRICADE_SPECS[entity.barricade_type] || BARRICADE_SPECS.type_a;
        const rad = ((parseInt(entity.rotation, 10) || 0) * Math.PI) / 180;
        const step = spec.lengthM * scaleRatio;
        await deps.api.createBarricade(
            {
                barricade_type: entity.barricade_type,
                pos_x: Math.round((parseFloat(entity.pos_x) + Math.cos(rad) * step) * 100) / 100,
                pos_y: Math.round((parseFloat(entity.pos_y) + Math.sin(rad) * step) * 100) / 100,
                rotation: parseInt(entity.rotation, 10) || 0,
                label: entity.label || null,
                notes: entity.notes || null,
            },
            true,
        );
    } else if (kind === 'callout') {
        await deps.api.createCallout(
            {
                show_leader: entity.show_leader !== false,
                anchor_x: Math.round((parseFloat(entity.anchor_x) + 18) * 100) / 100,
                anchor_y: Math.round((parseFloat(entity.anchor_y) + 18) * 100) / 100,
                box_x: Math.round((parseFloat(entity.box_x) + 18) * 100) / 100,
                box_y: Math.round((parseFloat(entity.box_y) + 18) * 100) / 100,
                box_width: parseFloat(entity.box_width) || 76,
                box_height: parseFloat(entity.box_height) || 28,
                title: entity.title || null,
                body: entity.body || '注意事項',
                color_theme: entity.color_theme || 'amber',
                font_size: entity.font_size || null,
            },
            true,
        );
    }
}

export async function alignSelectedCones(ctx, deps, mode) {
    const { scaleRatio } = ctx.config;
    const cones = [...ctx.state.selectedItems.values()]
        .filter((s) => s.kind === 'cone')
        .map((s) => deps.inspector.findEntity('cone', s.id))
        .filter(Boolean);
    if (cones.length < 2) return;

    const before = cones.map((c) => ({ id: c.id, pos_x: c.pos_x, pos_y: c.pos_y }));
    const items = [];

    if (mode === 'left') {
        const minX = Math.min(...cones.map((c) => parseFloat(c.pos_x)));
        cones.forEach((c) => items.push({ id: c.id, pos_x: minX, pos_y: c.pos_y }));
    } else if (mode === 'top') {
        const minY = Math.min(...cones.map((c) => parseFloat(c.pos_y)));
        cones.forEach((c) => items.push({ id: c.id, pos_x: c.pos_x, pos_y: minY }));
    } else if (mode === '2m') {
        const dxTotal = Math.max(...cones.map((c) => parseFloat(c.pos_x))) - Math.min(...cones.map((c) => parseFloat(c.pos_x)));
        const dyTotal = Math.max(...cones.map((c) => parseFloat(c.pos_y))) - Math.min(...cones.map((c) => parseFloat(c.pos_y)));
        const horizontal = dxTotal >= dyTotal;
        const sorted = [...cones].sort((a, b) => (horizontal ? a.pos_x - b.pos_x : a.pos_y - b.pos_y));
        const step = 2.0 * scaleRatio;
        const baseX = parseFloat(sorted[0].pos_x);
        const baseY = parseFloat(sorted[0].pos_y);
        sorted.forEach((c, idx) => {
            items.push({
                id: c.id,
                pos_x: horizontal ? Math.round((baseX + idx * step) * 100) / 100 : baseX,
                pos_y: horizontal ? baseY : Math.round((baseY + idx * step) * 100) / 100,
            });
        });
    }

    await deps.api.bulkUpdateCones(items, true, before);
    showToast(ctx, '整列を適用しました');
}
