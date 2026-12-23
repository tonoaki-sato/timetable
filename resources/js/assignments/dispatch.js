export function initDispatch(switchTab) {
    // 空き時間タイムラインのバー・目盛り位置を CSSOM 経由で設定（Strict CSP 遵守）
    document.querySelectorAll('.js-timeline-marker').forEach((marker) => {
        const leftPct = Number(marker.dataset.leftPct ?? '0');
        marker.style.left = `${leftPct}%`;
    });

    document.querySelectorAll('.js-timeline-bar').forEach((bar) => {
        const startPct = Number(bar.dataset.startPct ?? '0');
        const widthPct = Number(bar.dataset.widthPct ?? '0');
        bar.style.left = `${startPct}%`;
        bar.style.width = `${widthPct}%`;
    });

    // 増員要請からの応援先プリフィル
    document.querySelectorAll('.js-prefill-dispatch').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.targetSectionId || '';
            const requestId = btn.dataset.requestId || '';

            switchTab('dispatch');

            document.querySelectorAll('.js-dispatch-target-section').forEach((sel) => {
                if (targetId && Array.from(sel.options).some((o) => o.value === targetId)) {
                    sel.value = targetId;
                }
            });
            document.querySelectorAll('.js-dispatch-section-request-id').forEach((input) => {
                input.value = requestId;
            });

            const firstSelect = document.querySelector('.js-dispatch-target-section');
            firstSelect?.focus();
        });
    });
}
