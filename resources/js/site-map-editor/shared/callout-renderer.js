export const SVG_NS = 'http://www.w3.org/2000/svg';

export const CAD_FONT_FAMILY = "'Noto Sans JP', 'Hiragino Kaku Gothic ProN', 'Yu Gothic', sans-serif";

export const CALLOUT_COLORS = {
    amber: { border: '#d97706', bg: '#fffbeb', text: '#78350f', label: '注意 (黄)' },
    red: { border: '#dc2626', bg: '#fef2f2', text: '#7f1d1d', label: '重要 (赤)' },
    blue: { border: '#2563eb', bg: '#eff6ff', text: '#1e3a8a', label: '案内 (青)' },
    slate: { border: '#475569', bg: '#f8fafc', text: '#0f172a', label: 'メモ (灰)' },
};

export function createSvgEl(tag, attrs = {}) {
    const el = document.createElementNS(SVG_NS, tag);
    Object.entries(attrs).forEach(([k, v]) => {
        if (v !== undefined && v !== null) {
            el.setAttribute(k, String(v));
        }
    });
    return el;
}

export function wrapSvgLines(text, maxWidth, fontSize) {
    if (!text) return [];
    const lines = [];
    const paragraphs = String(text).replace(/\r\n/g, '\n').split('\n');
    for (const para of paragraphs) {
        if (para === '') {
            lines.push('');
            continue;
        }
        let cur = '';
        let estW = 0;
        for (const ch of para) {
            const cw = ch.charCodeAt(0) >= 0x2000 ? fontSize * 0.98 : fontSize * 0.56;
            if (cur && estW + cw > maxWidth) {
                lines.push(cur);
                cur = ch;
                estW = cw;
            } else {
                cur += ch;
                estW += cw;
            }
        }
        if (cur) lines.push(cur);
    }
    return lines;
}

/**
 * 吹き出し・独立メモの <g> 要素の中身を in-place (replaceChildren) で描画更新する
 */
export function populateCalloutGroup(groupEl, callout, isSelected = false, options = {}) {
    const showHandles = options.showHandles ?? isSelected;
    const interactive = options.interactive !== false;
    const theme = CALLOUT_COLORS[callout.color_theme] || CALLOUT_COLORS.amber;

    const showLeader = callout.show_leader !== false;
    const ax = parseFloat(callout.anchor_x) || 0;
    const ay = parseFloat(callout.anchor_y) || 0;
    const bx = parseFloat(callout.box_x) || 0;
    const by = parseFloat(callout.box_y) || 0;
    const bw = Math.max(20, parseFloat(callout.box_width) || 76);
    const bh = Math.max(12, parseFloat(callout.box_height) || 28);

    const nodes = [];

    if (showLeader) {
        const edgeX = Math.max(bx, Math.min(ax, bx + bw));
        const edgeY = Math.max(by, Math.min(ay, by + bh));

        nodes.push(
            createSvgEl('line', {
                x1: ax,
                y1: ay,
                x2: edgeX,
                y2: edgeY,
                stroke: '#ffffff',
                'stroke-width': '2.1',
                'stroke-linecap': 'round',
                'pointer-events': 'none',
            }),
        );
        nodes.push(
            createSvgEl('line', {
                x1: ax,
                y1: ay,
                x2: edgeX,
                y2: edgeY,
                stroke: theme.border,
                'stroke-width': '0.95',
                'stroke-linecap': 'round',
                'pointer-events': 'none',
            }),
        );
    }

    const boxAttrs = {
        x: bx,
        y: by,
        width: bw,
        height: bh,
        rx: '2',
        fill: theme.bg,
        stroke: isSelected ? '#2563eb' : theme.border,
        'stroke-width': isSelected ? '1.2' : '0.85',
    };
    if (interactive) {
        boxAttrs['data-callout-role'] = 'box';
    }
    nodes.push(createSvgEl('rect', boxAttrs));

    // 左アクセントバー
    nodes.push(
        createSvgEl('rect', {
            x: bx,
            y: by,
            width: '2.2',
            height: bh,
            rx: '0.8',
            fill: theme.border,
            'pointer-events': 'none',
        }),
    );

    // テキスト描画（白ハロー付き）
    const fs = callout.font_size ? parseFloat(callout.font_size) : 5.4;
    const lh = fs * 1.25;
    let curY = by + 2.2 + fs * 0.85;
    const textX = bx + 4.5;
    const maxTextW = Math.max(12, bw - 7.5);

    if (callout.title && String(callout.title).trim()) {
        const titleLines = wrapSvgLines(String(callout.title).trim(), maxTextW, fs);
        titleLines.forEach((line) => {
            if (curY > by + bh - 1.5) return;
            const t = createSvgEl('text', {
                x: textX,
                y: curY,
                'font-family': CAD_FONT_FAMILY,
                'font-size': `${fs}px`,
                'font-weight': 'bold',
                'text-rendering': 'geometricPrecision',
                'paint-order': 'stroke fill',
                stroke: '#ffffff',
                'stroke-width': '0.7',
                'stroke-linejoin': 'round',
                fill: theme.border,
                'pointer-events': 'none',
            });
            t.textContent = line;
            nodes.push(t);
            curY += lh;
        });
    }

    const bodyLines = wrapSvgLines(callout.body || '', maxTextW, fs * 0.94);
    bodyLines.forEach((line) => {
        if (curY > by + bh - 1.5) return;
        const t = createSvgEl('text', {
            x: textX,
            y: curY,
            'font-family': CAD_FONT_FAMILY,
            'font-size': `${(fs * 0.94).toFixed(2)}px`,
            'font-weight': '600',
            'text-rendering': 'geometricPrecision',
            'paint-order': 'stroke fill',
            stroke: '#ffffff',
            'stroke-width': '0.6',
            'stroke-linejoin': 'round',
            fill: theme.text,
            'pointer-events': 'none',
        });
        t.textContent = line;
        nodes.push(t);
        curY += lh * 0.95;
    });

    if (showLeader) {
        nodes.push(
            createSvgEl('circle', {
                cx: ax,
                cy: ay,
                r: isSelected ? '2.4' : '1.9',
                fill: theme.border,
                stroke: '#ffffff',
                'stroke-width': '0.7',
                'pointer-events': 'none',
            }),
        );
        if (interactive) {
            const anchorHit = createSvgEl('circle', {
                cx: ax,
                cy: ay,
                r: '4.8',
                fill: 'transparent',
                'data-callout-role': 'anchor',
            });
            anchorHit.style.cursor = 'crosshair';
            nodes.push(anchorHit);
        }
    }

    if (interactive && showHandles) {
        const resizeVis = createSvgEl('circle', {
            cx: bx + bw,
            cy: by + bh,
            r: '2.1',
            fill: '#ffffff',
            stroke: '#2563eb',
            'stroke-width': '0.8',
            'pointer-events': 'none',
        });
        nodes.push(resizeVis);

        const resizeHit = createSvgEl('circle', {
            cx: bx + bw,
            cy: by + bh,
            r: '4.8',
            fill: 'transparent',
            'data-callout-role': 'resize',
        });
        resizeHit.style.cursor = 'nwse-resize';
        nodes.push(resizeHit);
    }

    groupEl.replaceChildren(...nodes);
}

