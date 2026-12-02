/**
 * 白地図配置エディタ 共有コンテキスト (DOM参照・設定・エディタ状態・通知ヘルパー)
 */

/**
 * script要素等の data-json 属性を安全にパースする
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

/**
 * エディタ全体の共有コンテキストを生成する
 */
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
        btnDuplicate: document.getElementById('btn-duplicate'),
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
        saveStatusBadge: document.getElementById('save-status-badge'),

        // 左ペイン（台帳主導）
        tabBtnShapes: document.getElementById('tab-btn-shapes'),
        tabBtnItems: document.getElementById('tab-btn-items'),
        tabPanelShapes: document.getElementById('tab-panel-shapes'),
        tabPanelItems: document.getElementById('tab-panel-items'),
        ledgerProgressText: document.getElementById('ledger-progress-text'),
        ledgerProgressBar: document.getElementById('ledger-progress-bar'),
        btnToggleClickPlace: document.getElementById('btn-toggle-click-place'),
        clickPlaceBanner: document.getElementById('click-place-banner'),
        clickPlaceTargetLabel: document.getElementById('click-place-target-label'),
        btnCancelClickPlace: document.getElementById('btn-cancel-click-place'),
        sidebarTypeBtns: document.querySelectorAll('.sidebar-type-btn'),
        sidebarAreaFilter: document.getElementById('sidebar-area-filter'),
        sidebarSearch: document.getElementById('sidebar-item-search'),
        sidebarUnplacedOnly: document.getElementById('sidebar-item-unplaced-only'),
        btnResetPreset: document.getElementById('btn-reset-preset'),
        btnClearPlacements: document.getElementById('btn-clear-placements'),
        selectTimetableBaseMap: document.getElementById('select-timetable-base-map'),

        // 右インスペクタ
        inspBadge: document.getElementById('inspector-selection-badge'),
        inspEmpty: document.getElementById('inspector-empty-state'),
        inspSingle: document.getElementById('inspector-single-form'),
        inspMulti: document.getElementById('inspector-multi-panel'),
        inspLedgerCard: document.getElementById('insp-ledger-card'),
        inspLedgerCode: document.getElementById('insp-ledger-code'),
        inspLedgerCategory: document.getElementById('insp-ledger-category'),
        inspLedgerName: document.getElementById('insp-ledger-name'),
        inspLedgerArea: document.getElementById('insp-ledger-area'),
        inspLedgerBoothType: document.getElementById('insp-ledger-booth-type'),
        inspLedgerLocationRow: document.getElementById('insp-ledger-location-row'),
        inspLedgerLocation: document.getElementById('insp-ledger-location'),
        inspLedgerNotesRow: document.getElementById('insp-ledger-notes-row'),
        inspLedgerNotes: document.getElementById('insp-ledger-notes'),
        inspLedgerFlags: document.getElementById('insp-ledger-flags'),
        inspLedgerMemoRow: document.getElementById('insp-ledger-memo-row'),
        inspLedgerMemo: document.getElementById('insp-ledger-memo'),
        inspLedgerEditLink: document.getElementById('insp-ledger-edit-link'),
        inspShapeName: document.getElementById('insp-shape-name'),
        inspShapeTypeWrap: document.getElementById('insp-shape-type-wrap'),
        inspShapeType: document.getElementById('insp-shape-type'),
        inspDisplayText: document.getElementById('insp-display-text'),
        inspDisplayTextLockBadge: document.getElementById('insp-display-text-lock-badge'),
        inspColorWrap: document.getElementById('insp-color-wrap'),
        inspColorNote: document.getElementById('insp-color-note'),
        inspColorBtns: document.querySelectorAll('.insp-color-btn'),
        inspRotation: document.getElementById('insp-rotation'),
        inspFontSize: document.getElementById('insp-font-size'),
        inspRotationLocked: document.getElementById('insp-rotation-locked'),
        inspWidthM: document.getElementById('insp-width-m'),
        inspHeightM: document.getElementById('insp-height-m'),
        inspWaterOptions: document.getElementById('insp-water-options'),
        inspShowHygieneCircle: document.getElementById('insp-show-hygiene-circle'),
        inspArcMode: document.getElementById('insp-arc-mode'),
        inspNotes: document.getElementById('insp-notes'),
        btnInspRemove: document.getElementById('btn-insp-remove'),
        inspMultiCount: document.getElementById('insp-multi-count'),
        inspMultiColorWrap: document.getElementById('insp-multi-color-wrap'),
        bulkColorBtns: document.querySelectorAll('.bulk-color-btn'),

        // サマリー＆衛生チェック
        sumTotal: document.getElementById('summary-total-count'),
        sumRed: document.getElementById('summary-red-count'),
        sumGreen: document.getElementById('summary-green-count'),
        sumWater: document.getElementById('summary-water-count'),
        hygieneStatus: document.getElementById('hygiene-check-status'),
        hygieneWarningList: document.getElementById('hygiene-warning-list'),

        // カスタムPNGアイコン管理モーダル＆パレット
        btnOpenCreateIconModal: document.getElementById('btn-open-create-icon-modal'),
        modalCreateIcon: document.getElementById('modal-create-icon'),
        formCreateIcon: document.getElementById('form-create-icon'),
        createIconDropzone: document.getElementById('create-icon-dropzone'),
        createIconFile: document.getElementById('create-icon-file'),
        createIconPrompt: document.getElementById('create-icon-prompt'),
        createIconPreviewWrap: document.getElementById('create-icon-preview-wrap'),
        createIconPreviewImg: document.getElementById('create-icon-preview-img'),
        createIconFilename: document.getElementById('create-icon-filename'),
        createIconWidth: document.getElementById('create-icon-width'),
        createIconHeight: document.getElementById('create-icon-height'),
        createIconScaleHint: document.getElementById('create-icon-scale-hint'),
        createIconErrorMsg: document.getElementById('create-icon-error-msg'),
        btnSubmitCreateIcon: document.getElementById('btn-submit-create-icon'),

        modalEditIcon: document.getElementById('modal-edit-icon'),
        formEditIcon: document.getElementById('form-edit-icon'),
        editIconId: document.getElementById('edit-icon-id'),
        editIconName: document.getElementById('edit-icon-name'),
        editIconCategory: document.getElementById('edit-icon-category'),
        editIconWidth: document.getElementById('edit-icon-width'),
        editIconHeight: document.getElementById('edit-icon-height'),
        editIconScaleHint: document.getElementById('edit-icon-scale-hint'),
        editIconRotatable: document.getElementById('edit-icon-rotatable'),
        editIconResizable: document.getElementById('edit-icon-resizable'),
        editIconHygiene: document.getElementById('edit-icon-hygiene'),
        editIconCurrentImg: document.getElementById('edit-icon-current-img'),
        editIconFile: document.getElementById('edit-icon-file'),
        editIconErrorMsg: document.getElementById('edit-icon-error-msg'),
        btnSubmitEditIcon: document.getElementById('btn-submit-edit-icon'),

        modalDeleteIcon: document.getElementById('modal-delete-icon'),
        deleteIconId: document.getElementById('delete-icon-id'),
        deleteIconImg: document.getElementById('delete-icon-img'),
        deleteIconNameText: document.getElementById('delete-icon-name-text'),
        deleteIconSizeText: document.getElementById('delete-icon-size-text'),
        deleteIconUsageWarning: document.getElementById('delete-icon-usage-warning'),
        deleteIconUsageCount: document.getElementById('delete-icon-usage-count'),
        deleteIconErrorMsg: document.getElementById('delete-icon-error-msg'),
        btnSubmitDeleteIcon: document.getElementById('btn-submit-delete-icon'),

        paletteShapesGrid: document.getElementById('palette-shapes-grid'),
        placementAlertBadge: document.querySelector('[data-placement-alert-badge]'),
        placementAlertCount: document.querySelector('[data-placement-alert-count]'),
    };

    const config = {
        svgUrl: appEl.dataset.svgUrl,
        viewboxStr: appEl.dataset.viewbox || '0 0 842 1191',
        scaleRatio: parseFloat(appEl.dataset.scaleRatio) || 7.0866,
        layoutsIndexUrl: appEl.dataset.layoutsIndexUrl || '',
        storeUrl: appEl.dataset.storeUrl,
        bulkUrl: appEl.dataset.bulkUrl,
        resetUrl: appEl.dataset.resetUrl,
        clearUrl: appEl.dataset.clearUrl,
        baseMapUpdateUrl: appEl.dataset.baseMapUpdateUrl,
        iconStoreUrl: appEl.dataset.iconStoreUrl,
        iconBaseUrl: appEl.dataset.iconBaseUrl,
    };

    const initialPlacementAlerts = dom.placementAlertBadge
        ? {
              total: Number.parseInt(dom.placementAlertBadge.dataset.total || '0', 10) || 0,
              avoid_count: Number.parseInt(dom.placementAlertBadge.dataset.avoidCount || '0', 10) || 0,
              screen_warning_count: Number.parseInt(dom.placementAlertBadge.dataset.screenWarningCount || '0', 10) || 0,
              prefer_unmet_count: Number.parseInt(dom.placementAlertBadge.dataset.preferUnmetCount || '0', 10) || 0,
          }
        : null;

    const initialPlacements = parseJsonAttr('initial-placements-data', []);
    const iconDefsList = parseJsonAttr('icon-definitions-data', []);
    const iconDefinitions = {};
    iconDefsList.forEach((d) => {
        iconDefinitions[d.icon_key] = d;
    });
    const layoutItemsMeta = parseJsonAttr('layout-items-meta-data', {});

    const state = {
        scale: 1.0,
        x: 0,
        y: 0,
        svgWidth: 842,
        svgHeight: 1191,
        toolMode: 'select', // 'select' | 'pan'
        spacePressed: false,
        showHygiene: true,
        snapEnabled: true,
        placements: initialPlacements,
        selectedIds: new Set(),
        // 台帳主導配置状態
        clickPlaceMode: false,
        pendingLayoutItemId: null,
        sidebarTypeFilter: 'all',
        sidebarAreaFilter: '',
        // インタラクション状態
        isPanning: false,
        panStartX: 0,
        panStartY: 0,
        isMarquee: false,
        marqueeStartClientX: 0,
        marqueeStartClientY: 0,
        isMoving: false,
        moveStartSvgX: 0,
        moveStartSvgY: 0,
        moveOrigPositions: new Map(), // id -> {x, y, rot, locked}
        isResizing: false,
        resizeHandle: null,
        resizeId: null,
        resizeStartSvgX: 0,
        resizeStartSvgY: 0,
        resizeOrig: null,
        // 履歴・デバウンス・通知
        undoStack: [],
        redoStack: [],
        nudgeTimer: null,
        inspTimer: null,
        inspDisplayTextBefore: null,
        toastTimer: null,
        placementAlerts: initialPlacementAlerts,
    };

    const vbParts = config.viewboxStr.split(/\s+/).map(Number);
    if (vbParts.length === 4 && vbParts[2] > 0 && vbParts[3] > 0) {
        state.svgWidth = vbParts[2];
        state.svgHeight = vbParts[3];
    }

    return { dom, config, state, iconDefinitions, layoutItemsMeta };
}

