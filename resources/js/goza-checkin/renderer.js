/**
 * 本陣受付・集金・支給・備品引渡返却 DOM 再描画モジュール (Strict CSP準拠)
 */

/**
 * 上部 KPI カード4枚を最新サマリーで更新
 *
 * @param {Record<string, number>} summary
 */
export function updateKpiSummary(summary) {
    if (!summary) return;

    const setText = (selector, value) => {
        const el = document.querySelector(selector);
        if (el) el.textContent = value;
    };

    setText('[data-kpi="checked_in"]', String(summary.checked_in_count ?? 0));
    setText('[data-kpi="expected"]', String(summary.expected_count ?? 0));
    setText('[data-kpi="absent"]', String(summary.absent_count ?? 0));
    setText('[data-kpi="approved"]', String(summary.approved_count ?? 0));
    setText('[data-kpi="collected_today"]', `¥${Number(summary.collected_today_amount ?? 0).toLocaleString('ja-JP')}`);
    setText('[data-kpi="extra_bag_sales"]', `¥${Number(summary.extra_bag_sales_today_amount ?? 0).toLocaleString('ja-JP')}`);

    const unpaidCount = Number(summary.unpaid_all_count ?? 0);
    const unpaidEl = document.querySelector('[data-kpi="unpaid_all"]');
    if (unpaidEl) {
        unpaidEl.textContent = `申込横断 未集金残り ${unpaidCount} 件`;
        unpaidEl.className = `mt-1 text-[10px] ${unpaidCount > 0 ? 'text-amber-700 font-bold' : 'text-emerald-700'}`;
    }

    const unreturnedCount = Number(summary.unreturned_apps_count ?? 0);
    const unreturnedEl = document.querySelector('[data-kpi="unreturned_apps"]');
    if (unreturnedEl) {
        unreturnedEl.textContent = String(unreturnedCount);
        unreturnedEl.className = `text-2xl font-bold ${unreturnedCount > 0 ? 'text-red-700' : 'text-emerald-700'}`;
    }
}

/**
 * 1店舗分の単一レスポンシブ行カード（article[data-checkin-row]）を最新状態で再描画
 *
 * @param {HTMLElement} rowEl
 * @param {Record<string, any>} row
 */
