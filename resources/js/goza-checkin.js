/**
 * 本陣受付・集金・支給・日別備品引渡返却 JavaScript (CSP完全準拠)
 */
document.addEventListener('DOMContentLoaded', () => {
    const statusFilter = document.getElementById('checkinStatusFilter');
    const filterForm = document.getElementById('checkinFilterForm');
    statusFilter?.addEventListener('change', () => filterForm?.submit());

    initCheckinModal();
    initHandoverModal();
});

function initCheckinModal() {
    const modal = document.getElementById('gozaCheckinModal');
    const form = document.getElementById('gozaCheckinForm');
    if (!modal || !form) return;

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

    document.querySelectorAll('[data-action="open-checkin-modal"]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const d = btn.dataset;
            form.action = d.updateUrl || '';
            if (vendorEl) vendorEl.textContent = `${d.vendorName || ''} 当日受付・集金`;
            if (codeEl) codeEl.textContent = `申込番号: ${d.appCode || ''} / 契約合計: ¥${Number(d.totalFee || 0).toLocaleString('ja-JP')}`;
            if (attendanceSelect) attendanceSelect.value = d.attendanceStatus || 'expected';

            const paidElsewhere = d.paidOtherDay === '1';
            if (paidElsewhere) {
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
        });
    });
}

function initHandoverModal() {
    const modal = document.getElementById('gozaHandoverModal');
    const form = document.getElementById('gozaHandoverForm');
    const list = document.getElementById('handoverModalList');
    const titleEl = document.getElementById('handoverModalTitle');
    if (!modal || !form || !list) return;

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
            if (deliv && ret) {
                ret.value = deliv.value;
            }
        });
    });

    document.querySelectorAll('[data-action="open-handover-modal"]').forEach((btn) => {
        btn.addEventListener('click', () => {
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
            items.forEach((item, index) => {
                const card = document.createElement('div');
                card.className = 'handover-item-card p-3 rounded-xl border border-slate-200 bg-slate-50 space-y-2';

                const header = document.createElement('div');
                header.className = 'flex items-center justify-between';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'font-bold text-slate-900';
                nameSpan.textContent = item.name || '備品';
                const reqSpan = document.createElement('span');
                reqSpan.className = 'font-mono text-[11px] font-bold text-indigo-700';
                reqSpan.textContent = `契約数: ${item.requested_qty}${item.unit_label || '個'}`;
                header.append(nameSpan, reqSpan);

                const hiddenId = document.createElement('input');
                hiddenId.type = 'hidden';
                hiddenId.name = `items[${index}][goza_application_equipment_id]`;
                hiddenId.value = String(item.application_equipment_id);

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
                delivInput.name = `items[${index}][delivered_qty]`;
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
                retInput.name = `items[${index}][returned_qty]`;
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
                noteInput.name = `items[${index}][condition_notes]`;
                noteInput.value = item.condition_notes || '';
                noteInput.placeholder = '汚損・欠品等あれば入力';
                noteInput.className = 'w-full bg-white border border-slate-300 rounded-lg py-1 px-2';
                noteWrap.append(noteLabel, noteInput);

                grid.append(delivWrap, retWrap, noteWrap);
                card.append(header, hiddenId, grid);
                list.appendChild(card);
            });

            modal.classList.remove('hidden');
        });
    });
}
