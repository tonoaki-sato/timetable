/**
 * 年次 資機材必要数・在庫管理スクリプト (CSP準拠・外部JavaScriptモジュール)
 */
document.addEventListener('DOMContentLoaded', () => {
    initEditionSwitcher();
    initLiveBalanceCalculation();
    initCloneEditionModal();
});

function initEditionSwitcher() {
    const switcher = document.getElementById('edition-select-switcher');
    if (switcher && switcher.form) {
        switcher.addEventListener('change', () => {
            switcher.form.submit();
        });
    }
}

function initLiveBalanceCalculation() {
    const rows = Array.from(document.querySelectorAll('.edition-equip-row'));
    if (!rows.length) return;

    const updateRowBalance = (row) => {
        const reqInput = row.querySelector('.input-required-qty');
        const supplyInput = row.querySelector('.input-supply-qty');
        const badge = row.querySelector('.badge-balance');
        if (!badge || !supplyInput) return;

        const supplyRaw = supplyInput.value.trim();
        if (supplyRaw === '') {
            badge.textContent = '—';
            badge.className = 'badge-balance inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border bg-slate-50 text-slate-400 border-slate-200';
            return;
        }

        const autoQty = parseInt(row.dataset.autoQty || '0', 10) || 0;
        const reqRaw = reqInput ? reqInput.value.trim() : '';
        const requiredQty = reqRaw !== '' ? (parseInt(reqRaw, 10) || 0) : autoQty;
        const supplyQty = parseInt(supplyRaw, 10) || 0;
        const diff = supplyQty - requiredQty;

        if (diff > 0) {
            badge.textContent = `+${diff}`;
            badge.className = 'badge-balance inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border bg-emerald-50 text-emerald-700 border-emerald-200';
        } else if (diff < 0) {
            badge.textContent = String(diff);
            badge.className = 'badge-balance inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border bg-rose-50 text-rose-700 border-rose-200';
        } else {
            badge.textContent = '0';
            badge.className = 'badge-balance inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-mono font-bold border bg-emerald-50 text-emerald-700 border-emerald-200';
        }
    };

    rows.forEach((row) => {
        const reqInput = row.querySelector('.input-required-qty');
        const supplyInput = row.querySelector('.input-supply-qty');
        reqInput?.addEventListener('input', () => updateRowBalance(row));
        supplyInput?.addEventListener('input', () => updateRowBalance(row));
    });
}

function initCloneEditionModal() {
    const modal = document.getElementById('modal-edition-equipments-clone');
    const openBtn = document.getElementById('btn-open-edition-equipment-clone');
    if (!modal || !openBtn) return;

    const openModal = () => {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    const closeModal = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    openBtn.addEventListener('click', openModal);
    modal.querySelectorAll('.btn-close-modal, .modal-backdrop').forEach((el) => {
        el.addEventListener('click', closeModal);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });
}