/**
 * 吹き出し・独立メモのインライン本文編集オーバーレイを開く
 */
export function openInlineCalloutBodyEditor(ctx, callout, onCommit) {
    const inlineEditor = ctx.dom?.inlineEditor;
    const svgContainer = ctx.dom?.svgContainer;
    const canvasContainer = ctx.dom?.canvasContainer;
    if (!inlineEditor || !svgContainer || !canvasContainer) return;

    const svg = svgContainer.querySelector('svg');
    if (!svg) return;

    const pt = svg.createSVGPoint();
    pt.x = (parseFloat(callout.box_x) || 0) + (parseFloat(callout.box_width) || 76) / 2;
    pt.y = (parseFloat(callout.box_y) || 0) + (parseFloat(callout.box_height) || 28) / 2;
    const screenPt = pt.matrixTransform(svg.getScreenCTM());
    const rect = canvasContainer.getBoundingClientRect();

    inlineEditor.value = callout.body || '';
    inlineEditor.style.width = '184px';
    inlineEditor.style.left = `${Math.max(8, screenPt.x - rect.left - 92)}px`;
    inlineEditor.style.top = `${Math.max(8, screenPt.y - rect.top - 30)}px`;
    inlineEditor.classList.remove('hidden');
    inlineEditor.focus();
    inlineEditor.select();

    let closed = false;
    const close = () => {
        if (closed) return;
        closed = true;
        inlineEditor.classList.add('hidden');
        inlineEditor.onblur = null;
        inlineEditor.onkeydown = null;
    };

    const commit = async () => {
        const nextBody = inlineEditor.value.trim();
        close();
        if (nextBody && nextBody !== (callout.body || '')) {
            await onCommit(callout, nextBody);
        }
    };

    inlineEditor.onblur = commit;
    inlineEditor.onkeydown = (ev) => {
        if (ev.key === 'Enter' && (ev.ctrlKey || ev.metaKey)) {
            ev.preventDefault();
            commit();
        } else if (ev.key === 'Escape') {
            close();
        }
    };
}

/**
 * 読み取り専用プレビューSVGへ吹き出し・独立メモ一覧を描画
 */
export function renderPreviewCallouts(svgRoot, callouts = []) {
    if (!svgRoot) return;
    let layer = svgRoot.querySelector('#preview-callouts-layer');
    if (!layer) {
        layer = createSvgEl('g', { id: 'preview-callouts-layer' });
        svgRoot.appendChild(layer);
    }
    layer.replaceChildren();
    (callouts || []).forEach((callout) => {
        const g = createSvgEl('g', { 'data-preview-callout-id': callout.id });
        populateCalloutGroup(g, callout, false, { showHandles: false, interactive: false });
        layer.appendChild(g);
    });
}
