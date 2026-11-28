import { requestJson } from './utils/api.js';
import { showToast } from './utils/ui.js';
import { updateCheckinRow, updateKpiSummary } from './goza-checkin/renderer.js';

/**
 * 本陣受付・集金・支給・日別備品引渡返却 JavaScript (Strict CSP準拠・ノンリロードAJAX)
 */
document.addEventListener('DOMContentLoaded', () => {
    const rowList = document.getElementById('checkinRowList');
    if (!rowList) return;

    const searchInput = document.getElementById('checkinSearchInput');
    const clearBtn = document.getElementById('checkinClearFilterBtn');
    const visibleCountEl = document.getElementById('checkinVisibleCount');
    const emptyFilterEl = document.getElementById('checkinEmptyFiltered');
    const filterButtons = Array.from(document.querySelectorAll('[data-checkin-filter]'));

    let currentFilter = rowList.dataset.initialFilter || '';

    const applyFilters = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const rows = Array.from(rowList.querySelectorAll('[data-checkin-row]'));
        let visibleCount = 0;

        rows.forEach((row) => {
            const haystack = (row.dataset.search || '').toLowerCase();
            const att = row.dataset.attendance || 'expected';
            const unpaid = row.dataset.unpaid === '1';
            const unreturned = row.dataset.unreturned === '1';
            const isAbsent = att === 'cancelled' || att === 'no_show';

            let matchesFilter = true;
            if (currentFilter === 'expected') matchesFilter = att === 'expected';
            else if (currentFilter === 'checked_in') matchesFilter = att === 'checked_in';
            else if (currentFilter === 'absent') matchesFilter = isAbsent;
            else if (currentFilter === 'unpaid') matchesFilter = unpaid;
            else if (currentFilter === 'unreturned') matchesFilter = unreturned;

            const matchesKeyword = keyword === '' || haystack.includes(keyword);
            const show = matchesFilter && matchesKeyword;
            row.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        if (visibleCountEl) {
            visibleCountEl.textContent = String(visibleCount);
        }
        if (emptyFilterEl) {
            emptyFilterEl.classList.toggle('hidden', rows.length === 0 || visibleCount > 0);
        }

        filterButtons.forEach((btn) => {
            const val = btn.dataset.checkinFilter || '';
            const active = val === currentFilter;
            btn.className = active
                ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-600 text-white border border-indigo-600 shadow-2xs transition cursor-pointer'
                : 'px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition cursor-pointer';
        });

        if (clearBtn) {
            clearBtn.classList.toggle('hidden', keyword === '' && currentFilter === '');
        }

        // URL クエリをリロードなしで同期
        const url = new URL(window.location.href);
        if (keyword !== '') url.searchParams.set('search', searchInput.value.trim());
        else url.searchParams.delete('search');
        if (currentFilter !== '') url.searchParams.set('filter', currentFilter);
        else url.searchParams.delete('filter');
        window.history.replaceState({}, '', url.toString());
    };

    searchInput?.addEventListener('input', applyFilters);
    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentFilter = btn.dataset.checkinFilter || '';
            applyFilters();
        });
    });
    clearBtn?.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        currentFilter = '';
        applyFilters();
    });

    const handleRowActionResult = (data) => {
        if (data.row?.application_id) {
            const rowEl = rowList.querySelector(`[data-checkin-row][data-application-id="${data.row.application_id}"]`);
            if (rowEl) {
                updateCheckinRow(rowEl, data.row);
            }
        }
        if (data.summary) {
            updateKpiSummary(data.summary);
        }
        applyFilters();
        if (data.message) {
            showToast(String(data.message), 'success');
        }
    };

    // イベント委譲: 1タップ受付・全数引渡・全数返却・モーダル起動
    const checkinModalCtl = initCheckinModal(handleRowActionResult);
    const handoverModalCtl = initHandoverModal(handleRowActionResult);

    rowList.addEventListener('click', async (e) => {
        const quickCheckinBtn = e.target.closest('[data-action="quick-checkin"]');
        if (quickCheckinBtn) {
            const rowEl = quickCheckinBtn.closest('[data-checkin-row]');
            const modalBtn = rowEl?.querySelector('[data-action="open-checkin-modal"]');
            const url = modalBtn?.dataset.updateUrl;
            if (!url) return;

            const d = modalBtn.dataset;
            quickCheckinBtn.disabled = true;
            try {
                const payload = {
                    attendance_status: 'checked_in',
                    payment_completed: d.paidOtherDay === '1' ? false : true,
                    collected_amount: d.paidOtherDay === '1' ? 0 : Number(d.collectedAmount || d.totalFee || 0),
                    permit_issued: d.permitOtherDay === '1' ? false : true,
                    base_garbage_bags_issued: d.bagsOtherDay === '1' ? false : true,
                    extra_bag_45l_qty: Number(d.bag45Qty || 0),
                    extra_bag_70l_qty: Number(d.bag70Qty || 0),
                    notes: d.notes || '',
                };
                const res = await requestJson(url, { method: 'POST', body: payload });
                handleRowActionResult(res);
            } catch (err) {
                showToast(err.message || '受付更新に失敗しました。', 'error');
            } finally {
                quickCheckinBtn.disabled = false;
            }
            return;
        }

        const quickDeliverBtn = e.target.closest('[data-action="quick-deliver-all"]');
        const quickReturnBtn = e.target.closest('[data-action="quick-return-all"]');
        if (quickDeliverBtn || quickReturnBtn) {
            const btn = quickDeliverBtn || quickReturnBtn;
            const rowEl = btn.closest('[data-checkin-row]');
            const handoverBtn = rowEl?.querySelector('[data-action="open-handover-modal"]');
            const url = handoverBtn?.dataset.handoverUrl;
            if (!url) return;

            let items = [];
            try {
                items = JSON.parse(handoverBtn.dataset.handovers || '[]');
            } catch {
                items = [];
            }

            const mappedItems = items.map((item) => {
                const req = Number(item.requested_qty || 0);
                const deliv = quickDeliverBtn ? req : Number(item.delivered_qty || 0);
                const ret = quickReturnBtn ? deliv : Number(item.returned_qty || 0);
                return {
                    goza_application_equipment_id: item.application_equipment_id,
                    delivered_qty: deliv,
                    returned_qty: ret,
                    condition_notes: item.condition_notes || '',
                };
            });

            btn.disabled = true;
            try {
                const res = await requestJson(url, { method: 'POST', body: { items: mappedItems } });
                handleRowActionResult(res);
            } catch (err) {
                showToast(err.message || '備品引渡・返却の更新に失敗しました。', 'error');
            } finally {
                btn.disabled = false;
            }
            return;
        }

        const openCheckinBtn = e.target.closest('[data-action="open-checkin-modal"]');
        if (openCheckinBtn) {
            checkinModalCtl?.open(openCheckinBtn);
            return;
        }

        const openHandoverBtn = e.target.closest('[data-action="open-handover-modal"]');
        if (openHandoverBtn) {
            handoverModalCtl?.open(openHandoverBtn);
        }
    });

    applyFilters();
});

