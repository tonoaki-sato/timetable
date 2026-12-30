import { loadSvgMap } from '../../../shared/svg-map-viewport.js';
import { createLogisticsApi } from './api.js';
import { createLogisticsContext } from './context.js';
import { createLogisticsHistory } from './history.js';
import { createLogisticsInspector } from './inspector.js';
import { createLogisticsInteractions } from './interactions.js';
import { createLogisticsRenderer } from './renderer.js';

export function initLogisticsRoutePlugin(appEl, options = {}) {
    const ctx = createLogisticsContext(appEl);
    ctx.prefetchedSvgPromise = options.prefetchedSvgPromise || null;

    const deps = {};
    deps.history = createLogisticsHistory(ctx, deps);
    deps.api = createLogisticsApi(ctx, deps);
    deps.inspector = createLogisticsInspector(ctx, deps);
    deps.interactions = createLogisticsInteractions(ctx, deps);
    deps.renderer = createLogisticsRenderer(ctx, {
        onRouteMouseDown: (e, r) => deps.interactions.onRouteMouseDown(e, r),
        onRouteLabelMouseDown: (e, r) => deps.interactions.onRouteLabelMouseDown(e, r),
        onRouteLabelDblClick: (e, r) => deps.interactions.onRouteLabelDblClick(e, r),
        onRouteHover: (e, r) => deps.interactions.onRouteHover(e, r),
        onVertexMouseDown: (e, r, idx) => deps.interactions.onVertexMouseDown(e, r, idx),
        onVertexDblClick: (e, r, idx) => deps.interactions.onVertexDblClick(e, r, idx),
        onSegmentInsertVertex: (e, r, segIdx) => deps.interactions.onSegmentInsertVertex(e, r, segIdx),
        onPointMouseDown: (e, pt) => deps.interactions.onPointMouseDown(e, pt),
        onPointHover: (e, pt) => deps.interactions.onPointHover(e, pt),
        onHoverLeave: () => deps.interactions.onHoverLeave(),
        onCalloutMouseDown: (e, c) => deps.interactions.onCalloutMouseDown(e, c),
        onCalloutAnchorMouseDown: (e, c) => deps.interactions.onCalloutAnchorMouseDown(e, c),
        onCalloutResizeMouseDown: (e, c) => deps.interactions.onCalloutResizeMouseDown(e, c),
        onCalloutDblClick: (e, c) => {
            e.stopPropagation();
            if (ctx.state.spacePressed) return;
            deps.inspector.openInlineCalloutEditor(c);
        },
    });

    deps.inspector.bindInspectorEvents();
    deps.interactions.bindEvents();

    loadSvgMap(ctx, () => {
        deps.renderer.renderAll();
        deps.inspector.syncLeftLists();
        deps.inspector.updateInspector();
    });
}
