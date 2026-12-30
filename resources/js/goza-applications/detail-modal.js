import { parseJsonDataset } from '../utils/dom.js';
import { openModal } from '../utils/modal.js';

/**
 * ござ市 申込台帳 閲覧詳細モーダル
 */
export function initGozaAppDetailModal(detailModal) {
    if (!detailModal) return;

    const setText = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val || '—';
    };

    document.querySelectorAll('.btn-view-goza-app').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'application');
            if (!payload) return;

            setText('detail-goza-code-vendor', `${payload.application_code || ''} ／ ${payload.vendor_name || ''}`);
            setText('detail-goza-fee', `${Number(payload.total_fee || 0).toLocaleString()} 円`);
            setText(
                'detail-goza-contact',
                `${payload.vendor_contact || '—'}（${payload.vendor_contact_method_label || ''} / ${payload.vendor_email || '—'}）`,
            );
            setText('detail-goza-safety', `${payload.food_hygiene_label || ''} ／ ${payload.fire_usage_label || ''}`);
            setText('detail-goza-items', [payload.items_summary, payload.item_details].filter(Boolean).join('\n'));
            setText('detail-goza-memo', payload.consultation_memo || '');

            const breakdownEl = document.getElementById('detail-goza-breakdown');
            if (breakdownEl) {
                breakdownEl.replaceChildren();
                (payload.lines || []).forEach((line) => {
                    const p = document.createElement('p');
                    p.textContent = `区画: ${line.booth_category_label} × ${line.booth_units}区画 = ${Number(line.subtotal_fee).toLocaleString()}円`;
                    breakdownEl.appendChild(p);
                });
                (payload.equipments || []).forEach((eq) => {
                    const p = document.createElement('p');
                    const bundled = Number(eq.bundled_qty || 0);
                    const bundledNote = bundled > 0 ? `（うちセット込${bundled}${eq.unit_label} 0円）` : '';
                    p.textContent = `貸出品: ${eq.name} × ${eq.requested_qty}${eq.unit_label}${bundledNote} = ${Number(eq.subtotal_fee).toLocaleString()}円`;
                    breakdownEl.appendChild(p);
                });
            }

            const historyEl = document.getElementById('detail-goza-vendor-history');
            if (historyEl) {
                historyEl.replaceChildren();
                const evals = payload.vendor_evaluations || [];
                const rels = payload.vendor_relations || [];
                if (evals.length === 0 && rels.length === 0) {
                    const p = document.createElement('p');
                    p.className = 'text-slate-400';
                    p.textContent = '過去評価・相性関係はありません（または閲覧制限）。';
                    historyEl.appendChild(p);
                } else {
                    evals.forEach((ev) => {
                        const p = document.createElement('p');
                        p.textContent = `[評価] ${ev.edition_name}: ${ev.grade_label} ${ev.notes || ''}`;
                        historyEl.appendChild(p);
                    });
                    rels.forEach((rel) => {
                        const p = document.createElement('p');
                        p.textContent = `[関係] ${rel.relation_label}: ${rel.related_vendor_name} ${rel.reason || ''}`;
                        historyEl.appendChild(p);
                    });
                }
            }

            openModal(detailModal);
        });
    });
}
