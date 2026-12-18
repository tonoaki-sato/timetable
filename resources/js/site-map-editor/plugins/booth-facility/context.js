import { createShellContext, setSaveStatus, showEditorToast, updateModeBanner } from '../../core/shell.js';

export function itemKey(kind, id) {
    return `${kind}:${id}`;
}

/**
 * ブース・設備配置図プラグイン コンテキスト
 */
export function createBoothEditorContext(appEl) {
    const shell = createShellContext(appEl);
    const { payload, config } = shell;

    const dom = {
        ...shell.dom,

        // 上部ツールバー
        modeBtns: document.querySelectorAll('.booth-mode-btn'),
        btnUndo: document.getElementById('btn-undo'),
        btnRedo: document.getElementById('btn-redo'),
        btnPlaceNextAdjacent: document.getElementById('btn-place-next-adjacent'),
        btnRotateSelected: document.getElementById('btn-rotate-selected'),
        btnDeleteSelected: document.getElementById('btn-delete-selected'),
        btnAlignLeft: document.getElementById('btn-align-left'),
        btnAlignTop: document.getElementById('btn-align-top'),
        btnPackVert: document.getElementById('btn-pack-vert'),
        btnPackHoriz: document.getElementById('btn-pack-horiz'),
        btnToggleHygiene: document.getElementById('btn-toggle-hygiene'),
        btnToggleSnap: document.getElementById('btn-toggle-snap'),
        btnClearAllPlacements: document.getElementById('btn-clear-all-placements'),

        // 左ペイン（マスター参照パレット・吹き出し一覧・衛生チェック）
        tabBtnMasters: document.getElementById('tab-btn-booth-masters'),
        tabBtnCallouts: document.getElementById('tab-btn-booth-callouts'),
        tabPanelMasters: document.getElementById('tab-panel-booth-masters'),
        tabPanelCallouts: document.getElementById('tab-panel-booth-callouts'),
        boothCalloutsCount: document.getElementById('booth-callouts-count'),
        boothCalloutsList: document.getElementById('booth-callouts-list'),
        calloutColorBtns: document.querySelectorAll('.booth-palette-callout-color-btn'),
        paletteCountBadge: document.getElementById('palette-count-badge'),
        paletteParticipationFilter: document.getElementById('master-palette-participation-filter'),
        paletteSearch: document.getElementById('master-palette-search'),
        paletteStatusTabs: document.querySelectorAll('#palette-status-tabs .palette-tab-btn'),
        paletteList: document.getElementById('master-palette-list'),
        hygieneStatusPill: document.getElementById('hygiene-status-pill'),
        hygieneAlertsList: document.getElementById('hygiene-alerts-list'),

        // 右インスペクタ
        inspBadge: document.getElementById('inspector-selection-badge'),
        inspEmpty: document.getElementById('inspector-empty'),
        inspMulti: document.getElementById('inspector-multi'),
        btnMultiDelete: document.getElementById('btn-multi-delete'),
        inspSingle: document.getElementById('inspector-single'),

        inspMasterCategory: document.getElementById('inspector-master-category'),
        inspMasterName: document.getElementById('inspector-master-name'),
        inspMasterParticipationDay: document.getElementById('inspector-master-participation-day'),
        inspMasterArea: document.getElementById('inspector-master-area'),
        inspMasterEditLink: document.getElementById('inspector-master-edit-link'),

        inspPlacementCode: document.getElementById('inspector-placement-code'),
        inspLabelOverrideGroup: document.getElementById('inspector-label-override-group'),
        inspLabelOverride: document.getElementById('inspector-label-override'),
        inspLabelLockedNotice: document.getElementById('inspector-label-locked-notice'),
        inspFontSize: document.getElementById('inspector-font-size'),
        inspShapeGroup: document.getElementById('inspector-shape-group'),
        inspShape: document.getElementById('inspector-shape'),
        inspPictogramNotice: document.getElementById('inspector-pictogram-notice'),

        inspColorStatus: document.getElementById('inspector-color-status'),
        inspColorControls: document.getElementById('inspector-color-controls'),
        inspColorSwatches: document.querySelectorAll('.insp-color-swatch-btn'),
        inspColorPicker: document.getElementById('inspector-color-picker'),
        btnInspColorReset: document.getElementById('btn-inspector-color-reset'),
        inspColorPictogramNotice: document.getElementById('inspector-color-pictogram-notice'),

        bulkColorSwatches: document.querySelectorAll('.bulk-color-swatch-btn'),
        bulkColorPicker: document.getElementById('bulk-color-picker'),
        btnBulkColorReset: document.getElementById('btn-bulk-color-reset'),

        inspPosX: document.getElementById('inspector-pos-x'),
        inspPosY: document.getElementById('inspector-pos-y'),
        inspWidth: document.getElementById('inspector-width'),
        inspHeight: document.getElementById('inspector-height'),
        inspRotation: document.getElementById('inspector-rotation'),
        inspRotationLocked: document.getElementById('inspector-rotation-lock'),

        inspHygieneSection: document.getElementById('inspector-hygiene-section'),
        inspShowHygieneCircle: document.getElementById('inspector-show-hygiene-circle'),
        inspArcStart: document.getElementById('inspector-arc-start'),
        inspArcEnd: document.getElementById('inspector-arc-end'),
        btnInspRemove: document.getElementById('btn-inspector-remove'),
        btnBoothAddCallout: document.getElementById('btn-booth-add-callout'),
        inspCallout: document.getElementById('inspector-callout'),
    };

    const endpoints = config.endpoints || {};
    const boothConfig = {
        ...config,
        storeUrl: endpoints.placements_store || '',
        bulkUrl: endpoints.placements_bulk_update || '',
        placementsUrl: endpoints.placements_index || '',
        clearUrl: endpoints.placements_clear || '',
        placementBaseUrl: endpoints.placement_base || endpoints.placements_store || '',
        calloutsStoreUrl: endpoints.callouts_store || '',
        calloutsBaseUrl: endpoints.callouts_base || '',
    };

    const shapesMeta = payload.shapes_meta && typeof payload.shapes_meta === 'object' ? payload.shapes_meta : {};
    const mastersMeta = {};
    if (Array.isArray(payload.masters_meta)) {
        payload.masters_meta.forEach((m) => {
            if (m && m.id !== undefined) {
                mastersMeta[String(m.id)] = m;
            }
        });
    }

    const state = {
        scale: 1.0,
        x: 0,
        y: 0,
        svgWidth: shell.svgWidth,
        svgHeight: shell.svgHeight,
        spacePressed: false,
        showHygiene: true,
        snapEnabled: true,
        toolMode: 'select',
        leftTab: 'masters',
        activeCalloutColor: 'amber',
        placements: Array.isArray(payload.placements) ? payload.placements : [],
        callouts: Array.isArray(payload.callouts) ? payload.callouts : [],
        selectedItems: new Map(),
        pendingMasterId: null,
        paletteFilter: 'all',
        isPanning: false,
        panMoved: false,
        panBySpace: false,
        panDownClientX: 0,
        panDownClientY: 0,
        panStartX: 0,
        panStartY: 0,
        isMarquee: false,
        marqueeStartClientX: 0,
        marqueeStartClientY: 0,
        isMoving: false,
        moveStartSvgX: 0,
        moveStartSvgY: 0,
        moveOrigPositions: new Map(),
        calloutAnchorDragId: null,
        calloutAnchorOrig: null,
        calloutResizeId: null,
        calloutResizeStartSvgX: 0,
        calloutResizeStartSvgY: 0,
        calloutResizeOrig: null,
        isResizing: false,
        resizeHandle: null,
        resizeId: null,
        resizeStartSvgX: 0,
        resizeStartSvgY: 0,
        resizeOrig: null,
        undoStack: [],
        redoStack: [],
        nudgeTimer: null,
        inspTimer: null,
        inspLabelBefore: null,
        inspCodeBefore: null,
        toastTimer: null,
    };

    return { dom, config: boothConfig, state, shapesMeta, mastersMeta };
}

export function showToast(ctx, msg, undoCallback = null) {
    showEditorToast(ctx, msg, undoCallback);
}

export { setSaveStatus, updateModeBanner };
