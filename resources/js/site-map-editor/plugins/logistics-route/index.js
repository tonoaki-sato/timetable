import { loadSvgMap } from '../../../shared/svg-map-viewport.js';
import { createShellContext } from '../../core/shell.js';
import { createLogisticsApi } from './api.js';
import { createLogisticsInspector } from './inspector.js';
import { createLogisticsInteractions } from './interactions.js';
import { createLogisticsRenderer } from './renderer.js';

export function initLogisticsRoutePlugin(appEl) {
    const shell = createShellContext(appEl);
    const { payload } = shell;

    const dom = {
        ...shell.dom,
        modeButtons: document.querySelectorAll('.logistics-mode-btn'),
        btnFinishRoute: document.getElementById('btn-logistics-finish-route'),
        btnCancelRoute: document.getElementById('btn-logistics-cancel-route'),
        btnDeleteSelected: document.getElementById('btn-logistics-delete-selected'),
        btnToggleBooths: document.getElementById('btn-logistics-toggle-booths'),
        btnToggleEqBadges: document.getElementById('btn-logistics-toggle-eq-badges'),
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
        pointPaletteItems: document.querySelectorAll('.logistics-point-palette-item'),
        pointsListEl: document.getElementById('logistics-points-list'),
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
        inspRouteTitle: document.getElementById('insp-route-title'),
        inspRouteDirection: document.getElementById('insp-route-direction'),
        inspRouteDayPhase: document.getElementById('insp-route-day-phase'),
        inspRouteStartTime: document.getElementById('insp-route-start-time'),
        inspRouteEndTime: document.getElementById('insp-route-end-time'),
        inspRouteTimingNote: document.getElementById('insp-route-timing-note'),
        inspRouteFromPoint: document.getElementById('insp-route-from-point'),
        inspRouteToPoint: document.getElementById('insp-route-to-point'),
        inspRouteColor: document.getElementById('insp-route-color'),
        inspRouteSwatches: document.querySelectorAll('.insp-route-swatch'),
        inspRouteStrokeStyle: document.getElementById('insp-route-stroke-style'),
        inspRouteStrokeWidth: document.getElementById('insp-route-stroke-width'),
        inspRouteNotes: document.getElementById('insp-route-notes'),
        inspRouteEquipmentsRows: document.getElementById('insp-route-equipments-rows'),
        inspRouteEqAddSelect: document.getElementById('insp-route-eq-add-select'),
        inspRouteEqAddQty: document.getElementById('insp-route-eq-add-qty'),
        btnRouteEqAdd: document.getElementById('btn-route-eq-add'),
        btnRouteAddCallout: document.getElementById('btn-logistics-route-add-callout'),
        btnRouteDelete: document.getElementById('btn-logistics-route-delete'),

        inspPointForm: document.getElementById('logistics-insp-point-form'),
        inspPointType: document.getElementById('insp-point-type'),
        inspPointLabel: document.getElementById('insp-point-label'),
        inspPointLocation: document.getElementById('insp-point-location'),
        inspPointColor: document.getElementById('insp-point-color'),
        inspPointNotes: document.getElementById('insp-point-notes'),
        btnPointAddCallout: document.getElementById('btn-logistics-point-add-callout'),
        btnPointDelete: document.getElementById('btn-logistics-point-delete'),

        inspCalloutForm: document.getElementById('logistics-insp-callout-form'),
        inspCalloutTitle: document.getElementById('insp-logistics-callout-title'),
        inspCalloutBody: document.getElementById('insp-logistics-callout-body'),
        inspCalloutColorBtns: document.querySelectorAll('.insp-logistics-callout-color-btn'),
        inspCalloutFontSize: document.getElementById('insp-logistics-callout-font-size'),
        inspCalloutWidth: document.getElementById('insp-logistics-callout-width'),
        inspCalloutHeight: document.getElementById('insp-logistics-callout-height'),
        inspCalloutTargetWrap: document.getElementById('insp-logistics-callout-target-wrap'),
        btnCalloutUnlink: document.getElementById('btn-logistics-callout-unlink'),
        btnCalloutDelete: document.getElementById('btn-logistics-callout-delete'),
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
        showBooths: false,
        showEqBadges: true,
        selected: null,
        drawingWaypoints: [],
        dragState: null,
        pendingPointType: 'warehouse',
        pendingPointLabel: '倉庫',
        pendingPointColor: '#d97706',
        routes: Array.isArray(payload.routes) ? payload.routes : [],
        points: Array.isArray(payload.points) ? payload.points : [],
        callouts: Array.isArray(payload.callouts) ? payload.callouts : [],
        boothPlacements: Array.isArray(payload.booth_placements) ? payload.booth_placements : [],
        editionEquipments: Array.isArray(payload.edition_equipments) ? payload.edition_equipments : [],
        toastTimer: null,
    };

    const ctx = {
        dom,
        config: shell.config,
        state,
    };

    const deps = {};
    deps.api = createLogisticsApi(ctx, deps);
    deps.inspector = createLogisticsInspector(ctx, deps);
    deps.interactions = createLogisticsInteractions(ctx, deps);
    deps.renderer = createLogisticsRenderer(ctx, {
        onRouteMouseDown: (e, r) => deps.interactions.onRouteMouseDown(e, r),
        onVertexMouseDown: (e, r, idx) => deps.interactions.onVertexMouseDown(e, r, idx),
        onVertexDblClick: (e, r, idx) => deps.interactions.onVertexDblClick(e, r, idx),
        onSegmentInsertVertex: (e, r, segIdx) => deps.interactions.onSegmentInsertVertex(e, r, segIdx),
        onPointMouseDown: (e, pt) => deps.interactions.onPointMouseDown(e, pt),
        onCalloutMouseDown: (e, c) => deps.interactions.onCalloutMouseDown(e, c),
        onCalloutAnchorMouseDown: (e, c) => deps.interactions.onCalloutAnchorMouseDown(e, c),
    });

    deps.inspector.bindInspectorEvents();
    deps.interactions.bindEvents();

    loadSvgMap(ctx, () => {
        deps.renderer.renderAll();
        deps.inspector.syncLeftLists();
        deps.inspector.updateInspector();
    });
}
