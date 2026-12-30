import { getCsrfToken } from '../utils/api.js';
import { parseJsonDataset } from '../utils/dom.js';
import { openModal } from '../utils/modal.js';

/**
 * 出展・出店者マスター 閲覧・評価・相性詳細モーダル
 */
export function initVendorDetailModal(detailModal) {
    if (!detailModal) return;

    const detailTitle = document.getElementById('detail-modal-title');
    const detailName = document.getElementById('detail-vendor-name');
    const detailKana = document.getElementById('detail-vendor-kana');
    const detailMemberRoadside = document.getElementById('detail-member-roadside');
    const detailContactPerson = document.getElementById('detail-contact-person');
    const detailContact = document.getElementById('detail-contact');
    const detailEmail = document.getElementById('detail-email');
    const detailAddress = document.getElementById('detail-address');
    const detailNotes = document.getElementById('detail-notes');
    const detailEvaluationsList = document.getElementById('detail-evaluations-list');
    const detailRelationsList = document.getElementById('detail-relations-list');
    const evaluationForm = document.getElementById('form-vendor-evaluation');
    const relationForm = document.getElementById('form-vendor-relation');

    const csrfToken = detailModal.dataset.csrf || getCsrfToken();

    const createDeleteForm = (actionUrl, labelText) => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = actionUrl;

        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = csrfToken;

        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'DELETE';

        const delBtn = document.createElement('button');
        delBtn.type = 'submit';
        delBtn.className = 'px-2 py-0.5 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded text-[10px] font-bold cursor-pointer';
        delBtn.textContent = labelText;

        form.appendChild(tokenInput);
        form.appendChild(methodInput);
        form.appendChild(delBtn);

        return form;
    };

    document.querySelectorAll('.btn-view-vendor').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parseJsonDataset(btn, 'vendor', {}) || {};

            const name = payload.name || btn.dataset.vendorName || '';
            if (detailTitle) detailTitle.textContent = `出展・出店者詳細: ${name}`;
            if (detailName) detailName.textContent = name || '—';
            if (detailKana) detailKana.textContent = payload.name_kana || '';
            if (detailMemberRoadside) {
                const roadsideText = payload.is_roadside
                    ? ` ／ 沿道店舗${payload.roadside_landmark ? `（${payload.roadside_landmark}）` : ''}`
                    : '';
                detailMemberRoadside.textContent = `${payload.member_type_label || '一般'}${roadsideText}`;
            }
            if (detailContactPerson) detailContactPerson.textContent = payload.contact_person || '—';
            if (detailContact) {
                detailContact.textContent = `${payload.contact || '—'}（${payload.contact_method_label || 'メール可'}）`;
            }
            if (detailEmail) detailEmail.textContent = payload.email || '';
            if (detailAddress) detailAddress.textContent = payload.address || '—';
            if (detailNotes) detailNotes.textContent = payload.notes || '—';

            if (evaluationForm) {
                evaluationForm.action = payload.evaluation_store_url || '';
            }
            if (relationForm) {
                relationForm.action = payload.relation_store_url || '';
            }

            if (detailEvaluationsList) {
                detailEvaluationsList.replaceChildren();
                const evaluations = Array.isArray(payload.evaluations) ? payload.evaluations : [];
                if (evaluations.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'text-slate-400 text-[11px]';
                    empty.textContent = '開催回別の評価履歴はまだ登録されていません。';
                    detailEvaluationsList.appendChild(empty);
                } else {
                    evaluations.forEach((ev) => {
                        const row = document.createElement('div');
                        row.className = 'flex items-start justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg p-2';

                        const left = document.createElement('div');
                        left.className = 'space-y-0.5';
                        const head = document.createElement('div');
                        head.className = 'flex items-center space-x-1.5';
                        const badge = document.createElement('span');
                        badge.className = `px-1.5 py-0.5 rounded text-[10px] font-bold border ${ev.badge_classes || ''}`;
                        badge.textContent = ev.grade_label || ev.grade_symbol || '';
                        const ed = document.createElement('span');
                        ed.className = 'font-bold text-slate-800';
                        ed.textContent = ev.edition_name || '';
                        head.appendChild(badge);
                        head.appendChild(ed);
                        left.appendChild(head);

                        if (Array.isArray(ev.issue_tags) && ev.issue_tags.length > 0) {
                            const tags = document.createElement('div');
                            tags.className = 'text-[10px] text-red-700 font-bold';
                            tags.textContent = `タグ: ${ev.issue_tags.join(', ')}`;
                            left.appendChild(tags);
                        }
                        if (ev.notes) {
                            const note = document.createElement('div');
                            note.className = 'text-[11px] text-slate-600';
                            note.textContent = ev.notes;
                            left.appendChild(note);
                        }

                        row.appendChild(left);
                        if (ev.destroy_url) {
                            row.appendChild(createDeleteForm(ev.destroy_url, '削除'));
                        }
                        detailEvaluationsList.appendChild(row);
                    });
                }
            }

            if (detailRelationsList) {
                detailRelationsList.replaceChildren();
                const relations = Array.isArray(payload.relations) ? payload.relations : [];
                if (relations.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'text-slate-400 text-[11px]';
                    empty.textContent = '相性NG・隣接希望の登録はありません。';
                    detailRelationsList.appendChild(empty);
                } else {
                    relations.forEach((rel) => {
                        const row = document.createElement('div');
                        row.className = 'flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg p-2';

                        const left = document.createElement('div');
                        left.className = 'space-y-0.5';
                        const head = document.createElement('div');
                        head.className = 'flex items-center space-x-1.5';
                        const badge = document.createElement('span');
                        badge.className = `px-1.5 py-0.5 rounded text-[10px] font-bold border ${rel.badge_classes || ''}`;
                        badge.textContent = rel.relation_label || '';
                        const target = document.createElement('span');
                        target.className = 'font-bold text-slate-800';
                        target.textContent = rel.related_vendor_name || '';
                        head.appendChild(badge);
                        head.appendChild(target);
                        left.appendChild(head);

                        if (rel.reason) {
                            const reason = document.createElement('div');
                            reason.className = 'text-[11px] text-slate-600';
                            reason.textContent = rel.reason;
                            left.appendChild(reason);
                        }

                        row.appendChild(left);
                        if (rel.destroy_url) {
                            row.appendChild(createDeleteForm(rel.destroy_url, '解除'));
                        }
                        detailRelationsList.appendChild(row);
                    });
                }
            }

            openModal(detailModal);
        });
    });
}