/**
 * 右上保存ステータスバッジを更新する
 */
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

/**
 * エディタ下部のトースト通知を表示する
 */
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

/**
 * サブタブバーの配置制約アラートバッジと件数をリアルタイム更新する
 */
export function syncPlacementAlertBadge(ctx, alerts) {
    if (!alerts || typeof alerts !== 'object') {
        return;
    }

    const total = Number(alerts.total || 0);
    const avoidCount = Number(alerts.avoid_count || 0);
    const screenWarningCount = Number(alerts.screen_warning_count || 0);
    const preferUnmetCount = Number(alerts.prefer_unmet_count || 0);
    const prevAvoid = ctx.state.placementAlerts?.avoid_count ?? null;

    ctx.state.placementAlerts = {
        total,
        avoid_count: avoidCount,
        screen_warning_count: screenWarningCount,
        prefer_unmet_count: preferUnmetCount,
    };

    const { placementAlertBadge, placementAlertCount } = ctx.dom;

    if (placementAlertBadge) {
        placementAlertBadge.dataset.total = String(total);
        placementAlertBadge.dataset.avoidCount = String(avoidCount);
        placementAlertBadge.dataset.screenWarningCount = String(screenWarningCount);
        placementAlertBadge.dataset.preferUnmetCount = String(preferUnmetCount);

        const baseClasses =
            'px-2.5 py-1 rounded-lg text-[11px] font-bold whitespace-nowrap transition inline-flex items-center space-x-1 border';
        if (total > 0) {
            placementAlertBadge.className = `${baseClasses} bg-red-50 text-red-700 border-red-200 hover:bg-red-100`;
            placementAlertBadge.textContent = `⚠️ 制約 ${total}件`;
        } else {
            placementAlertBadge.className = `${baseClasses} bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100`;
            placementAlertBadge.textContent = '✓ 制約OK';
        }
    }

    if (placementAlertCount) {
        placementAlertCount.textContent = String(total);
        placementAlertCount.classList.toggle('hidden', total <= 0);
    }

    if (prevAvoid !== null && avoidCount > prevAvoid) {
        showToast(ctx, `⚠️ 相性NGの近接制約が ${avoidCount} 件検知されました（消火器算定・制約タブで確認）`);
    }
}
