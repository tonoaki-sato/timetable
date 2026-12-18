function getEls() {
    return {
        btnTypeLeader: document.getElementById('btn-callout-type-leader'),
        btnTypeNote: document.getElementById('btn-callout-type-note'),
        modeHint: document.getElementById('insp-callout-mode-hint'),
        targetWrap: document.getElementById('insp-callout-target-wrap'),
        targetLabel: document.getElementById('insp-callout-target-label'),
        btnUnlink: document.getElementById('btn-callout-unlink'),
        titleInput: document.getElementById('insp-callout-title'),
        bodyInput: document.getElementById('insp-callout-body'),
        colorBtns: document.querySelectorAll('.insp-callout-color-btn'),
        fontSizeInput: document.getElementById('insp-callout-font-size'),
        widthInput: document.getElementById('insp-callout-width'),
        heightInput: document.getElementById('insp-callout-height'),
        btnDelete: document.getElementById('btn-callout-delete'),
    };
}

/**
 * 吹き出し・独立メモのインスペクタ表示内容を更新する
 */
export function populateCalloutInspector(callout, targetLabel = '') {
    if (!callout) return;
    const els = getEls();
    const showLeader = callout.show_leader !== false;

    if (els.btnTypeLeader && els.btnTypeNote) {
        els.btnTypeLeader.className = showLeader
            ? 'callout-leader-toggle-btn py-1 px-1.5 rounded-md text-[11px] font-bold bg-amber-600 text-white shadow-2xs transition cursor-pointer'
            : 'callout-leader-toggle-btn py-1 px-1.5 rounded-md text-[11px] font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer';
        els.btnTypeNote.className = !showLeader
            ? 'callout-leader-toggle-btn py-1 px-1.5 rounded-md text-[11px] font-bold bg-slate-700 text-white shadow-2xs transition cursor-pointer'
            : 'callout-leader-toggle-btn py-1 px-1.5 rounded-md text-[11px] font-bold text-slate-600 hover:bg-slate-100 transition cursor-pointer';
    }

    if (els.modeHint) {
        els.modeHint.textContent = showLeader
            ? '枠と引出線先端(●)を独立ドラッグ可能'
            : '引出線なしの独立メモボックスとして配置';
    }

    if (els.targetWrap && els.targetLabel) {
        const showTarget = showLeader && Boolean(targetLabel);
        els.targetWrap.classList.toggle('hidden', !showTarget);
        if (showTarget) {
            els.targetLabel.textContent = targetLabel;
        }
    }

    if (els.titleInput) els.titleInput.value = callout.title || '';
    if (els.bodyInput) els.bodyInput.value = callout.body || '';

    els.colorBtns.forEach((btn) => {
        const active = btn.dataset.inspCalloutColor === callout.color_theme;
        btn.classList.toggle('ring-2', active);
        btn.classList.toggle('ring-indigo-600', active);
    });

    if (els.fontSizeInput) els.fontSizeInput.value = callout.font_size || '';
    if (els.widthInput) els.widthInput.value = Math.round(parseFloat(callout.box_width) || 76);
    if (els.heightInput) els.heightInput.value = Math.round(parseFloat(callout.box_height) || 28);
}

/**
 * 共通吹き出しインスペクタフォームのイベントを一度だけバインドする
 */
export function bindCalloutInspectorEvents({ getSelectedCallout, onUpdate, onDelete, onUnlink }) {
    const els = getEls();

    els.btnTypeLeader?.addEventListener('click', () => {
        const c = getSelectedCallout();
        if (c && c.show_leader === false) {
            onUpdate(c, { show_leader: true });
        }
    });

    els.btnTypeNote?.addEventListener('click', () => {
        const c = getSelectedCallout();
        if (c && c.show_leader !== false) {
            onUpdate(c, { show_leader: false });
        }
    });

    els.titleInput?.addEventListener('change', () => {
        const c = getSelectedCallout();
        if (c) onUpdate(c, { title: els.titleInput.value.trim() });
    });

    els.bodyInput?.addEventListener('change', () => {
        const c = getSelectedCallout();
        const val = els.bodyInput.value.trim();
        if (c && val) onUpdate(c, { body: val });
    });

    els.colorBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const c = getSelectedCallout();
            if (c) onUpdate(c, { color_theme: btn.dataset.inspCalloutColor });
        });
    });

    els.fontSizeInput?.addEventListener('change', () => {
        const c = getSelectedCallout();
        if (!c) return;
        const val = els.fontSizeInput.value ? parseFloat(els.fontSizeInput.value) : null;
        onUpdate(c, { font_size: val });
    });

    els.widthInput?.addEventListener('change', () => {
        const c = getSelectedCallout();
        if (c) {
            onUpdate(c, { box_width: Math.max(20, parseFloat(els.widthInput.value) || 76) });
        }
    });

    els.heightInput?.addEventListener('change', () => {
        const c = getSelectedCallout();
        if (c) {
            onUpdate(c, { box_height: Math.max(12, parseFloat(els.heightInput.value) || 28) });
        }
    });

    els.btnUnlink?.addEventListener('click', () => {
        const c = getSelectedCallout();
        if (c && onUnlink) onUnlink(c);
    });

    els.btnDelete?.addEventListener('click', () => {
        const c = getSelectedCallout();
        if (c && onDelete) onDelete(c);
    });
}
