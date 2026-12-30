import { loadSvgMap } from '../../../shared/svg-map-viewport.js';
import { createSiteMapConeApi } from './api.js';
import { createConeEditorContext } from './context.js';
import { createSiteMapConeHistory } from './history.js';
import { createSiteMapConeInspector } from './inspector.js';
import { createSiteMapConeInteractions } from './interactions.js';
import { createSiteMapConeRenderer } from './svg-renderer.js';

export function initConePlugin(appEl, options = {}) {
    const ctx = createConeEditorContext(appEl);
    ctx.prefetchedSvgPromise = options.prefetchedSvgPromise || null;
    const deps = {};

    deps.inspector = createSiteMapConeInspector(ctx, deps);
    deps.history = createSiteMapConeHistory(ctx, deps);
    deps.api = createSiteMapConeApi(ctx, deps);
    deps.interactions = createSiteMapConeInteractions(ctx, deps);

    deps.renderer = createSiteMapConeRenderer(ctx, {
        onNodeMouseDown: (e, kind, entity) => deps.interactions.handleNodeMouseDown(e, kind, entity),
        onNodeDblClick: (e, kind, entity) => deps.interactions.handleNodeDblClick(e, kind, entity),
        onCalloutAnchorMouseDown: (e, callout) => deps.interactions.handleCalloutAnchorMouseDown(e, callout),
        onNodeMouseEnter: (e, kind, entity) => deps.inspector.showHoverTooltip(e, kind, entity),
        onNodeMouseMove: (e) => deps.inspector.moveHoverTooltip(e),
        onNodeMouseLeave: () => deps.inspector.hideHoverTooltip(),
        onAfterRenderAll: () => {
            deps.inspector.updateSummaryAndInspector();
            deps.inspector.syncCalloutsList();
        },
    });

    deps.inspector.bindInspectorEvents();
    deps.api.bindClearAndBaseMapActions();
    deps.interactions.bindInteractionEvents();

    loadSvgMap(ctx, () => {
        deps.inspector.syncExportPdfUrl();
        deps.renderer.renderAll();
    });
}
