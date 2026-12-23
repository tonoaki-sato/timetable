/**
 * 拠点マグネットスナップ & Shift 45°/90° 角度拘束ユーティリティ
 */
export const SNAP_DISTANCE_PT = 12;

export function findSnapPoint(ctx, rawX, rawY, excludePointId = null) {
    if (!ctx.state.snapEnabled) return null;

    let best = null;
    let bestDist = SNAP_DISTANCE_PT;

    ctx.state.points.forEach((pt) => {
        if (excludePointId !== null && pt.id === excludePointId) return;
        const px = parseFloat(pt.pos_x) || 0;
        const py = parseFloat(pt.pos_y) || 0;
        const dist = Math.hypot(px - rawX, py - rawY);
        if (dist <= bestDist) {
            bestDist = dist;
            best = {
                point: pt,
                x: Math.round(px * 100) / 100,
                y: Math.round(py * 100) / 100,
            };
        }
    });

    return best;
}

export function constrainAngle(originPt, targetPt) {
    if (!originPt) return targetPt;
    const dx = targetPt.x - originPt.x;
    const dy = targetPt.y - originPt.y;
    const dist = Math.hypot(dx, dy);
    if (dist < 1) return targetPt;

    const rawAngle = Math.atan2(dy, dx);
    const step = Math.PI / 4; // 45° 刻み (0, 45, 90, 135, 180...)
    const snappedAngle = Math.round(rawAngle / step) * step;

    return {
        x: Math.round((originPt.x + Math.cos(snappedAngle) * dist) * 100) / 100,
        y: Math.round((originPt.y + Math.sin(snappedAngle) * dist) * 100) / 100,
        snappedAngleDeg: Math.round(((snappedAngle * 180) / Math.PI + 360) % 360),
    };
}

export function resolveDraftPoint(ctx, rawPt, prevPt, shiftPressed) {
    const snapped = findSnapPoint(ctx, rawPt.x, rawPt.y);
    if (snapped) {
        return {
            x: snapped.x,
            y: snapped.y,
            snappedPoint: snapped.point,
            angleGuideOrigin: null,
        };
    }

    if (shiftPressed && prevPt) {
        const constrained = constrainAngle(prevPt, rawPt);
        return {
            x: constrained.x,
            y: constrained.y,
            snappedPoint: null,
            angleGuideOrigin: prevPt,
        };
    }

    return {
        x: Math.round(rawPt.x * 100) / 100,
        y: Math.round(rawPt.y * 100) / 100,
        snappedPoint: null,
        angleGuideOrigin: null,
    };
}
