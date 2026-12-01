import { requestFormData, requestJson } from './api.js';

/**
 * 会場配置差分同期モーダル・ベースマップ/キャラクター画像設定モーダル
 */
export function initEditorModals(state, setStatus) {
    const syncModal = document.getElementById('modal-sync-diff');
    const baseMapModal = document.getElementById('modal-base-map');
    const syncTimetableSelect = document.getElementById('sync-timetable-select');
    const syncListEl = document.getElementById('sync-diff-list');
    const syncSummaryEl = document.getElementById('sync-diff-summary');
    const syncProtectCheckbox = document.getElementById('sync-protect-manual');

    const closeAllModals = () => {
        syncModal?.classList.add('hidden');
        baseMapModal?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    document.querySelectorAll('.js-close-editor-modal').forEach((btn) => {
        btn.addEventListener('click', closeAllModals);
    });

    const loadSyncDiff = async () => {
        if (!syncListEl || !syncSummaryEl) return;
        syncSummaryEl.textContent = '差分を計算中...';
        syncListEl.innerHTML = '';

        const ttId = syncTimetableSelect?.value || '';
        const url = ttId ? `${state.routes.syncPreview}?timetable_id=${encodeURIComponent(ttId)}` : state.routes.syncPreview;

        try {
            const res = await requestJson(url);
            const diff = res.diff;
            const s = diff.summary || {};
            syncSummaryEl.textContent = `${diff.source_timetable_name} との差分: 新規 ${s.added || 0} / 位置・変更 ${s.moved || 0} / 情報更新 ${s.updated || 0} / 取消 ${s.removed || 0}`;

            if (!diff.items || diff.items.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'p-4 text-center text-slate-500';
                empty.textContent = '差分はありません（最新の会場配置・白地図と一致しています）。';
                syncListEl.appendChild(empty);
                return;
            }

            diff.items.forEach((item) => {
                const label = document.createElement('label');
                label.className = 'flex items-center justify-between gap-3 px-3 py-2 hover:bg-slate-50 cursor-pointer';

                const left = document.createElement('div');
                left.className = 'flex items-center gap-2 min-w-0';

                const cb = document.createElement('input');
                cb.type = 'checkbox';
                cb.checked = true;
                cb.value = item.key;
                cb.className = 'js-sync-diff-checkbox h-3.5 w-3.5 rounded border border-slate-300 accent-indigo-600 cursor-pointer';

                const badge = document.createElement('span');
                badge.className = 'px-1.5 py-0.5 rounded font-bold text-[10px] shrink-0 bg-indigo-50 text-indigo-700 border border-indigo-200';
                badge.textContent = item.action_label;

                const title = document.createElement('span');
                title.className = 'font-bold text-slate-800 truncate';
                title.textContent = `[${item.booth_code || '-'}] ${item.name}`;

                left.appendChild(cb);
                left.appendChild(badge);
                left.appendChild(title);

                const sec = document.createElement('span');
                sec.className = 'text-[10px] text-slate-500 shrink-0';
                sec.textContent = item.map_section === 'south' ? '南側' : '北側';

                label.appendChild(left);
                label.appendChild(sec);
                syncListEl.appendChild(label);
            });
        } catch (err) {
            syncSummaryEl.textContent = err.message;
        }
    };

    document.getElementById('btn-open-sync-modal')?.addEventListener('click', () => {
        syncModal?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        loadSyncDiff();
    });

    document.getElementById('btn-refresh-sync-diff')?.addEventListener('click', loadSyncDiff);

    document.getElementById('btn-apply-sync-diff')?.addEventListener('click', async () => {
        const selectedKeys = Array.from(document.querySelectorAll('.js-sync-diff-checkbox:checked')).map((el) => el.value);
        try {
            setStatus('差分を同期中...');
            const res = await requestJson(state.routes.syncApply, 'POST', {
                timetable_id: syncTimetableSelect?.value ? Number(syncTimetableSelect.value) : null,
                selected_keys: selectedKeys,
                protect_manual_edits: Boolean(syncProtectCheckbox?.checked),
                sync_facilities: true,
            });
            state.setData(res.data, 'sync-applied');
            closeAllModals();
            setStatus(res.message || '同期が完了しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });

    // ベースマップ・キャラクター設定モーダル
    const bmSelect = document.getElementById('bm-source-select');
    const bmCustomGroup = document.getElementById('bm-custom-files-group');
    const bmForm = document.getElementById('form-base-map-upload');

    const syncBmSelectVisibility = () => {
        if (!bmCustomGroup || !bmSelect) return;
        bmCustomGroup.classList.toggle('hidden', bmSelect.value !== 'custom_upload');
    };

    bmSelect?.addEventListener('change', syncBmSelectVisibility);

    document.getElementById('btn-open-base-map-modal')?.addEventListener('click', () => {
        if (bmSelect) {
            bmSelect.value = state.data.map?.base_map_source || 'builtin';
        }
        syncBmSelectVisibility();
        baseMapModal?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    });

    bmForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(bmForm);
        try {
            setStatus('ベース地図・キャラ画像更新中...');
            const res = await requestFormData(state.routes.baseMap, formData, 'PATCH');
            state.setData(res.data, 'base-map-updated');
            closeAllModals();
            setStatus(res.message || '更新しました');
        } catch (err) {
            setStatus(err.message, true);
        }
    });
}
