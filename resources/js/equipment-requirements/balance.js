/**
 * 年次 資機材必要数・在庫管理: 過不足リアルタイム計算 & 未保存変更検知
 */

const BASE_BADGE_CLASSES = 'inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border';

/**
 * 過不足の表示テキストとクラスを算出する
 *
 * @param {number} autoQty
 * @param {string} reqRaw
 * @param {string} supplyRaw
 * @returns {{ text: string, className: string }}
 */
export function formatBalanceState(autoQty, reqRaw, supplyRaw) {
    const trimmedSupply = String(supplyRaw ?? '').trim();
    if (trimmedSupply === '') {
        return {
            text: '—',
            className: `${BASE_BADGE_CLASSES} bg-slate-50 text-slate-400 border-slate-200`,
        };
    }

    const trimmedReq = String(reqRaw ?? '').trim();
    const requiredQty = trimmedReq !== '' ? (parseInt(trimmedReq, 10) || 0) : (autoQty || 0);
    const supplyQty = parseInt(trimmedSupply, 10) || 0;
    const diff = supplyQty - requiredQty;

    if (diff > 0) {
        return {
            text: `+${diff}`,
            className: `${BASE_BADGE_CLASSES} bg-emerald-50 text-emerald-700 border-emerald-200`,
        };
    }

    if (diff < 0) {
        return {
            text: String(diff),
            className: `${BASE_BADGE_CLASSES} bg-rose-50 text-rose-700 border-rose-200`,
        };
    }

    return {
        text: '0',
        className: `${BASE_BADGE_CLASSES} bg-emerald-50 text-emerald-700 border-emerald-200`,
    };
}

/**
 * 一覧テーブルの過不足バッジ・レンタル概算金額リアルタイム更新と dirty 判定を初期化する
 *
 * @returns {{ hasOtherRowDirtyChanges: (excludeEquipmentId: string|number|null|undefined) => boolean }}
 */
export function initLiveBalanceCalculation() {
    const rows = Array.from(document.querySelectorAll('.edition-equip-row'));
    const initialStates = new Map();

    const readRowValues = (row) => {
        const reqInput = row.querySelector('.input-required-qty');
        const supplyInput = row.querySelector('.input-supply-qty');

        return {
            req: reqInput ? reqInput.value.trim() : null,
            supply: supplyInput ? supplyInput.value.trim() : null,
        };
    };

    const updateRowBalance = (row) => {
        const autoQty = parseInt(row.dataset.autoQty || '0', 10) || 0;
        const reqInput = row.querySelector('.input-required-qty');
        const supplyInput = row.querySelector('.input-supply-qty');
        const reqRaw = reqInput ? reqInput.value.trim() : '';

        const badge = row.querySelector('.badge-balance');
        if (badge && supplyInput) {
            const state = formatBalanceState(autoQty, reqRaw, supplyInput.value.trim());
            badge.textContent = state.text;
            badge.className = `badge-balance ${state.className}`;
        }

        const rentalSubtotalEl = row.querySelector('.rental-est-subtotal');
        const unitPriceRaw = row.dataset.unitPrice;
        if (rentalSubtotalEl && unitPriceRaw !== undefined && unitPriceRaw !== '') {
            const unitPrice = parseInt(unitPriceRaw, 10) || 0;
            const requiredQty = reqRaw !== '' ? (parseInt(reqRaw, 10) || 0) : autoQty;
            const subtotal = Math.max(0, requiredQty) * unitPrice;
            rentalSubtotalEl.textContent = `概算 ¥${subtotal.toLocaleString('ja-JP')}`;
            rentalSubtotalEl.classList.toggle('hidden', requiredQty <= 0);
        }
    };

    rows.forEach((row) => {
        const eqId = row.dataset.equipmentId;
        if (eqId) {
            initialStates.set(String(eqId), readRowValues(row));
        }

        const reqInput = row.querySelector('.input-required-qty');
        const supplyInput = row.querySelector('.input-supply-qty');
        reqInput?.addEventListener('input', () => updateRowBalance(row));
        supplyInput?.addEventListener('input', () => updateRowBalance(row));
    });

    const hasOtherRowDirtyChanges = (excludeEquipmentId) => {
        const excludedKey = excludeEquipmentId !== null && excludeEquipmentId !== undefined
            ? String(excludeEquipmentId)
            : '';

        return rows.some((row) => {
            const eqId = String(row.dataset.equipmentId || '');
            if (!eqId || eqId === excludedKey) {
                return false;
            }
            const initial = initialStates.get(eqId);
            if (!initial) {
                return false;
            }
            const current = readRowValues(row);
            return current.req !== initial.req || current.supply !== initial.supply;
        });
    };

    return { hasOtherRowDirtyChanges };
}
