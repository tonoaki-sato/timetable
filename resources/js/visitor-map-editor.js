import { requestJson } from './utils/api.js';
import { confirmDialog } from './utils/ui.js';
import { initEditorCanvas } from './visitor-map-editor/canvas.js';
import { initEditorInspector } from './visitor-map-editor/inspector.js';
import { initEditorModals } from './visitor-map-editor/modals.js';
import { createEditorState } from './visitor-map-editor/state.js';

/**
 * 来場者マップ編集エディタ エントリポイント（厳格CSP準拠・ES Module）
 */
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('visitor-map-editor-root');
    if (!root) {
        return;
    }

    let initialData = {};
    let routes = {};
    try {
        initialData = JSON.parse(root.dataset.editor || '{}');
        routes = JSON.parse(root.dataset.routes || '{}');
    } catch {
        return;
    }

    const canEdit = root.dataset.canEdit === '1';
    const state = createEditorState(initialData, routes, canEdit);
    const statusEl = document.getElementById('editor-save-indicator');

    const setStatus = (msg, isError = false) => {
        if (!statusEl) return;
        statusEl.textContent = msg;
        statusEl.className = isError
            ? 'text-[11px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700'
            : 'text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800';
    };

    const btnNorth = document.getElementById('btn-section-north');
    const btnSouth = document.getElementById('btn-section-south');
    const btnSnap = document.getElementById('btn-toggle-snap');
    const btnAutoAlign = document.getElementById('btn-auto-align');
    const btnSwap = document.getElementById('btn-toggle-swap-mode');
    const btnUndo = document.getElementById('btn-undo-action');
    const bannerEl = document.getElementById('canvas-mode-banner');

    const updateToolbarUi = () => {
        const isNorth = state.activeSection === 'north';
        if (btnNorth) {
            btnNorth.className = isNorth
                ? 'px-2.5 py-1 rounded-md font-bold bg-indigo-600 text-white cursor-pointer transition'
                : 'px-2.5 py-1 rounded-md font-bold text-slate-700 hover:text-slate-900 cursor-pointer transition';
        }
        if (btnSouth) {
            btnSouth.className = !isNorth
                ? 'px-2.5 py-1 rounded-md font-bold bg-indigo-600 text-white cursor-pointer transition'
                : 'px-2.5 py-1 rounded-md font-bold text-slate-700 hover:text-slate-900 cursor-pointer transition';
        }
        if (btnSnap) {
            btnSnap.textContent = state.snapEnabled ? '🧲 吸着・重なり防止: ON' : '🧲 吸着・重なり防止: OFF';
            btnSnap.className = state.snapEnabled
                ? 'px-2.5 py-1.5 rounded-lg border border-emerald-400 bg-emerald-50 hover:bg-emerald-100 font-bold text-emerald-800 cursor-pointer'
                : 'px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold text-slate-600 cursor-pointer';
        }
        if (btnSwap) {
            btnSwap.className = state.swapMode
                ? 'px-2.5 py-1.5 rounded-lg border border-amber-500 bg-amber-100 font-bold text-amber-900 cursor-pointer'
                : 'px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 font-bold text-slate-700 cursor-pointer';
        }
        if (bannerEl && !state.swapMode) {
            bannerEl.textContent = state.snapEnabled
                ? 'ドラッグでピン・施設位置を移動（Alt押下で吸着一時解除） ／ クリックで下欄を編集'
                : 'フリー配置モード（吸着OFF）：ドラッグで自由位置へ移動 ／ クリックで下欄を編集';
        }
        if (btnUndo) {
            btnUndo.disabled = state.undoStack.length === 0;
        }
    };

    btnNorth?.addEventListener('click', () => {
        state.activeSection = 'north';
        state.notify('section-switch');
    });
    btnSouth?.addEventListener('click', () => {
        state.activeSection = 'south';
        state.notify('section-switch');
    });

    btnSnap?.addEventListener('click', () => {
        state.snapEnabled = !state.snapEnabled;
        state.notify('snap-toggle');
    });

    btnAutoAlign?.addEventListener('click', async () => {
        if (!canEdit) return;
        try {
            setStatus('横列整列・重なり解消中...');
            const res = await requestJson(routes.autoAlign, {
                method: 'POST',
                body: {
                    map_section: state.activeSection,
                },
            });
            if (res.previous_positions) {
                state.pushUndo({
                    type: 'bulk-positions',
                    previous: res.previous_positions,
                });
            }
            state.setData(res.data, 'auto-aligned');
            setStatus(res.message || '整列しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    btnSwap?.addEventListener('click', () => {
        state.swapMode = !state.swapMode;
        state.swapFirstSpotId = null;
        if (state.swapMode && bannerEl) {
            bannerEl.textContent = '位置入替モード：入れ替えたい1つ目のピンをクリックしてください';
        }
        state.notify('swap-toggle');
    });

    document.getElementById('btn-renumber-spots')?.addEventListener('click', async () => {
        if (!canEdit) {
            return;
        }
        const ok = await confirmDialog(
            '全スポットを地図の配置順（北側→南側、A列→B列→駐車場の左→右）で 1 から連番整理しますか？\n※ピン・カードともに非表示のスポットは番号を詰めて末尾へ退避します（↩ 元に戻す可）。',
            { variant: 'primary', confirmText: '連番整理する' },
        );
        if (!ok) {
            return;
        }

        try {
            setStatus('連番整理中...');
            const res = await requestJson(routes.spotsRenumber, { method: 'POST', body: {} });
            if (Array.isArray(res.previous_numbers) && res.previous_numbers.length > 0) {
                state.pushUndo({
                    type: 'bulk-numbers',
                    previous: res.previous_numbers,
                });
            }
            state.setData(res.data, 'renumbered');
            setStatus(res.message || '連番を整理しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    btnUndo?.addEventListener('click', async () => {
        const entry = state.popUndo();
        if (!entry || !canEdit) return;
        try {
            setStatus('元に戻しています...');
            if (entry.type === 'move-spot') {
                const res = await requestJson(`${routes.spotsBaseUrl}/${entry.id}`, {
                    method: 'PUT',
                    body: {
                        pin_x: entry.pin_x,
                        pin_y: entry.pin_y,
                    },
                });
                state.setData(res.data, 'undo-move');
            } else if (entry.type === 'move-facility') {
                const res = await requestJson(`${routes.facilitiesBaseUrl}/${entry.id}`, {
                    method: 'PUT',
                    body: {
                        pos_x: entry.pos_x,
                        pos_y: entry.pos_y,
                    },
                });
                state.setData(res.data, 'undo-move');
            } else if (entry.type === 'swap') {
                const res = await requestJson(routes.spotsSwap, {
                    method: 'POST',
                    body: {
                        first_spot_id: entry.first_spot_id,
                        second_spot_id: entry.second_spot_id,
                    },
                });
                state.setData(res.data, 'undo-swap');
            } else if (entry.type === 'bulk-positions' && entry.previous) {
                const res = await requestJson(routes.restorePositions, { method: 'POST', body: entry.previous });
                state.setData(res.data, 'undo-align');
            } else if (entry.type === 'bulk-numbers' && Array.isArray(entry.previous) && entry.previous.length > 0) {
                const res = await requestJson(routes.spotsRestoreNumbers, {
                    method: 'POST',
                    body: {
                        spots: entry.previous,
                    },
                });
                state.setData(res.data, 'undo-renumber');
            }
            setStatus('直前の操作を元に戻しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    document.getElementById('btn-insert-timestamp')?.addEventListener('click', async () => {
        if (!canEdit) return;
        const now = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        const stamp = `※${now.getFullYear()}/${pad(now.getMonth() + 1)}/${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}更新`;
        const map = state.data.map || {};
        try {
            setStatus('フッター注記更新中...');
            const res = await requestJson(routes.updateMap, {
                method: 'PUT',
                body: {
                    title: map.title,
                    subtitle: map.subtitle,
                    status: map.status,
                    layout_template: map.layout_template,
                    paper_size: map.paper_size,
                    theme_style: map.theme_style,
                    theme_bg_color: map.theme_bg_color,
                    show_legend: map.show_legend,
                    credit_text: map.credit_text,
                    footer_note: stamp,
                },
            });
            state.setData(res.data, 'footer-updated');
            const footerPreview = document.getElementById('editor-footer-preview');
            if (footerPreview) {
                footerPreview.textContent = stamp;
            }
            setStatus('更新日時をフッターに挿入しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    state.subscribe(updateToolbarUi);
    initEditorCanvas(state, setStatus);
    initEditorInspector(state, setStatus);
    initEditorModals(state, setStatus);
    updateToolbarUi();
});
