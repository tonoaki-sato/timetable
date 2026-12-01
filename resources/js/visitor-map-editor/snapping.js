/**
 * 来場者マップエディタ用 磁気スナップ（横列吸い付き）＆重なり自動回避計算（純粋モジュール）
 */
export const PIN_RADIUS = 13.5;
export const MIN_SPOT_DIST = 32;
export const MIN_FACILITY_DIST = 36;

export const CANONICAL_LANES = [
    { y: 114, label: '東側 A列に吸着', threshold: 20 },
    { y: 188, label: '西側 B列に吸着', threshold: 20 },
    { y: 252, label: '駐車場 上段に吸着', threshold: 16 },
    { y: 288, label: '駐車場 下段に吸着', threshold: 16 },
];

function round2(val) {
    return Math.round(val * 100) / 100;
}

function clamp(val, min, max) {
    return Math.max(min, Math.min(max, val));
}

function pushOutOfSouthSideRoad(x, y, section) {
    if (section !== 'south') {
        return x;
    }
    if (Math.abs(y - 114) < 12 && x > 202 && x < 254) {
        return x < 228 ? 198 : 258;
    }
    if (Math.abs(y - 188) < 12 && x > 340 && x < 394) {
        return x < 367 ? 336 : 398;
    }
    return x;
}

function isInSouthSideRoad(x, y, section) {
    if (section !== 'south') {
        return false;
    }
    if (Math.abs(y - 114) < 12 && x > 202 && x < 254) {
        return true;
    }
    if (Math.abs(y - 188) < 12 && x > 340 && x < 394) {
        return true;
    }
    return false;
}

function collectObstacles(spots, facilities, section, selfType, selfId) {
    const obstacles = [];
    (spots || []).forEach((s) => {
        if (s.map_section !== section || !s.show_on_map) return;
        if (s.pin_x === null || s.pin_y === null) return;
        if (selfType === 'spot' && s.id === selfId) return;
        obstacles.push({
            id: s.id,
            x: Number(s.pin_x),
            y: Number(s.pin_y),
            isFacility: false,
        });
    });

    (facilities || []).forEach((f) => {
        if (f.map_section !== section) return;
        if (f.pos_x === null || f.pos_y === null) return;
        if (selfType === 'facility' && f.id === selfId) return;
        obstacles.push({
            id: f.id,
            x: Number(f.pos_x),
            y: Number(f.pos_y),
            isFacility: true,
        });
    });

    return obstacles;
}

function findCollision(cx, cy, obstacles, selfIsFacility) {
    for (let i = 0; i < obstacles.length; i++) {
        const o = obstacles[i];
        const minDist = (selfIsFacility || o.isFacility) ? MIN_FACILITY_DIST : MIN_SPOT_DIST;
        if (Math.hypot(cx - o.x, cy - o.y) < minDist) {
            return o;
        }
    }
    return null;
}

/**
 * ドラッグ中またはドロップ時の磁気スナップ＋重なり自動回避座標を計算
 */
