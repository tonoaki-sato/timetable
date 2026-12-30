import { BAR_STYLES } from './constants.js';
import { selectionKey } from './context.js';
import { populateBarGroup, populateBarricadeGroup, populateConeGroup } from './svg-shapes.js';
import { populateCalloutGroup as sharedPopulateCalloutGroup } from '../../shared/callout-renderer.js';
import { createSvgEl, renderBoothReferenceLayer as renderSharedBoothReference } from '../../shared/svg-dom.js';
import { getSvgCoords } from '../../../shared/svg-map-viewport.js';

export { createSvgEl };

export function ensureLayers(ctx) {
    const svg = ctx.dom.svgContainer.querySelector('svg');
    if (!svg) return null;

    let root = svg.querySelector('#site-map-cones-layer');
    if (!root) {
        root = createSvgEl('g', { id: 'site-map-cones-layer' });
        svg.appendChild(root);

        [
            'layer-booth-reference',
            'layer-cone-bars',
            'layer-barricades',
            'layer-cones',
            'layer-callouts',
            'layer-overlays',
        ].forEach((id) => {
            root.appendChild(createSvgEl('g', { id }));
        });
    }

    return {
        booths: root.querySelector('#layer-booth-reference'),
        bars: root.querySelector('#layer-cone-bars'),
        barricades: root.querySelector('#layer-barricades'),
        cones: root.querySelector('#layer-cones'),
        callouts: root.querySelector('#layer-callouts'),
        overlays: root.querySelector('#layer-overlays'),
    };
}

export function findNodeElement(ctx, kind, id) {
    return ctx.dom.svgContainer?.querySelector(`g.site-map-cone-node[data-node-kind="${kind}"][data-node-id="${id}"]`) || null;
}

function renderBoothReferenceLayer(ctx, layer) {
    renderSharedBoothReference(layer, ctx.state.boothPlacements, {
        visible: ctx.state.showBooths,
        opacity: '0.45',
        fontSize: '4px',
    });
}

function renderConeCalloutGroup(ctx, g, callout) {
    const isSelected = ctx.state.selectedItems.has(selectionKey('callout', callout.id));
    const showHandles = isSelected && ctx.state.selectedItems.size === 1;
    sharedPopulateCalloutGroup(g, callout, isSelected, { showHandles, interactive: true });
}