function initCheckinModal(onSaved) {
    const modal = document.getElementById('gozaCheckinModal');
    const form = document.getElementById('gozaCheckinForm');
    if (!modal || !form) return null;

    const vendorEl = document.getElementById('checkinModalVendor');
    const codeEl = document.getElementById('checkinModalAppCode');
    const attendanceSelect = document.getElementById('checkinAttendanceSelect');
    const paidNotice = document.getElementById('checkinPaidElsewhereNotice');
    const paymentInputs = document.getElementById('checkinPaymentInputs');
    const paymentCheckbox = document.getElementById('checkinPaymentCompleted');
    const collectedInput = document.getElementById('checkinCollectedAmount');
    const permitNotice = document.getElementById('checkinPermitElsewhereNotice');
    const permitLabel = document.getElementById('checkinPermitLabel');
    const permitCheckbox = document.getElementById('checkinPermitIssued');
    const bagsNotice = document.getElementById('checkinBagsElsewhereNotice');
    const bagsLabel = document.getElementById('checkinBagsLabel');
    const bagsCheckbox = document.getElementById('checkinBagsIssued');
    const bag45Input = document.getElementById('checkinBag45Qty');
    const bag70Input = document.getElementById('checkinBag70Qty');
    const bagSalesPreview = document.getElementById('checkinBagSalesPreview');
    const notesInput = document.getElementById('checkinNotesInput');
    const submitBtn = document.getElementById('checkinModalSubmitBtn');

    let bag45Price = 100;
    let bag70Price = 150;

    const updateBagPreview = () => {
        if (!bagSalesPreview) return;
        const q45 = Math.max(0, parseInt(bag45Input?.value || '0', 10) || 0);
        const q70 = Math.max(0, parseInt(bag70Input?.value || '0', 10) || 0);
        const total = q45 * bag45Price + q70 * bag70Price;
        bagSalesPreview.textContent = `¥${total.toLocaleString('ja-JP')}`;
    };

    bag45Input?.addEventListener('input', updateBagPreview);
    bag70Input?.addEventListener('input', updateBagPreview);

    const closeModal = () => modal.classList.add('hidden');
    modal.querySelectorAll('.btn-close-checkin-modal').forEach((b) => b.addEventListener('click', closeModal));
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!form.action) return;

        if (submitBtn) submitBtn.disabled = true;
        try {
            const body = {
                attendance_status: attendanceSelect?.value || 'expected',
                payment_completed: Boolean(paymentCheckbox?.checked),
                collected_amount: Number(collectedInput?.value || 0),
                permit_issued: Boolean(permitCheckbox?.checked),
                base_garbage_bags_issued: Boolean(bagsCheckbox?.checked),
                extra_bag_45l_qty: Number(bag45Input?.value || 0),
                extra_bag_70l_qty: Number(bag70Input?.value || 0),
                notes: notesInput?.value || '',
            };
            const data = await requestJson(form.action, { method: 'POST', body });
            closeModal();
            onSaved(data);
        } catch (err) {
            showToast(err.message || '受付情報の保存に失敗しました。', 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });

    return {
        open(btn) {
            const d = btn.dataset;
            form.action = d.updateUrl || '';
            if (vendorEl) vendorEl.textContent = `${d.vendorName || ''} 当日受付・集金`;
            if (codeEl) codeEl.textContent = `申込番号: ${d.appCode || ''} / 契約合計: ¥${Number(d.totalFee || 0).toLocaleString('ja-JP')}`;
            if (attendanceSelect) attendanceSelect.value = d.attendanceStatus || 'expected';

            if (d.paidOtherDay === '1') {
                paidNotice?.classList.remove('hidden');
                if (paidNotice) paidNotice.textContent = `✓ ${d.paidOtherLabel || '他日程'} で既に集金済みのため、本日は集金不要です。`;
                paymentInputs?.classList.add('hidden');
                if (paymentCheckbox) paymentCheckbox.checked = false;
                if (collectedInput) collectedInput.value = '0';
            } else {
                paidNotice?.classList.add('hidden');
                paymentInputs?.classList.remove('hidden');
                if (paymentCheckbox) paymentCheckbox.checked = d.paidToday === '1';
                if (collectedInput) collectedInput.value = d.collectedAmount || d.totalFee || '0';
            }

            if (d.permitOtherDay === '1') {
                permitNotice?.classList.remove('hidden');
                if (permitNotice) permitNotice.textContent = `✓ 許可証: ${d.permitOtherLabel || '他日程'} で交付済`;
                permitLabel?.classList.add('hidden');
                if (permitCheckbox) permitCheckbox.checked = false;
            } else {
                permitNotice?.classList.add('hidden');
                permitLabel?.classList.remove('hidden');
                if (permitCheckbox) permitCheckbox.checked = d.permitToday === '1';
            }

            if (d.bagsOtherDay === '1') {
                bagsNotice?.classList.remove('hidden');
                if (bagsNotice) bagsNotice.textContent = `✓ 基本ゴミ袋: ${d.bagsOtherLabel || '他日程'} で交付済`;
                bagsLabel?.classList.add('hidden');
                if (bagsCheckbox) bagsCheckbox.checked = false;
            } else {
                bagsNotice?.classList.add('hidden');
                bagsLabel?.classList.remove('hidden');
                if (bagsCheckbox) bagsCheckbox.checked = d.bagsToday === '1';
            }

            bag45Price = parseInt(d.bag45Price || '100', 10) || 100;
            bag70Price = parseInt(d.bag70Price || '150', 10) || 150;
            if (bag45Input) bag45Input.value = d.bag45Qty || '0';
            if (bag70Input) bag70Input.value = d.bag70Qty || '0';
            updateBagPreview();

            if (notesInput) notesInput.value = d.notes || '';
            modal.classList.remove('hidden');
        },
    };
}

