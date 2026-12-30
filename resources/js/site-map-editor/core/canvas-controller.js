import { bindZoomButtons, zoomAround } from './shell.js';

/**
 * 白地図エディタ共通 ホイールズーム & Spaceパンキー制御
 */
export function bindWheelZoom(ctx, { zoomInFactor = 1.15, zoomOutFactor = 0.85 } = {}) {
    ctx.dom.canvasContainer?.addEventListener(
        'wheel',
        (e) => {
            e.preventDefault();
            zoomAround(ctx, e.deltaY < 0 ? zoomInFactor : zoomOutFactor, e.clientX, e.clientY);
        },
        { passive: false },
    );
}

export function handleSpaceKeyDown(ctx, e, onCursorChange) {
    if (e.code === 'Space' && !ctx.state.spacePressed) {
        e.preventDefault();
        ctx.state.spacePressed = true;
        if (typeof onCursorChange === 'function') onCursorChange();
        return true;
    }
    return false;
}

export function bindSpaceReleaseListeners(ctx, onCursorChange) {
    window.addEventListener('keyup', (e) => {
        if (e.code === 'Space') {
            ctx.state.spacePressed = false;
            if (typeof onCursorChange === 'function') onCursorChange();
        }
    });

    window.addEventListener('blur', () => {
        if (ctx.state.spacePressed) {
            ctx.state.spacePressed = false;
            if (typeof onCursorChange === 'function') onCursorChange();
        }
    });
}

export { bindZoomButtons };
