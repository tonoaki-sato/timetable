/**
 * 白地図エディタ共通 ホバーツールチップ制御
 */
export function moveTooltip(ctx, e, { clamp = false } = {}) {
    const { hoverTooltip, canvasContainer } = ctx.dom;
    if (!hoverTooltip || hoverTooltip.classList.contains('hidden')) return;
    const rect = canvasContainer?.getBoundingClientRect();
    if (!rect) return;

    let left = e.clientX - rect.left + 12;
    let top = e.clientY - rect.top + 12;
    if (clamp) {
        left = Math.min(rect.width - 230, Math.max(8, left));
        top = Math.min(rect.height - 90, Math.max(8, top));
    }

    hoverTooltip.style.left = `${left}px`;
    hoverTooltip.style.top = `${top}px`;
}

export function showTextTooltip(ctx, e, text) {
    const { hoverTooltip } = ctx.dom;
    if (!hoverTooltip) return;
    hoverTooltip.textContent = text;
    hoverTooltip.classList.remove('hidden');
    moveTooltip(ctx, e);
}

export function showLinesTooltip(ctx, e, lines) {
    const { hoverTooltip } = ctx.dom;
    if (!hoverTooltip || !Array.isArray(lines) || lines.length === 0) return;

    hoverTooltip.replaceChildren(
        ...lines.map((line, idx) => {
            const div = document.createElement('div');
            div.className = idx === 0 ? 'font-bold text-white' : 'text-slate-200 text-[10px] mt-0.5';
            div.textContent = String(line);
            return div;
        }),
    );
    hoverTooltip.classList.remove('hidden');
    moveTooltip(ctx, e, { clamp: true });
}

export function hideTooltip(ctx) {
    ctx.dom.hoverTooltip?.classList.add('hidden');
}
