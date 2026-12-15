import { loadSvgMap } from '../../../shared/svg-map-viewport.js';
import { createConeMapApi } from './api.js';
import { createConeEditorContext } from './context.js';
import { createConeMapHistory } from './history.js';
import { createConeMapInspector } from './inspector.js';
import { createConeMapInteractions } from './interactions.js';
import { createConeMapRenderer } from './svg-renderer.js';

export function initConePlugin(appEl) {
    const ctx = createConeEditorContext(appEl);
    const deps = {};

    deps.inspector = createConeMapInspector(ctx, deps);
    deps.history = createConeMapHistory(ctx, deps);
    deps.api = createConeMapApi(ctx, deps);
    deps.interactions = createConeMapInteractions(ctx, deps);

    deps.renderer = createConeMapRenderer(ctx, {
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