function initHandoverModal(onSaved) {
    const modal = document.getElementById('gozaHandoverModal');
    const form = document.getElementById('gozaHandoverForm');
    const list = document.getElementById('handoverModalList');
    const titleEl = document.getElementById('handoverModalTitle');
    const submitBtn = document.getElementById('handoverModalSubmitBtn');
    if (!modal || !form || !list) return null;

    const closeModal = () => modal.classList.add('hidden');
    modal.querySelectorAll('.btn-close-handover-modal').forEach((b) => b.addEventListener('click', closeModal));
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    document.getElementById('btnDeliverAllHandover')?.addEventListener('click', () => {
        list.querySelectorAll('input[data-field="delivered"]').forEach((input) => {
            input.value = input.dataset.requested || '0';
        });
    });

    document.getElementById('btnReturnAllHandover')?.addEventListener('click', () => {
        list.querySelectorAll('.handover-item-card').forEach((card) => {
            const deliv = card.querySelector('input[data-field="delivered"]');
            const ret = card.querySelector('input[data-field="returned"]');
            if (deliv && ret) ret.value = deliv.value;
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!form.action) return;

        const items = Array.from(list.querySelectorAll('.handover-item-card')).map((card) => ({
            goza_application_equipment_id: Number(card.dataset.equipId || 0),
            delivered_qty: Number(card.querySelector('input[data-field="delivered"]')?.value || 0),
            returned_qty: Number(card.querySelector('input[data-field="returned"]')?.value || 0),
            condition_notes: card.querySelector('input[data-field="notes"]')?.value || '',
        }));

        if (submitBtn) submitBtn.disabled = true;
        try {
            const data = await requestJson(form.action, { method: 'POST', body: { items } });
            closeModal();
            onSaved(data);
        } catch (err) {
            showToast(err.message || '貸出備品の保存に失敗しました。', 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });

    return {
        open(btn) {
            const d = btn.dataset;
            form.action = d.handoverUrl || '';
            if (titleEl) titleEl.textContent = `${d.vendorName || ''} (${d.appCode || ''}) 貸出備品 引渡・返却`;

            let items = [];
            try {
                items = JSON.parse(d.handovers || '[]');
            } catch {
                items = [];
            }

            list.replaceChildren();
            items.forEach((item) => {
                const card = document.createElement('div');
                card.className = 'handover-item-card p-3 rounded-xl border border-slate-200 bg-slate-50 space-y-2';
                card.dataset.equipId = String(item.application_equipment_id);

                const header = document.createElement('div');
                header.className = 'flex items-center justify-between';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'font-bold text-slate-900';
                nameSpan.textContent = item.name || '備品';
                const reqSpan = document.createElement('span');
                reqSpan.className = 'font-mono text-[11px] font-bold text-indigo-700';
                reqSpan.textContent = `契約数: ${item.requested_qty}${item.unit_label || '個'}`;
                header.append(nameSpan, reqSpan);

                const grid = document.createElement('div');
                grid.className = 'grid grid-cols-1 sm:grid-cols-3 gap-2';

                const delivWrap = document.createElement('div');
                const delivLabel = document.createElement('label');
                delivLabel.className = 'block text-[10px] font-bold text-slate-600 mb-0.5';
                delivLabel.textContent = '本日 引渡済数';
                const delivInput = document.createElement('input');
                delivInput.type = 'number';
                delivInput.min = '0';
                delivInput.max = '500';
                delivInput.value = String(item.delivered_qty ?? 0);
                delivInput.dataset.field = 'delivered';
                delivInput.dataset.requested = String(item.requested_qty ?? 0);
                delivInput.className = 'w-full bg-white border border-slate-300 rounded-lg py-1 px-2 font-mono';
                delivWrap.append(delivLabel, delivInput);

                const retWrap = document.createElement('div');
                const retLabel = document.createElement('label');
                retLabel.className = 'block text-[10px] font-bold text-slate-600 mb-0.5';
                retLabel.textContent = '本日 返却済数';
                const retInput = document.createElement('input');
                retInput.type = 'number';
                retInput.min = '0';
                retInput.max = '500';
                retInput.value = String(item.returned_qty ?? 0);
                retInput.dataset.field = 'returned';
                retInput.className = 'w-full bg-white border border-slate-300 rounded-lg py-1 px-2 font-mono';
                retWrap.append(retLabel, retInput);

                const noteWrap = document.createElement('div');
                const noteLabel = document.createElement('label');
                noteLabel.className = 'block text-[10px] font-bold text-slate-600 mb-0.5';
                noteLabel.textContent = '破損・特記事項メモ';
                const noteInput = document.createElement('input');
                noteInput.type = 'text';
                noteInput.maxLength = 500;
                noteInput.value = item.condition_notes || '';
                noteInput.dataset.field = 'notes';
                noteInput.placeholder = '汚損・欠品等あれば入力';
                noteInput.className = 'w-full bg-white border border-slate-300 rounded-lg py-1 px-2';
                noteWrap.append(noteLabel, noteInput);

                grid.append(delivWrap, retWrap, noteWrap);
                card.append(header, grid);
                list.appendChild(card);
            });

            modal.classList.remove('hidden');
        },
    };
}
