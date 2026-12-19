/**
 * ござ市 出店・機材・料金一覧 閲覧専用詳細モーダルスクリプト (CSP準拠・外部ESモジュール)
 */
document.addEventListener('DOMContentLoaded', () => {
    const detailModal = document.getElementById('modal-goza-roster-detail');
    if (!detailModal) {
        return;
    }

    const setText = (id, value) => {
        const el = document.getElementById(id);
        if (el) {
            el.textContent = value && String(value).trim() !== '' ? String(value) : '—';
        }
    };

    const formatYen = (amount) => `¥${Number(amount || 0).toLocaleString()}`;

    const closeModal = () => {
        detailModal.classList.add('hidden');
    };

    document.querySelectorAll('.btn-view-goza-roster-detail').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.application || '{}');
            } catch {
                return;
            }

            setText('roster-detail-code', payload.application_code);
            setText('roster-detail-status', payload.status_label);
            setText('roster-detail-vendor', payload.vendor_name);
            setText('roster-detail-member-type', payload.member_type_label);
            setText('roster-detail-booth-name', payload.booth_name);
            setText('roster-detail-representative', payload.vendor_contact_person);
            setText('roster-detail-phone', payload.vendor_contact);
            setText('roster-detail-booth-fee', formatYen(payload.booth_fee_subtotal));
            setText('roster-detail-rental-fee', formatYen(payload.rental_fee_subtotal));
            setText('roster-detail-total-fee', formatYen(payload.total_fee));
            setText('roster-detail-items', [payload.items_summary, payload.item_details].filter(Boolean).join('\n'));
            setText('roster-detail-memo', payload.consultation_memo);

            const breakdownEl = document.getElementById('roster-detail-breakdown');
            if (breakdownEl) {
                breakdownEl.replaceChildren();

                const lines = Array.isArray(payload.lines) ? payload.lines : [];
                lines.forEach((line) => {
                    const p = document.createElement('p');
                    p.textContent = `区画: ${line.booth_category_label} × ${Number(line.booth_units || 0).toFixed(1)}区画 = ${formatYen(line.subtotal_fee)}`;
                    breakdownEl.appendChild(p);
                });

                const equipments = Array.isArray(payload.equipments) ? payload.equipments : [];
                equipments.forEach((eq) => {
                    const qty = Number(eq.requested_qty || 0);
                    if (qty <= 0) {
                        return;
                    }
                    const bundled = Number(eq.bundled_qty || 0);
                    const bundledNote = bundled > 0 ? `（うちセット込${bundled}${eq.unit_label || ''} 0円）` : '';
                    const p = document.createElement('p');
                    p.textContent = `貸出機材: ${eq.name || '備品'} × ${qty}${eq.unit_label || ''}${bundledNote} = ${formatYen(eq.subtotal_fee)}`;
                    breakdownEl.appendChild(p);
                });

                const adjustment = Number(payload.fee_adjustment || 0);
                if (adjustment !== 0) {
                    const sign = adjustment > 0 ? '+' : '';
                    const reason = payload.adjustment_reason ? `（${payload.adjustment_reason}）` : '';
                    const p = document.createElement('p');
                    p.className = 'text-amber-700 font-bold';
                    p.textContent = `特例調整: ${sign}${formatYen(adjustment)}${reason}`;
                    breakdownEl.appendChild(p);
                }

                if (breakdownEl.childNodes.length === 0) {
                    const p = document.createElement('p');
                    p.className = 'text-slate-400';
                    p.textContent = '明細はありません。';
                    breakdownEl.appendChild(p);
                }
            }

            detailModal.classList.remove('hidden');
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !detailModal.classList.contains('hidden')) {
            closeModal();
        }
    });
});