export function updateCheckinRow(rowEl, row) {
    if (!rowEl || !row) return;

    const isAbsent = Boolean(row.is_absent);
    rowEl.className = `p-3 md:px-4 md:py-2.5 md:grid md:grid-cols-12 md:gap-2 md:items-center space-y-2.5 md:space-y-0 text-xs transition ${
        isAbsent ? 'bg-slate-50/80 text-slate-500' : 'bg-white hover:bg-slate-50/60'
    }`;

    // 絞り込み用 dataset を同期
    rowEl.dataset.attendance = String(row.attendance_status || 'expected');
    rowEl.dataset.unpaid = row.paid_anywhere ? '0' : '1';
    rowEl.dataset.unreturned = Number(row.unreturned_qty || 0) > 0 ? '1' : '0';

    // 1. 出欠バッジ＋受付時刻
    const attBadge = rowEl.querySelector('[data-role="attendance-badge"]');
    if (attBadge) {
        attBadge.textContent = row.attendance_label || '';
        attBadge.className = `inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold border ${row.attendance_badge_classes || ''}`;
    }
    const checkedInAtEl = rowEl.querySelector('[data-role="checked-in-at"]');
    if (checkedInAtEl) {
        if (row.checked_in_at) {
            checkedInAtEl.textContent = `${row.checked_in_at} 受付`;
            checkedInAtEl.classList.remove('hidden');
        } else {
            checkedInAtEl.textContent = '';
            checkedInAtEl.classList.add('hidden');
        }
    }

    // 2. 集金バッジ＋追加ゴミ袋売上
    const paymentBadge = rowEl.querySelector('[data-role="payment-badge"]');
    if (paymentBadge) {
        if (row.paid_other_day) {
            paymentBadge.textContent = `✓ ${row.paid_other_day_label || '他日程'}で集金済`;
            paymentBadge.className = 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200';
        } else if (row.paid_today) {
            paymentBadge.textContent = `✓ 本日集金済 (¥${Number(row.collected_amount || 0).toLocaleString('ja-JP')})`;
            paymentBadge.className = 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200';
        } else {
            paymentBadge.textContent = `要集金 ¥${Number(row.total_fee || 0).toLocaleString('ja-JP')}`;
            paymentBadge.className = 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-red-50 text-red-800 border border-red-200';
        }
    }
    const bagSalesEl = rowEl.querySelector('[data-role="bag-sales"]');
    if (bagSalesEl) {
        const sales = Number(row.extra_bag_sales_amount || 0);
        if (sales > 0) {
            bagSalesEl.textContent = `+ゴミ袋 ¥${sales.toLocaleString('ja-JP')}`;
            bagSalesEl.classList.remove('hidden');
        } else {
            bagSalesEl.textContent = '';
            bagSalesEl.classList.add('hidden');
        }
    }

    // 3. 許可証 / 基本ゴミ袋
    const permitStatusEl = rowEl.querySelector('[data-role="permit-status"]');
    if (permitStatusEl) {
        if (row.permit_other_day) {
            permitStatusEl.textContent = `✓ 許可証: ${row.permit_other_day_label || '他日程'}済`;
            permitStatusEl.className = 'text-emerald-700 font-bold';
        } else if (row.permit_today) {
            permitStatusEl.textContent = '✓ 許可証: 本日交付';
            permitStatusEl.className = 'text-emerald-700 font-bold';
        } else {
            permitStatusEl.textContent = '□ 許可証: 未交付';
            permitStatusEl.className = 'text-amber-700 font-bold';
        }
    }
    const bagsStatusEl = rowEl.querySelector('[data-role="bags-status"]');
    if (bagsStatusEl) {
        if (row.bags_other_day) {
            bagsStatusEl.textContent = `✓ 袋45L×2: ${row.bags_other_day_label || '他日程'}済`;
            bagsStatusEl.className = 'text-emerald-700 font-bold';
        } else if (row.bags_today) {
            bagsStatusEl.textContent = '✓ 袋45L×2: 本日交付';
            bagsStatusEl.className = 'text-emerald-700 font-bold';
        } else {
            bagsStatusEl.textContent = '□ 袋45L×2: 未交付';
            bagsStatusEl.className = 'text-amber-700 font-bold';
        }
    }

    // 4. 貸出備品サマリー
    const equipSummaryEl = rowEl.querySelector('[data-role="equip-summary"]');
    if (equipSummaryEl && Number(row.requested_equip_total || 0) > 0) {
        const reqTotal = Number(row.requested_equip_total || 0);
        const delivTotal = Number(row.delivered_equip_total || 0);
        const retTotal = Number(row.returned_equip_total || 0);
        const unret = Number(row.unreturned_qty || 0);

        const numbersDiv = document.createElement('div');
        numbersDiv.className = 'font-mono';
        numbersDiv.textContent = `契約 ${reqTotal} ／ 引渡 ${delivTotal} ／ 返却 ${retTotal}`;

        const badge = document.createElement('span');
        if (unret > 0) {
            badge.className = 'inline-block mt-0.5 px-1.5 py-0.2 rounded text-[10px] bg-red-50 text-red-700 border border-red-200 font-bold';
            badge.textContent = `未返却 ${unret}`;
        } else if (delivTotal > 0) {
            badge.className = 'inline-block mt-0.5 px-1.5 py-0.2 rounded text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold';
            badge.textContent = '本日返却完了';
        } else if (isAbsent) {
            badge.className = 'text-[10px] text-slate-400';
            badge.textContent = '欠席（引渡なし）';
        }

        equipSummaryEl.replaceChildren(numbersDiv);
        if (badge.textContent) {
            equipSummaryEl.appendChild(badge);
        }
    }

    // 5. モーダル起動ボタンの dataset 更新 & 1タップボタン表示切替
    const checkinBtn = rowEl.querySelector('[data-action="open-checkin-modal"]');
    if (checkinBtn) {
        const d = checkinBtn.dataset;
        d.attendanceStatus = String(row.attendance_status || 'expected');
        d.paidOtherDay = row.paid_other_day ? '1' : '0';
        d.paidOtherLabel = String(row.paid_other_day_label || '');
        d.paidToday = row.paid_today ? '1' : '0';
        d.collectedAmount = String(row.paid_today ? (row.collected_amount ?? row.total_fee ?? 0) : (row.total_fee ?? 0));
        d.permitOtherDay = row.permit_other_day ? '1' : '0';
        d.permitOtherLabel = String(row.permit_other_day_label || '');
        d.permitToday = row.permit_today ? '1' : '0';
        d.bagsOtherDay = row.bags_other_day ? '1' : '0';
        d.bagsOtherLabel = String(row.bags_other_day_label || '');
        d.bagsToday = row.bags_today ? '1' : '0';
        d.bag45Qty = String(row.extra_bag_45l_qty ?? 0);
        d.bag70Qty = String(row.extra_bag_70l_qty ?? 0);
        d.notes = String(row.notes ?? '');
    }

    const handoverBtn = rowEl.querySelector('[data-action="open-handover-modal"]');
    if (handoverBtn) {
        handoverBtn.dataset.handovers = JSON.stringify(row.handovers || []);
    }

    const quickCheckinBtn = rowEl.querySelector('[data-action="quick-checkin"]');
    if (quickCheckinBtn) {
        const needsCheckin = row.attendance_status !== 'checked_in'
            || !row.paid_anywhere
            || !row.permit_anywhere
            || !row.bags_anywhere;
        quickCheckinBtn.classList.toggle('hidden', !needsCheckin);
    }

    const quickDeliverBtn = rowEl.querySelector('[data-action="quick-deliver-all"]');
    const quickReturnBtn = rowEl.querySelector('[data-action="quick-return-all"]');
    if (quickDeliverBtn && quickReturnBtn) {
        const reqTotal = Number(row.requested_equip_total || 0);
        const delivTotal = Number(row.delivered_equip_total || 0);
        const unret = Number(row.unreturned_qty || 0);
        quickDeliverBtn.classList.toggle('hidden', reqTotal <= 0 || delivTotal >= reqTotal);
        quickReturnBtn.classList.toggle('hidden', unret <= 0);
    }
}
