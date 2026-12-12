/**
 * 会場図面エディタ 共有コンテキスト (DOM参照・設定・エディタ状態・通知ヘルパー)
 */

export function parseJsonAttr(id, fallback) {
    const el = document.getElementById(id);
    if (!el || !el.dataset.json) return fallback;
    try {
        return JSON.parse(el.dataset.json);
    } catch (e) {
        console.error(`JSON parse failed for ${id}:`, e);
        return fallback;
    }
}

export function createEditorContext(appEl) {
    const dom = {
        appEl,
        canvasContainer: document.getElementById('site-map-canvas-container'),
        viewport: document.getElementById('site-map-viewport'),
        svgContainer: document.getElementById('site-map-svg-container'),
        loadingEl: document.getElementById('canvas-loading'),
        marqueeBox: document.getElementById('marquee-selection-box'),
        inlineEditor: document.getElementById('inline-text-editor'),
        hoverTooltip: document.getElementById('node-hover-tooltip'),
        toastEl: document.getElementById('editor-toast'),
        toastMsgEl: document.getElementById('editor-toast-message'),
        toastUndoBtn: document.getElementById('editor-toast-undo'),

        // 上部ツールバー
        btnModeSelect: document.getElementById('btn-mode-select'),
        btnModePan: document.getElementById('btn-mode-pan'),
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
        btnZoomOut: document.getElementById('btn-zoom-out'),
        btnZoomIn: document.getElementById('btn-zoom-in'),
        btnZoom100: document.getElementById('btn-zoom-100'),
        btnZoomFit: document.getElementById('btn-zoom-fit'),
        zoomText: document.getElementById('zoom-level-text'),
        btnClearAllPlacements: document.getElementById('btn-clear-all-placements'),
        selectTimetableBaseMap: document.getElementById('select-timetable-base-map'),
        saveStatusBadge: document.getElementById('save-status-badge'),

        // 左ペイン（マスター参照パレット & 衛生チェック）
        paletteCountBadge: document.getElementById('palette-count-badge'),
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

        inspMasterCode: document.getElementById('inspector-master-code'),
        inspMasterCategory: document.getElementById('inspector-master-category'),
        inspMasterName: document.getElementById('inspector-master-name'),
        inspMasterArea: document.getElementById('inspector-master-area'),
        inspMasterEditLink: document.getElementById('inspector-master-edit-link'),
        inspGozaBox: document.getElementById('inspector-goza-box'),
        inspGozaBadges: document.getElementById('inspector-goza-badges'),
        inspGozaMemo: document.getElementById('inspector-goza-memo'),

        inspLabelOverrideGroup: document.getElementById('inspector-label-override-group'),
        inspLabelOverride: document.getElementById('inspector-label-override'),
        inspLabelLockedNotice: document.getElementById('inspector-label-locked-notice'),
        inspFontSize: document.getElementById('inspector-font-size'),
        inspShapeGroup: document.getElementById('inspector-shape-group'),
        inspShape: document.getElementById('inspector-shape'),
        inspPictogramNotice: document.getElementById('inspector-pictogram-notice'),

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
    };

    const config = {
        svgUrl: appEl.dataset.svgUrl,
        viewboxStr: appEl.dataset.viewbox || '0 0 842 1191',
        scaleRatio: parseFloat(appEl.dataset.scaleRatio) || 6.9,
        mastersIndexUrl: appEl.dataset.mastersIndexUrl || '',
        storeUrl: appEl.dataset.storeUrl,
        bulkUrl: appEl.dataset.bulkUrl,
        placementsUrl: appEl.dataset.placementsUrl,
        clearUrl: appEl.dataset.clearUrl,
        baseMapUpdateUrl: appEl.dataset.baseMapUpdateUrl,
    };

    const initialPlacements = parseJsonAttr('initial-placements-data', []);
    const shapesMeta = parseJsonAttr('shapes-meta-data', {});
    const mastersMetaList = parseJsonAttr('masters-meta-data', []);
    const mastersMeta = {};
    if (Array.isArray(mastersMetaList)) {
        mastersMetaList.forEach((m) => {
            if (m && m.id !== undefined) {
                mastersMeta[String(m.id)] = m;
            }
        });
    } else if (mastersMetaList && typeof mastersMetaList === 'object') {
        Object.assign(mastersMeta, mastersMetaList);
    }

    const state = {
        scale: 1.0,
        x: 0,
        y: 0,
        svgWidth: 842,
        svgHeight: 1191,
        toolMode: 'select',
        spacePressed: false,
        showHygiene: true,
        snapEnabled: true,
        placements: Array.isArray(initialPlacements) ? initialPlacements : [],
        selectedIds: new Set(),
        pendingMasterId: null,
        paletteFilter: 'all',
        isPanning: false,
        panStartX: 0,
        panStartY: 0,
        isMarquee: false,
        marqueeStartClientX: 0,
        marqueeStartClientY: 0,
        isMoving: false,
        moveStartSvgX: 0,
        moveStartSvgY: 0,
        moveOrigPositions: new Map(),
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
        toastTimer: null,
    };

    const vbParts = config.viewboxStr.split(/\s+/).map(Number);
    if (vbParts.length === 4 && vbParts[2] > 0 && vbParts[3] > 0) {
        state.svgWidth = vbParts[2];
        state.svgHeight = vbParts[3];
    }

    return { dom, config, state, shapesMeta, mastersMeta };
}

export function setSaveStatus(ctx, status) {
    const { saveStatusBadge } = ctx.dom;
    if (!saveStatusBadge) return;
    if (status === 'saving') {
        saveStatusBadge.textContent = '⏳ 保存中...';
        saveStatusBadge.className = 'px-2 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-lg font-bold text-[11px]';
    } else if (status === 'error') {
        saveStatusBadge.textContent = '⚠️ 保存エラー';
        saveStatusBadge.className = 'px-2 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg font-bold text-[11px]';
    } else {
        saveStatusBadge.textContent = '✓ 保存済';
        saveStatusBadge.className = 'px-2 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg font-bold text-[11px]';
    }
}

export function showToast(ctx, msg, undoCallback = null) {
    const { toastEl, toastMsgEl, toastUndoBtn } = ctx.dom;
    if (!toastEl || !toastMsgEl) return;
    toastMsgEl.textContent = msg;
    if (toastUndoBtn) {
        if (undoCallback) {
            toastUndoBtn.classList.remove('hidden');
            toastUndoBtn.onclick = () => {
                toastEl.classList.add('hidden');
                undoCallback();
            };
        } else {
            toastUndoBtn.classList.add('hidden');
        }
    }
    toastEl.classList.remove('hidden');
    clearTimeout(ctx.state.toastTimer);
    ctx.state.toastTimer = setTimeout(() => toastEl.classList.add('hidden'), 3500);
}
