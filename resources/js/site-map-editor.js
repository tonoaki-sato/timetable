import { getSvgCoords, loadSvgMap } from './shared/svg-map-viewport.js';
import { createPlacementApi } from './site-map-editor/api.js';
import { createEditorContext } from './site-map-editor/context.js';
import { createHistory } from './site-map-editor/history.js';
import { renderHygieneCirclesAndCheck } from './site-map-editor/hygiene.js';
import { createInspector } from './site-map-editor/inspector.js';
import { createInteractions } from './site-map-editor/interactions.js';
import { createSvgRenderer } from './site-map-editor/svg-renderer.js';

/**
 * 会場図面エディタ (Site Map Editor) - ブース・設備マスター従属型 3ペイン CADエディタ
 */
document.addEventListener('DOMContentLoaded', () => {
    const appEl = document.getElementById('site-map-editor-app');
    if (!appEl) return;

    const ctx = createEditorContext(appEl);
    ctx.getSvgCoords = (clientX, clientY) => getSvgCoords(ctx, clientX, clientY);

    const deps = {};
    deps.inspector = createInspector(ctx, deps);
    deps.history = createHistory(ctx, deps);
    deps.api = createPlacementApi(ctx, deps);
    deps.interactions = createInteractions(ctx, deps);

    deps.renderer = createSvgRenderer(ctx, {
        onNodeMouseDown: (e, placement) => deps.interactions.handleNodeMouseDown(e, placement),
        onNodeDblClick: (e, placement) => {
            e.stopPropagation();
            if (ctx.state.toolMode === 'pan' || ctx.state.spacePressed) return;
            deps.inspector.openInlineTextEditor(placement);
        },
        onNodeMouseEnter: (e, placement) => deps.inspector.showHoverTooltip(e, placement),
        onNodeMouseMove: (e) => deps.inspector.moveHoverTooltip(e),
        onNodeMouseLeave: () => deps.inspector.hideHoverTooltip(),
        onAfterRenderAll: () => {
            renderHygieneCirclesAndCheck(ctx);
            deps.inspector.updateInspector();
            deps.inspector.syncSidebarMasters();
        },
    });

    deps.inspector.bindInspectorEvents();
    deps.api.bindBaseMapAndClearActions();
    deps.interactions.bindInteractionEvents();

    loadSvgMap(ctx, () => {
        deps.renderer.renderAllPlacements();
        deps.interactions.handleInitialUrlIntent();
    });
});
