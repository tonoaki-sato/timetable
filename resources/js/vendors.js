import { confirmDialog } from './utils/ui.js';

/**
 * 出展・出店者マスター管理 JavaScript (CSP準拠・外部モジュール)
 */
document.addEventListener('DOMContentLoaded', () => {
    initVendorFilters();

    const detailModal = document.getElementById('modal-vendor-detail');
    const formModal = document.getElementById('modal-vendor-form');
    const formMutation = document.getElementById('form-vendor-mutation');
    const formMethod = document.getElementById('form-method');
    const formModalTitle = document.getElementById('form-modal-title');

    const inputName = document.getElementById('vendor_name');
    const inputNameKana = document.getElementById('vendor_name_kana');
    const inputMemberType = document.getElementById('vendor_member_type');
    const inputContactMethod = document.getElementById('vendor_contact_method');
    const inputContactPerson = document.getElementById('vendor_contact_person');
    const inputContact = document.getElementById('vendor_contact');
    const inputEmail = document.getElementById('vendor_email');
    const inputAddress = document.getElementById('vendor_address');
    const inputIsRoadside = document.getElementById('vendor_is_roadside');
    const inputRoadsideLandmark = document.getElementById('vendor_roadside_landmark');
    const inputIsWatchlisted = document.getElementById('vendor_is_watchlisted');
    const inputNotes = document.getElementById('vendor_notes');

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

    const csrfToken = detailModal?.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const openModal = (modal) => {
        if (modal) {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
    };

    const closeModal = (modal) => {
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    };

    document.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', () => {
            closeModal(detailModal);
            closeModal(formModal);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeModal(detailModal);
            closeModal(formModal);
        }
    });

    // 新規登録モーダル
    const btnCreate = document.getElementById('btn-open-create-vendor');
    if (btnCreate) {
        btnCreate.addEventListener('click', () => {
            if (!formMutation) return;
            formMutation.action = btnCreate.dataset.storeUrl || '';
            if (formMethod) formMethod.value = 'POST';
            if (formModalTitle) formModalTitle.textContent = '出展・出店者の新規登録';

            if (inputName) inputName.value = '';
            if (inputNameKana) inputNameKana.value = '';
            if (inputMemberType) inputMemberType.value = 'general';
            if (inputContactMethod) inputContactMethod.value = 'email';
            if (inputContactPerson) inputContactPerson.value = '';
            if (inputContact) inputContact.value = '';
            if (inputEmail) inputEmail.value = '';
            if (inputAddress) inputAddress.value = '';
            if (inputIsRoadside) inputIsRoadside.checked = false;
            if (inputRoadsideLandmark) inputRoadsideLandmark.value = '';
            if (inputIsWatchlisted) inputIsWatchlisted.checked = false;
            if (inputNotes) inputNotes.value = '';

            openModal(formModal);
            inputName?.focus();
        });
    }

    // 編集モーダル
    document.querySelectorAll('.btn-edit-vendor').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!formMutation) return;
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.vendor || '{}');
            } catch {
                payload = {};
            }

            formMutation.action = btn.dataset.updateUrl || payload.update_url || '';
            if (formMethod) formMethod.value = 'PUT';
            if (formModalTitle) formModalTitle.textContent = `出展・出店者の編集: ${payload.name || btn.dataset.name || ''}`;

            if (inputName) inputName.value = payload.name || btn.dataset.name || '';
            if (inputNameKana) inputNameKana.value = payload.name_kana || '';
            if (inputMemberType) inputMemberType.value = payload.member_type || 'general';
            if (inputContactMethod) inputContactMethod.value = payload.contact_method || 'email';
            if (inputContactPerson) inputContactPerson.value = payload.contact_person || btn.dataset.contactPerson || '';
            if (inputContact) inputContact.value = payload.contact || btn.dataset.contact || '';
            if (inputEmail) inputEmail.value = payload.email || '';
            if (inputAddress) inputAddress.value = payload.address || '';
            if (inputIsRoadside) inputIsRoadside.checked = Boolean(payload.is_roadside);
            if (inputRoadsideLandmark) inputRoadsideLandmark.value = payload.roadside_landmark || '';
            if (inputIsWatchlisted) inputIsWatchlisted.checked = Boolean(payload.is_watchlisted);
            if (inputNotes) inputNotes.value = payload.notes || btn.dataset.notes || '';

            openModal(formModal);
            inputName?.focus();
        });
    });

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

    // 閲覧・評価・相性詳細モーダル
    document.querySelectorAll('.btn-view-vendor').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.vendor || '{}');
            } catch {
                payload = {};
            }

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

    // 削除確認ダイアログ
    document.querySelectorAll('.btn-delete-vendor').forEach((btn) => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const vendorName = btn.dataset.vendorName || 'この出展者';
            const confirmed = await confirmDialog(
                `出展・出店者「${vendorName}」を削除してもよろしいですか？\n※ 割当済みのコマがある場合、割当が解除されます。`,
                { variant: 'danger', title: '削除の確認', confirmText: '削除する' }
            );
            if (confirmed) {
                btn.closest('form')?.submit();
            }
        });
    });
});

/**
 * 絞り込みトグル・即時フリーワード検索（デバウンス自動送信）
 */
function initVendorFilters() {
    const form = document.getElementById('vendor-filter-form');
    if (!form) {
        return;
    }

    const memberTypeInput = document.getElementById('vendor-filter-member-type');
    const searchInput = document.getElementById('vendor-filter-search');
    const memberTypeButtons = Array.from(document.querySelectorAll('.vendor-member-type-filter-btn'));

    memberTypeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextValue = btn.dataset.filterMemberType || '';
            if (memberTypeInput) {
                memberTypeInput.value = nextValue;
            }
            form.submit();
        });
    });

    if (searchInput) {
        let debounceTimer = null;
        let isComposing = false;
        let lastSubmittedValue = searchInput.value;

        const submitIfChanged = () => {
            if (searchInput.value === lastSubmittedValue) {
                return;
            }
            lastSubmittedValue = searchInput.value;
            form.submit();
        };

        searchInput.addEventListener('compositionstart', () => {
            isComposing = true;
        });

        searchInput.addEventListener('compositionend', () => {
            isComposing = false;
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(submitIfChanged, 350);
        });

        searchInput.addEventListener('input', () => {
            if (isComposing) {
                return;
            }
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(submitIfChanged, 350);
        });

        searchInput.addEventListener('search', () => {
            window.clearTimeout(debounceTimer);
            submitIfChanged();
        });
    }
}