export function computeSnappedPosition({
    x,
    y,
    section,
    type,
    itemId,
    spots,
    facilities,
    snapEnabled = true,
    avoidOverlap = true,
    viewbox = { minX: 0, minY: 0, width: 960, height: 330 },
}) {
    const minX = Number(viewbox.minX || 0) + 24;
    const maxX = Number(viewbox.minX || 0) + Number(viewbox.width || 960) - 24;
    const minY = Number(viewbox.minY || 0) + 24;
    const maxY = Number(viewbox.minY || 0) + Number(viewbox.height || 330) - 22;

    let nx = clamp(Number(x), minX, maxX);
    let ny = clamp(Number(y), minY, maxY);

    const selfIsFacility = type === 'facility';
    const obstacles = collectObstacles(spots, facilities, section, type, itemId);

    let guideY = null;
    let guideLabel = null;
    let guideX = null;
    let snappedCanonical = false;

    if (snapEnabled) {
        let bestLane = null;
        let bestDist = Infinity;
        CANONICAL_LANES.forEach((lane) => {
            const dist = Math.abs(ny - lane.y);
            if (dist <= lane.threshold && dist < bestDist) {
                bestDist = dist;
                bestLane = lane;
            }
        });

        if (bestLane) {
            ny = bestLane.y;
            guideY = bestLane.y;
            guideLabel = bestLane.label;
            snappedCanonical = true;
        } else {
            // レーン外でも近傍ピンと水平揃え
            let nearestY = null;
            let nearestYDist = 10;
            obstacles.forEach((o) => {
                const dy = Math.abs(ny - o.y);
                if (dy < nearestYDist) {
                    nearestYDist = dy;
                    nearestY = o.y;
                }
            });
            if (nearestY !== null) {
                ny = nearestY;
                guideY = nearestY;
                guideLabel = '近傍ピンと水平揃え';
            }
        }

        // 駐車場エリア内の縦列揃え（上下段間で ±6px 以内）
        if (ny >= 225) {
            let nearestX = null;
            let nearestXDist = 6;
            obstacles.forEach((o) => {
                if (o.y < 225 || Math.abs(o.y - ny) < 20) return;
                const dx = Math.abs(nx - o.x);
                if (dx < nearestXDist) {
                    nearestXDist = dx;
                    nearestX = o.x;
                }
            });
            if (nearestX !== null) {
                nx = nearestX;
                guideX = nearestX;
            }
        }

        nx = pushOutOfSouthSideRoad(nx, ny, section);
    }

    let displaced = false;
    const initialCollision = avoidOverlap ? findCollision(nx, ny, obstacles, selfIsFacility) : null;

    if (avoidOverlap && initialCollision) {
        displaced = true;
        let resolved = false;

        // 水平レーンに吸着中の場合は、同一 Y を維持したまま最寄りの空き X へスライド
        if (guideY !== null) {
            for (let offset = 2; offset <= 420; offset += 2) {
                const candidates = [nx + offset, nx - offset];
                for (let c = 0; c < candidates.length; c++) {
                    const cx = candidates[c];
                    if (cx < minX || cx > maxX) continue;
                    if (snapEnabled && isInSouthSideRoad(cx, ny, section)) continue;
                    if (!findCollision(cx, ny, obstacles, selfIsFacility)) {
                        nx = cx;
                        resolved = true;
                        break;
                    }
                }
                if (resolved) break;
            }
        }

        // 自由領域またはレーン上満杯時はスパイラル探索で最寄り空き座標を取得
        if (!resolved) {
            const angles = 16;
            for (let r = 8; r <= 120; r += 6) {
                for (let a = 0; a < angles; a++) {
                    const rad = (2 * Math.PI * a) / angles;
                    const cx = clamp(nx + r * Math.cos(rad), minX, maxX);
                    const cy = clamp(ny + r * Math.sin(rad), minY, maxY);
                    if (snapEnabled && isInSouthSideRoad(cx, cy, section)) continue;
                    if (!findCollision(cx, cy, obstacles, selfIsFacility)) {
                        nx = cx;
                        ny = cy;
                        if (snappedCanonical && Math.abs(cy - guideY) > 1) {
                            guideY = null;
                            guideLabel = null;
                        }
                        resolved = true;
                        break;
                    }
                }
                if (resolved) break;
            }
        }
    }

    return {
        x: round2(nx),
        y: round2(ny),
        guideY,
        guideLabel,
        guideX,
        displaced,
        collidedObstacle: initialCollision,
    };
}

/**
 * 新規スポット・施設追加時に重ならない空き座標を返す
 */
export function findOpenSpawnPosition({
    section,
    preferredX,
    preferredY,
    type,
    spots,
    facilities,
    viewbox,
}) {
    const res = computeSnappedPosition({
        x: preferredX,
        y: preferredY,
        section,
        type,
        itemId: -1,
        spots,
        facilities,
        snapEnabled: true,
        avoidOverlap: true,
        viewbox,
    });
    return { x: res.x, y: res.y };
}
