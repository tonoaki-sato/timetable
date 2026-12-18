import { createShellContext, setSaveStatus, showEditorToast } from '../../core/shell.js';

/**
 * カラーコーン配置図プラグイン コンテキスト
 */
export function createConeEditorContext(appEl) {
    const shell = createShellContext(appEl);
    const { payload, config } = shell;

    const conePaletteEl = document.querySelector('.cone-palette-item[data-palette-kind="cone"]');
    const coneLineBtnEl = document.getElementById('btn-palette-cone-line');
    const barricadeTypeAEl = document.querySelector('.cone-palette-item[data-barricade-type="type_a"]');
    const barricadeResinEl = document.querySelector('.cone-palette-item[data-barricade-type="resin_pipe"]');

    const toIntOrNull = (val) => {
        if (val === undefined || val === null || val === '') return null;
        const parsed = parseInt(val, 10);
        return Number.isNaN(parsed) || parsed <= 0 ? null : parsed;
    };

    const equipmentDefaults = {
        coneEquipmentId: toIntOrNull(conePaletteEl?.dataset?.equipmentId),
        weightEquipmentId: toIntOrNull(conePaletteEl?.dataset?.weightEquipmentId),
        barEquipmentId: toIntOrNull(coneLineBtnEl?.dataset?.barEquipmentId),
        barricadeEquipmentIds: {
            type_a: toIntOrNull(barricadeTypeAEl?.dataset?.equipmentId),
            resin_pipe: toIntOrNull(barricadeResinEl?.dataset?.equipmentId),
        },
    };

    const dom = {
        ...shell.dom,
        inlineCalloutEditor: shell.dom.inlineEditor,
        modeBanner: document.getElementById('cone-mode-banner'),

        // ツールバー
        modeButtons: document.querySelectorAll('.cone-mode-btn'),
        btnModeSelect: document.getElementById('btn-cone-mode-select'),
        btnUndo: document.getElementById('btn-cone-undo'),
        btnRedo: document.getElementById('btn-cone-redo'),
        btnDuplicate: document.getElementById('btn-cone-duplicate'),
        btnRotate: document.getElementById('btn-cone-rotate'),
        btnDelete: document.getElementById('btn-cone-delete'),
        btnAlignLeft: document.getElementById('btn-cone-align-left'),
        btnAlignTop: document.getElementById('btn-cone-align-top'),
        btnAlign2m: document.getElementById('btn-cone-align-2m'),
        btnToggleEmphasis: document.getElementById('btn-toggle-emphasis'),
        btnToggleBooths: document.getElementById('btn-toggle-booths'),
        btnToggleSnap: document.getElementById('btn-cone-toggle-snap'),

        // 左ペイン
        tabBtnPalette: document.getElementById('tab-btn-cone-palette'),
        tabBtnCallouts: document.getElementById('tab-btn-cone-callouts'),
        tabPanelPalette: document.getElementById('tab-panel-cone-palette'),
        tabPanelCallouts: document.getElementById('tab-panel-cone-callouts'),
        leftCalloutCount: document.getElementById('left-callout-count'),
        leftCalloutsList: document.getElementById('left-callouts-list'),
        paletteConeColorBtns: document.querySelectorAll('.palette-cone-color-btn'),
        btnPaletteConeLine: coneLineBtnEl,
        paletteBarStyle: document.getElementById('palette-bar-style'),
        palettePitchMode: document.getElementById('palette-pitch-mode'),
        paletteCalloutColorBtns: document.querySelectorAll('.palette-callout-color-btn'),
        paletteItems: document.querySelectorAll('.cone-palette-item'),
        btnClearAll: document.getElementById('btn-clear-cone-map'),

        // 右インスペクタ
        inspBadge: document.getElementById('cone-insp-badge'),
        inspEmpty: document.getElementById('cone-insp-empty'),
        inspConeForm: document.getElementById('cone-insp-cone-form'),
        inspBarForm: document.getElementById('cone-insp-bar-form'),
        inspBarricadeForm: document.getElementById('cone-insp-barricade-form'),
        inspCalloutForm: document.getElementById('cone-insp-callout-form'),
        inspMultiPanel: document.getElementById('cone-insp-multi-panel'),

        // サマリー
        sumConesCount: document.getElementById('sum-cones-count'),
        sumConesBreakdown: document.getElementById('sum-cones-breakdown'),
        sumWeightsCount: document.getElementById('sum-weights-count'),
        sumBarsCount: document.getElementById('sum-bars-count'),
        sumBarricadesTypeA: document.getElementById('sum-barricades-type-a'),
        sumBarricadesResinPipe: document.getElementById('sum-barricades-resin-pipe'),
        sumCalloutsCount: document.getElementById('sum-callouts-count'),
        colorBreakdown: document.getElementById('cone-color-breakdown'),

        // コーンフォーム
        inspConeColorBtns: document.querySelectorAll('.insp-cone-color-btn'),
        inspConeLabel: document.getElementById('insp-cone-label'),
        inspConeConnectedBars: document.getElementById('insp-cone-connected-bars'),
        inspConeNotes: document.getElementById('insp-cone-notes'),
        btnConeAddCallout: document.getElementById('btn-cone-add-callout'),

        // バーフォーム
        inspBarStyle: document.getElementById('insp-bar-style'),
        inspBarSpanM: document.getElementById('insp-bar-span-m'),
        inspBarSpanWarning: document.getElementById('insp-bar-span-warning'),
        btnBarFit2m: document.getElementById('btn-bar-fit-2m'),
        inspBarNotes: document.getElementById('insp-bar-notes'),

        // バリケードフォーム
        inspBarricadeTitle: document.getElementById('insp-barricade-title'),
        inspBarricadeSpec: document.getElementById('insp-barricade-spec'),
        inspBarricadeType: document.getElementById('insp-barricade-type'),
        inspBarricadeRotation: document.getElementById('insp-barricade-rotation'),
        btnBarricadeRot15: document.getElementById('btn-barricade-rot-15'),
        btnBarricadeRot45: document.getElementById('btn-barricade-rot-45'),
        inspBarricadeLabel: document.getElementById('insp-barricade-label'),
        inspBarricadeNotes: document.getElementById('insp-barricade-notes'),
        btnBarricadeAddCallout: document.getElementById('btn-barricade-add-callout'),

        // 吹き出しフォーム
        inspCalloutTitle: document.getElementById('insp-callout-title'),
        inspCalloutBody: document.getElementById('insp-callout-body'),
        inspCalloutColorBtns: document.querySelectorAll('.insp-callout-color-btn'),
        inspCalloutFontSize: document.getElementById('insp-callout-font-size'),
        inspCalloutWidth: document.getElementById('insp-callout-width'),
        inspCalloutHeight: document.getElementById('insp-callout-height'),
        inspCalloutTargetWrap: document.getElementById('insp-callout-target-wrap'),
        inspCalloutTargetLabel: document.getElementById('insp-callout-target-label'),
        btnCalloutUnlink: document.getElementById('btn-callout-unlink'),

        // 複数選択
        inspMultiCount: document.getElementById('cone-insp-multi-count'),
        inspMultiColors: document.getElementById('cone-insp-multi-colors'),
        bulkConeColorBtns: document.querySelectorAll('.bulk-cone-color-btn'),
    };

    const endpoints = config.endpoints || {};
    const coneConfig = {
        ...config,
        dataUrl: endpoints.data || '',
        clearUrl: endpoints.clear || '',
        conesUrl: endpoints.cones_store || '',
        conesBaseUrl: endpoints.cones_base || endpoints.cones_store || '',
        conesBulkUrl: endpoints.cones_bulk || '',
        barsUrl: endpoints.bars_store || '',
        barsBaseUrl: endpoints.bars_base || endpoints.bars_store || '',
        coneLinesUrl: endpoints.cone_lines_store || '',
        barricadesUrl: endpoints.barricades_store || '',
        barricadesBaseUrl: endpoints.barricades_base || endpoints.barricades_store || '',
        barricadesBulkUrl: endpoints.barricades_bulk || '',
        calloutsUrl: endpoints.callouts_store || '',
        calloutsBaseUrl: endpoints.callouts_base || endpoints.callouts_store || '',
        equipmentDefaults,
    };

    const state = {
        scale: 1.0,
        x: 0,
        y: 0,
        svgWidth: shell.svgWidth,
        svgHeight: shell.svgHeight,
        toolMode: 'select',
        spacePressed: false,
        emphasisMode: true,
        showBooths: false,
        snapEnabled: true,

        selectedConeColor: 'red',
        selectedBarStyle: 'yellow_black',
        selectedPitchMode: 'even_max_2m',
        selectedCalloutColor: 'amber',

        cones: Array.isArray(payload.cones) ? payload.cones : [],
        bars: Array.isArray(payload.bars) ? payload.bars : [],
        barricades: Array.isArray(payload.barricades) ? payload.barricades : [],
        callouts: Array.isArray(payload.callouts) ? payload.callouts : [],
        boothPlacements: Array.isArray(payload.booth_placements) ? payload.booth_placements : [],
        summary: payload.summary && typeof payload.summary === 'object' ? payload.summary : {},

        selectedItems: new Map(),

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
        moveOrigins: new Map(),
        calloutAnchorDragId: null,
        calloutResizeId: null,
        calloutResizeStartSvgX: 0,
        calloutResizeStartSvgY: 0,
        calloutResizeOrig: null,

        pendingLineStart: null,
        pendingBarFirstConeId: null,

        undoStack: [],
        redoStack: [],
        nudgeTimer: null,
        toastTimer: null,
    };

    return { dom, config: coneConfig, state };
}

export function selectionKey(kind, id) {
    return `${kind}:${id}`;
}

export function showToast(ctx, msg, undoCallback = null) {
    showEditorToast(ctx, msg, undoCallback);
}

export { setSaveStatus };