export function createSiteMapConeRenderer(ctx, hooks) {
    function renderNode(kind, item) {
        const layers = ensureLayers(ctx);
        if (!layers) return;

        const targetLayer =
            kind === 'bar'
                ? layers.bars
                : kind === 'barricade'
                    ? layers.barricades
                    : kind === 'cone'
                        ? layers.cones
                        : layers.callouts;

        let g = findNodeElement(ctx, kind, item.id);
        const populate = () => {
            if (kind === 'bar') populateBarGroup(ctx, g, item);
            else if (kind === 'barricade') populateBarricadeGroup(ctx, g, item);
            else if (kind === 'cone') populateConeGroup(ctx, g, item);
            else renderConeCalloutGroup(ctx, g, item);
        };

        if (g) {
            if (g.parentNode !== targetLayer) targetLayer.appendChild(g);
            populate();
            return;
        }

        const itemId = item.id;
        const resolveCurrent = () => {
            const list =
                kind === 'bar'
                    ? ctx.state.bars
                    : kind === 'barricade'
                        ? ctx.state.barricades
                        : kind === 'cone'
                            ? ctx.state.cones
                            : ctx.state.callouts;
            return list.find((it) => it.id === itemId) || item;
        };

        g = createSvgEl('g', {
            class: 'site-map-cone-node cursor-pointer select-none',
            'data-node-kind': kind,
            'data-node-id': itemId,
        });
        populate();

        if (kind === 'callout') {
            g.addEventListener('mousedown', (e) => {
                const role = e.target?.closest?.('[data-callout-role]')?.dataset?.calloutRole;
                const current = resolveCurrent();
                if (role === 'anchor') {
                    if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
                    e.stopPropagation();
                    hooks.onCalloutAnchorMouseDown(e, current);
                } else if (role === 'resize') {
                    if (e.button !== 0 || ctx.state.toolMode !== 'select' || ctx.state.spacePressed) return;
                    e.stopPropagation();
                    const sc = getSvgCoords(ctx, e.clientX, e.clientY);
                    ctx.state.calloutResizeId = current.id;
                    ctx.state.calloutResizeStartSvgX = sc.x;
                    ctx.state.calloutResizeStartSvgY = sc.y;
                    ctx.state.calloutResizeOrig = {
                        bw: Math.max(20, parseFloat(current.box_width) || 76),
                        bh: Math.max(12, parseFloat(current.box_height) || 28),
                    };
                } else {
                    hooks.onNodeMouseDown(e, 'callout', current);
                }
            });
        } else {
            g.addEventListener('mousedown', (e) => hooks.onNodeMouseDown(e, kind, resolveCurrent()));
        }
        g.addEventListener('dblclick', (e) => hooks.onNodeDblClick(e, kind, resolveCurrent()));
        g.addEventListener('mouseenter', (e) => hooks.onNodeMouseEnter(e, kind, resolveCurrent()));
        g.addEventListener('mousemove', (e) => hooks.onNodeMouseMove(e));
        g.addEventListener('mouseleave', () => hooks.onNodeMouseLeave());

        targetLayer.appendChild(g);
    }

    function renderConnectedBarsForCone(coneId) {
        ctx.state.bars
            .filter((b) => b.start_cone_id === coneId || b.end_cone_id === coneId)
            .forEach((b) => renderNode('bar', b));
    }

    function renderCalloutsForTarget(kind, targetId) {
        ctx.state.callouts
            .filter((c) => (kind === 'cone' ? c.target_cone_id === targetId : c.target_barricade_id === targetId))
            .forEach((c) => renderNode('callout', c));
    }

    function renderBoothReference() {
        const layers = ensureLayers(ctx);
        if (!layers) return;
        renderBoothReferenceLayer(ctx, layers.booths);
    }

    function renderAll() {
        const layers = ensureLayers(ctx);
        if (!layers) return;

        renderBoothReferenceLayer(ctx, layers.booths);
        layers.bars.innerHTML = '';
        layers.barricades.innerHTML = '';
        layers.cones.innerHTML = '';
        layers.callouts.innerHTML = '';

        ctx.state.bars.forEach((b) => renderNode('bar', b));
        ctx.state.barricades.forEach((b) => renderNode('barricade', b));
        ctx.state.cones.forEach((c) => renderNode('cone', c));
        ctx.state.callouts.forEach((c) => renderNode('callout', c));

        hooks.onAfterRenderAll();
    }

    function clearOverlays() {
        const layers = ensureLayers(ctx);
        if (layers) layers.overlays.innerHTML = '';
    }

    function renderLinePreview(points, barStyleKey) {
        const layers = ensureLayers(ctx);
        if (!layers) return;
        layers.overlays.innerHTML = '';

        const style = BAR_STYLES[barStyleKey] || BAR_STYLES.yellow_black;
        for (let i = 0; i < points.length - 1; i++) {
            layers.overlays.appendChild(
                createSvgEl('line', {
                    x1: points[i].x,
                    y1: points[i].y,
                    x2: points[i + 1].x,
                    y2: points[i + 1].y,
                    stroke: style.primary,
                    'stroke-width': '2.2',
                    'stroke-dasharray': '2 1',
                    'pointer-events': 'none',
                }),
            );
        }

        points.forEach((pt, idx) => {
            layers.overlays.appendChild(
                createSvgEl('circle', {
                    cx: pt.x,
                    cy: pt.y,
                    r: idx === 0 || idx === points.length - 1 ? '3.2' : '2.6',
                    fill: '#4f46e5',
                    stroke: '#ffffff',
                    'stroke-width': '0.9',
                    'pointer-events': 'none',
                }),
            );
        });
    }

    function drawGuideLine(x1, y1, x2, y2) {
        const layers = ensureLayers(ctx);
        if (!layers) return;
        layers.overlays.appendChild(
            createSvgEl('line', {
                x1,
                y1,
                x2,
                y2,
                stroke: '#06b6d4',
                'stroke-width': '0.6',
                'stroke-dasharray': '2 1',
                'pointer-events': 'none',
            }),
        );
    }

    return {
        renderNode,
        renderConnectedBarsForCone,
        renderCalloutsForTarget,
        renderBoothReference,
        renderAll,
        clearOverlays,
        renderLinePreview,
        drawGuideLine,
    };
}
