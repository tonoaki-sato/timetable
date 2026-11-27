/**
 * 開催回次管理スクリプト (CSP準拠・外部ESモジュール)
 */
document.addEventListener('DOMContentLoaded', () => {
    const detailModal = document.getElementById('modal-edition-detail');
    const formModal = document.getElementById('modal-edition-form');
    const form = document.getElementById('form-edition-mutation');

    const closeAllModals = () => {
        detailModal?.classList.add('hidden');
        formModal?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const openModal = (modal) => {
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    document.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', closeAllModals);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });

    // 詳細モーダル
    const detailName = document.getElementById('detail-edition-name');
    const detailYear = document.getElementById('detail-edition-year');
    const detailStatus = document.getElementById('detail-edition-status');
    const detailTimetables = document.getElementById('detail-edition-timetables');
    const detailNotes = document.getElementById('detail-edition-notes');

    document.querySelectorAll('.btn-view-edition').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.edition || '{}');
            } catch {
                return;
            }

            if (detailName) detailName.textContent = payload.name || '—';
            if (detailYear) {
                detailYear.textContent = payload.edition_number
                    ? `${payload.year}年（第${payload.edition_number}回）`
                    : `${payload.year || '—'}年`;
            }
            if (detailStatus) {
                detailStatus.textContent = payload.status_label || '—';
                detailStatus.className = `inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border mt-0.5 ${payload.status_badge_classes || 'bg-slate-100 text-slate-700 border-slate-200'}`;
            }
            if (detailTimetables) {
                detailTimetables.replaceChildren();
                const items = Array.isArray(payload.timetables) ? payload.timetables : [];
                if (items.length === 0) {
                    const li = document.createElement('li');
                    li.className = 'text-slate-400';
                    li.textContent = '紐づく運行日程はまだありません。';
                    detailTimetables.appendChild(li);
                } else {
                    items.forEach((tt) => {
                        const li = document.createElement('li');
                        li.className = 'flex items-center justify-between';
                        const left = document.createElement('span');
                        left.className = 'font-bold text-slate-800';
                        left.textContent = `${tt.target_date || ''} ${tt.name || ''}`;
                        const right = document.createElement('span');
                        right.className = 'text-[11px] font-mono text-slate-500';
                        right.textContent = `ござ市受付 ${tt.reception_start_time || '09:00'}〜`;
                        li.appendChild(left);
                        li.appendChild(right);
                        detailTimetables.appendChild(li);
                    });
                }
            }
            if (detailNotes) detailNotes.textContent = payload.notes || 'メモは登録されていません。';

            openModal(detailModal);
        });
    });

    if (!form || !formModal) return;

    const modalTitleEl = document.getElementById('edition-form-modal-title');
    const methodInput = document.getElementById('edition-form-method');
    const actionMirrorInput = document.getElementById('edition-form-action-mirror');
    const methodMirrorInput = document.getElementById('edition-form-method-mirror');
    const submitBtn = document.getElementById('edition-form-submit-btn');

    const inputYear = document.getElementById('edition_year');
    const inputNumber = document.getElementById('edition_number');
    const inputName = document.getElementById('edition_name');
    const inputStatus = document.getElementById('edition_status');
    const inputNotes = document.getElementById('edition_notes');

    const setTitleText = (text) => {
        if (!modalTitleEl) return;
        const spans = modalTitleEl.querySelectorAll('span');
        if (spans.length >= 2) {
            spans[1].textContent = text;
        } else {
            modalTitleEl.textContent = text;
        }
    };

    const btnCreate = document.getElementById('btn-open-create-edition');
    if (btnCreate) {
        btnCreate.addEventListener('click', () => {
            const storeUrl = btnCreate.dataset.storeUrl || form.action;
            form.action = storeUrl;
            if (methodInput) methodInput.value = 'POST';
            if (actionMirrorInput) actionMirrorInput.value = storeUrl;
            if (methodMirrorInput) methodMirrorInput.value = 'POST';

            setTitleText('新規開催回の登録');
            if (submitBtn) submitBtn.textContent = '開催回次を登録する';

            if (inputNumber) inputNumber.value = '';
            if (inputName) inputName.value = '';
            if (inputStatus) inputStatus.value = 'planning';
            if (inputNotes) inputNotes.value = '';

            openModal(formModal);
            inputName?.focus();
        });
    }

    document.querySelectorAll('.btn-edit-edition').forEach((btn) => {
        btn.addEventListener('click', () => {
            let payload = {};
            try {
                payload = JSON.parse(btn.dataset.edition || '{}');
            } catch {
                return;
            }

            const updateUrl = payload.update_url || '';
            form.action = updateUrl;
            if (methodInput) methodInput.value = 'PUT';
            if (actionMirrorInput) actionMirrorInput.value = updateUrl;
            if (methodMirrorInput) methodMirrorInput.value = 'PUT';

            setTitleText('開催回次の編集');
            if (submitBtn) submitBtn.textContent = '変更内容を保存する';

            if (inputYear) inputYear.value = String(payload.year || '');
            if (inputNumber) inputNumber.value = payload.edition_number ? String(payload.edition_number) : '';
            if (inputName) inputName.value = payload.name || '';
            if (inputStatus) inputStatus.value = payload.status || 'planning';
            if (inputNotes) inputNotes.value = payload.notes || '';

            openModal(formModal);
            inputName?.focus();
        });
    });

    if (formModal.dataset.reopenOnError === '1') {
        const oldMethod = (formModal.dataset.oldMethod || 'POST').toUpperCase();
        const oldAction = formModal.dataset.oldAction || form.action;
        form.action = oldAction;
        if (methodInput) methodInput.value = oldMethod;
        if (actionMirrorInput) actionMirrorInput.value = oldAction;
        if (methodMirrorInput) methodMirrorInput.value = oldMethod;

        setTitleText(oldMethod === 'PUT' ? '開催回次の編集' : '新規開催回の登録');
        if (submitBtn) submitBtn.textContent = oldMethod === 'PUT' ? '変更内容を保存する' : '開催回次を登録する';
        openModal(formModal);
    }
});
