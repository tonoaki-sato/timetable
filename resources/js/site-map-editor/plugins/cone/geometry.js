import { STREET_RAILS_X } from './constants.js';

/**
 * コーン図 スナップ計算・2m連結点列算出・近傍コーン探索
 */
export function computeSnapPoint(ctx, deps, rawX, rawY, excludeIds = new Set()) {
    deps.renderer.clearOverlays();
    if (!ctx.state.snapEnabled) return { x: rawX, y: rawY };

    let sx = rawX;
    let sy = rawY;
    const thresh = 2.0;

    for (const railX of STREET_RAILS_X) {
        if (Math.abs(rawX - railX) <= thresh) {
            sx = railX;
            deps.renderer.drawGuideLine(railX, 80, railX, 1100);
            break;
        }
    }

    for (const other of ctx.state.cones) {
        if (excludeIds.has(other.id)) continue;
        const ox = parseFloat(other.pos_x);
        const oy = parseFloat(other.pos_y);
        if (Math.abs(ox - rawX) <= thresh) {
            sx = ox;
            deps.renderer.drawGuideLine(ox, Math.min(sy, oy) - 12, ox, Math.max(sy, oy) + 12);
        }
        if (Math.abs(oy - rawY) <= thresh) {
            sy = oy;
            deps.renderer.drawGuideLine(Math.min(sx, ox) - 12, oy, Math.max(sx, ox) + 12, oy);
        }
    }

    return { x: Math.round(sx * 100) / 100, y: Math.round(sy * 100) / 100 };
}

export function computeLinePreviewPoints(ctx, startX, startY, endX, endY) {
    const { scaleRatio } = ctx.config;
    const dx = endX - startX;
    const dy = endY - startY;
    const distPt = Math.hypot(dx, dy);
    const distM = distPt / scaleRatio;
    const barLenPt = 2.0 * scaleRatio;

    let ux = 1;
    let uy = 0;
    if (distPt >= 0.5) {
        ux = dx / distPt;
        uy = dy / distPt;
    }

    const points = [];
    if (ctx.state.selectedPitchMode === 'fixed_2m') {
        const spans = Math.min(40, Math.max(1, Math.round(distM / 2.0)));
        for (let i = 0; i <= spans; i++) {
            points.push({
                x: Math.round((startX + ux * (i * barLenPt)) * 100) / 100,
                y: Math.round((startY + uy * (i * barLenPt)) * 100) / 100,
            });
        }
    } else {
        const spans = Math.min(40, Math.max(1, Math.ceil(distM / 2.0)));
        for (let i = 0; i <= spans; i++) {
            const t = i / spans;
            points.push({
                x: Math.round((startX + dx * t) * 100) / 100,
                y: Math.round((startY + dy * t) * 100) / 100,
            });
        }
    }
    return points;
}

export function findNearestCone(ctx, svgX, svgY, maxDistPt = 6.0) {
    let best = null;
    let bestDist = maxDistPt;
    for (const c of ctx.state.cones) {
        const d = Math.hypot(parseFloat(c.pos_x) - svgX, parseFloat(c.pos_y) - svgY);
        if (d <= bestDist) {
            bestDist = d;
            best = c;
        }
    }
    return best;
}
