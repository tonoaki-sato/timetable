import { getSvgCoords, loadSvgMap } from '../../../shared/svg-map-viewport.js';
import { createPlacementApi } from './api.js';
import { createBoothEditorContext } from './context.js';
import { createHistory } from './history.js';
import { renderHygieneCirclesAndCheck } from './hygiene.js';
import { createInspector } from './inspector.js';
import { createInteractions } from './interactions.js';
import { createSvgRenderer } from './svg-renderer.js';

export function initBoothFacilityPlugin(appEl, options = {}) {
    const ctx = createBoothEditorContext(appEl);
    ctx.prefetchedSvgPromise = options.prefetchedSvgPromise || null;
    ctx.getSvgCoords = (clientX, clientY) => getSvgCoords(ctx, clientX, clientY);

    const deps = {};
    deps.inspector = createInspector(ctx, deps);
    deps.history = createHistory(ctx, deps);
    deps.api = createPlacementApi(ctx, deps);
    deps.interactions = createInteractions(ctx, deps);

    deps.renderer = createSvgRenderer(ctx, {
        onNodeMouseDown: (e, placement) => deps.interactions.handleNodeMouseDown(e, 'placement', placement),
        onNodeDblClick: (e, placement) => {
            e.stopPropagation();
            if (ctx.state.spacePressed) return;
            deps.inspector.openInlineTextEditor(placement);
        },
        onNodeMouseEnter: (e, placement) => deps.inspector.showHoverTooltip(e, placement),
        onNodeMouseMove: (e) => deps.inspector.moveHoverTooltip(e),
        onNodeMouseLeave: () => deps.inspector.hideHoverTooltip(),
        onCalloutMouseDown: (e, callout) => deps.interactions.handleNodeMouseDown(e, 'callout', callout),
        onCalloutAnchorMouseDown: (e, callout) => deps.interactions.handleCalloutAnchorMouseDown(e, callout),
        onCalloutResizeMouseDown: (e, callout) => deps.interactions.handleCalloutResizeMouseDown(e, callout),
        onCalloutDblClick: (e, callout) => {
            e.stopPropagation();
            if (ctx.state.spacePressed) return;
            deps.inspector.openInlineCalloutEditor(callout);
        },
        onCalloutMouseEnter: (e, callout) => deps.inspector.showCalloutHoverTooltip(e, callout),
        onAfterRenderAll: () => {
            renderHygieneCirclesAndCheck(ctx);
            deps.inspector.updateInspector();
            deps.inspector.syncSidebarMasters();
            deps.inspector.syncSidebarCallouts();
        },
    });

    deps.inspector.bindInspectorEvents();
    deps.api.bindBaseMapAndClearActions();
    deps.interactions.bindInteractionEvents();

    loadSvgMap(ctx, () => {
        deps.renderer.renderAllPlacements();
        deps.interactions.handleInitialUrlIntent();
    });
}
