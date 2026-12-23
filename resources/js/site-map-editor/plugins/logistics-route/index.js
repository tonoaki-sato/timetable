import { loadSvgMap } from '../../../shared/svg-map-viewport.js';
import { createShellContext } from '../../core/shell.js';
import { createLogisticsApi } from './api.js';
import { createLogisticsHistory } from './history.js';
import { createLogisticsInspector } from './inspector.js';
import { createLogisticsInteractions } from './interactions.js';
import { createLogisticsRenderer } from './renderer.js';

export function initLogisticsRoutePlugin(appEl) {
    const shell = createShellContext(appEl);
    const { payload } = shell;

    const dom = {
        ...shell.dom,
        modeButtons: document.querySelectorAll('.logistics-mode-btn'),
        btnUndoVertex: document.getElementById('btn-logistics-undo-vertex'),
        btnFinishRoute: document.getElementById('btn-logistics-finish-route'),
        btnCancelRoute: document.getElementById('btn-logistics-cancel-route'),
        btnUndo: document.getElementById('btn-logistics-undo'),
        btnRedo: document.getElementById('btn-logistics-redo'),
        btnDeleteSelected: document.getElementById('btn-logistics-delete-selected'),
        btnToggleSnap: document.getElementById('btn-logistics-toggle-snap'),
        btnToggleBooths: document.getElementById('btn-logistics-toggle-booths'),
        btnToggleEqBadges: document.getElementById('btn-logistics-toggle-eq-badges'),
        selectPdfScope: document.getElementById('select-logistics-pdf-scope'),
        btnClearAll: document.getElementById('btn-logistics-clear-all'),
        btnAddRoute: document.getElementById('btn-logistics-add-route'),

        leftTabBtns: document.querySelectorAll('.logistics-left-tab-btn'),
        tabPanelRoutes: document.getElementById('tab-panel-logistics-routes'),
        tabPanelPoints: document.getElementById('tab-panel-logistics-points'),
        tabPanelCallouts: document.getElementById('tab-panel-logistics-callouts'),
        routesCountEl: document.getElementById('logistics-routes-count'),
        pointsCountEl: document.getElementById('logistics-points-count'),
        calloutsCountEl: document.getElementById('logistics-callouts-count'),
        phaseFilterChips: document.querySelectorAll('.logistics-phase-chip'),
        routesListEl: document.getElementById('logistics-routes-list'),
        locationPaletteEl: document.getElementById('logistics-location-palette'),
        pointPaletteItems: document.querySelectorAll('.logistics-point-palette-item'),
        pointsListEl: document.getElementById('logistics-points-list'),
        calloutTemplateBtns: document.querySelectorAll('.logistics-callout-template-btn'),
        calloutsListEl: document.getElementById('logistics-callouts-list'),

        inspBadge: document.getElementById('logistics-insp-badge'),
        inspEmpty: document.getElementById('logistics-insp-empty'),
        sumRoutesEl: document.getElementById('logistics-sum-routes'),
        sumPointsEl: document.getElementById('logistics-sum-points'),
        sumCalloutsEl: document.getElementById('logistics-sum-callouts'),
        sumEqLinesEl: document.getElementById('logistics-sum-equipment-lines'),

        inspRouteForm: document.getElementById('logistics-insp-route-form'),
        inspRouteStepBadge: document.getElementById('insp-route-step-badge'),
        inspRouteVertexCount: document.getElementById('insp-route-vertex-count'),
        btnRouteAppendVertex: document.getElementById('btn-logistics-route-append-vertex'),
        btnRouteReverseClone: document.getElementById('btn-logistics-route-reverse-clone'),
        btnRouteDuplicate: document.getElementById('btn-logistics-route-duplicate'),
        btnRouteResetLabel: document.getElementById('btn-logistics-route-reset-label'),
        inspRouteTitle: document.getElementById('insp-route-title'),
        inspRouteDirection: document.getElementById('insp-route-direction'),
        inspRouteDayPhase: document.getElementById('insp-route-day-phase'),
        inspRouteStartTime: document.getElementById('insp-route-start-time'),
        inspRouteEndTime: document.getElementById('insp-route-end-time'),
        inspRouteOperatorLabel: document.getElementById('insp-route-operator-label'),
        inspRouteTimingNote: document.getElementById('insp-route-timing-note'),
        inspRouteFromPoint: document.getElementById('insp-route-from-point'),
        inspRouteToPoint: document.getElementById('insp-route-to-point'),
        inspRouteColor: document.getElementById('insp-route-color'),
        inspRouteSwatches: document.querySelectorAll('.insp-route-swatch'),
        inspRouteStrokeStyle: document.getElementById('insp-route-stroke-style'),
        inspRouteStrokeWidth: document.getElementById('insp-route-stroke-width'),
        inspRouteNotes: document.getElementById('insp-route-notes'),
        inspRouteStorageEqQuick: document.getElementById('insp-route-storage-eq-quick'),
        inspRouteEquipmentsRows: document.getElementById('insp-route-equipments-rows'),
        inspRouteEqShowAll: document.getElementById('insp-route-eq-show-all'),
        inspRouteEqSearch: document.getElementById('insp-route-eq-search'),
        inspEqTypeChips: document.querySelectorAll('.insp-eq-type-chip'),
        inspRouteEqAddSelect: document.getElementById('insp-route-eq-add-select'),
        inspRouteEqAddQty: document.getElementById('insp-route-eq-add-qty'),
        btnRouteEqAdd: document.getElementById('btn-route-eq-add'),
        btnRouteAddCallout: document.getElementById('btn-logistics-route-add-callout'),
        btnRouteDelete: document.getElementById('btn-logistics-route-delete'),

        inspPointForm: document.getElementById('logistics-insp-point-form'),
        inspPointType: document.getElementById('insp-point-type'),
        inspPointLabel: document.getElementById('insp-point-label'),
        inspPointLocation: document.getElementById('insp-point-location'),
        inspPointLocationInfo: document.getElementById('insp-point-location-info'),
        inspPointColor: document.getElementById('insp-point-color'),
        inspPointNotes: document.getElementById('insp-point-notes'),
        btnPointAddCallout: document.getElementById('btn-logistics-point-add-callout'),
        btnPointDelete: document.getElementById('btn-logistics-point-delete'),

        inspCalloutForm: document.getElementById('logistics-insp-callout-form'),
    };

    const state = {
        scale: 1.0,
        x: 0,
        y: 0,
        svgWidth: shell.svgWidth,
        svgHeight: shell.svgHeight,
        toolMode: 'select',
        spacePressed: false,
        isPanning: false,
        panMoved: false,
        panBySpace: false,
        panDownClientX: 0,
        panDownClientY: 0,
        panStartX: 0,
        panStartY: 0,
        activePhaseFilter: 'all',
        eqTypeFilter: 'all',
        snapEnabled: true,
        showBooths: false,
        showEqBadges: true,
        pdfScope: 'all',
        selected: null,
        drawingWaypoints: [],
        draftFromPointId: null,
        draftToPointId: null,
        dragState: null,
        pendingPointType: 'storage',
        pendingPointLabel: '保管拠点',
        pendingPointColor: '#0f766e',
        pendingLocationId: null,
        pendingPointNotes: null,
        pendingCalloutTemplate: null,
        undoStack: [],
        redoStack: [],
        isApplyingHistory: false,
        routes: Array.isArray(payload.routes) ? payload.routes : [],
        points: Array.isArray(payload.points) ? payload.points : [],
        callouts: Array.isArray(payload.callouts) ? payload.callouts : [],
        boothPlacements: Array.isArray(payload.booth_placements) ? payload.booth_placements : [],
        editionEquipments: Array.isArray(payload.edition_equipments) ? payload.edition_equipments : [],
        allEquipments: Array.isArray(payload.all_equipments) ? payload.all_equipments : [],
        locations: Array.isArray(payload.locations) ? payload.locations : [],
        pointTypes: Array.isArray(payload.point_types) ? payload.point_types : [],
        toastTimer: null,
    };

    const ctx = {
        dom,
        config: shell.config,
        state,
    };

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
