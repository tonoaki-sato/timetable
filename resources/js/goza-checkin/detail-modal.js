import { parseJsonDataset } from '../utils/dom.js';
import { closeModal, openModal } from '../utils/modal.js';
import { formatYen, setText } from './kpi-calculator.js';

/**
 * ござ市 当日受付・集金 閲覧専用詳細モーダル
 */
export function initCheckinDetailModal() {
    const detailModal = document.getElementById('gozaReceptionDetailModal');
    if (!detailModal) {
        return;
    }

    const closeDetailModal = () => closeModal(detailModal);

    const fillList = (id, items, formatter, emptyLabel) => {
        const ul = document.getElementById(id);
        if (!ul) {
            return;
        }
        ul.textContent = '';
        if (!Array.isArray(items) || items.length === 0) {
            const li = document.createElement('li');
            li.className = 'text-slate-400';
            li.textContent = emptyLabel;
            ul.appendChild(li);
            return;
        }
        items.forEach((item) => {
            const li = document.createElement('li');
            li.textContent = formatter(item);
            ul.appendChild(li);
        });
    };

    document.querySelectorAll('[data-open-reception-detail]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const d = parseJsonDataset(btn, 'detail');
            if (!d) {
                return;
            }

            const codes = Array.isArray(d.booth_codes) && d.booth_codes.length > 0 ? d.booth_codes.join(', ') : '未配置';
            setText(document.getElementById('gozaDetailTitle'), d.vendor_name || '(名称未設定)');
            setText(
                document.getElementById('gozaDetailSub'),
                `[${codes}] ${d.application_code || ''}${d.vendor_kana ? ` / ${d.vendor_kana}` : ''}`,
            );
            setText(document.getElementById('detailBoothFee'), formatYen(d.booth_fee_subtotal));
            setText(document.getElementById('detailRentalFee'), formatYen(d.rental_fee_subtotal));
            const adj = Number(d.fee_adjustment || 0);
            setText(document.getElementById('detailAdjustment'), `${adj > 0 ? '+' : ''}${formatYen(adj)}`);
            setText(document.getElementById('detailAdjustmentReason'), d.adjustment_reason ? `理由: ${d.adjustment_reason}` : '');
            setText(document.getElementById('detailTotalFee'), formatYen(d.total_fee));
            const payLabel = d.payment_completed
                ? `集金済 ${formatYen(d.collected_amount)}${d.collected_day ? ` (${d.collected_day}日目)` : ''}`
                : '未集金';
            setText(document.getElementById('detailPaymentStatus'), payLabel);
            setText(document.getElementById('detailParticipation'), d.participation_label || '両日');
            setText(
                document.getElementById('detailAttendancePair'),
                `1日目: ${d.day1_status_label || '—'} ／ 2日目: ${d.day2_status_label || '—'}`,
            );
            setText(document.getElementById('detailMemberType'), d.member_type_label || '—');
            setText(document.getElementById('detailItemsSummary'), d.items_summary || '—');
            setText(document.getElementById('detailContactPerson'), d.contact_person || '—');
            setText(document.getElementById('detailContact'), d.contact || '—');

            fillList(
                'detailLinesList',
                d.lines,
                (l) => `・${l.category_label} ${l.booth_units}区画 (${formatYen(l.subtotal_fee)})`,
                '区分明細なし',
            );
            fillList(
                'detailEquipmentsList',
                d.equipments,
                (eq) => {
                    const pack = Number(eq.unit_pack_size || 1) > 1 ? ` [実${eq.physical_qty}個]` : '';
                    const bundle = Number(eq.bundled_qty || 0) > 0 ? ` [付属無料${eq.bundled_qty}${eq.unit_label}]` : '';
                    return `・${eq.name} ×${eq.requested_qty}${eq.unit_label}${pack}${bundle} (${formatYen(eq.subtotal_fee)})`;
                },
                '貸出備品なし',
            );
            fillList(
                'detailItemSalesList',
                d.item_sales,
                (s) =>
                    `・[${s.sale_day}日目] ${s.item_name} ×${s.quantity}${s.unit_label} (${formatYen(s.subtotal_amount)})${s.notes ? ` — ${s.notes}` : ''}`,
                '当日追加販売なし',
            );

            const watchEl = document.getElementById('detailWatchlistFlag');
            if (watchEl) {
                watchEl.classList.toggle('hidden', !d.is_watchlisted);
            }
            setText(document.getElementById('detailVendorNotes'), d.vendor_notes ? `出店者メモ: ${d.vendor_notes}` : '');
            setText(document.getElementById('detailConsultationMemo'), d.consultation_memo ? `相談メモ: ${d.consultation_memo}` : '');

            openModal(detailModal);
        });
    });

    document.querySelectorAll('[data-close-detail-modal]').forEach((el) => {
        el.addEventListener('click', closeDetailModal);
    });
}
