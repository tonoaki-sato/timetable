import { requestJson } from './utils/api.js';
import { confirmDialog, showToast } from './utils/ui.js';

/**
 * ござ市 現場インシデント記録 JavaScript (Strict CSP準拠・ノンリロードAJAX・開催回次統合)
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('gozaIncidentForm');
    const editionIdInput = document.getElementById('incEditionId');
    const daySelect = document.getElementById('incDaySelect');
    const appSelect = document.getElementById('incAppSelect');
    const categorySelect = document.getElementById('incCategorySelect');
    const severitySelect = document.getElementById('incSeveritySelect');
    const occurredAtInput = document.getElementById('incOccurredAt');
    const descInput = document.getElementById('incDescription');
    const submitBtn = document.getElementById('incSubmitBtn');
    const listBody = document.getElementById('incidentListBody');
    const emptyRow = document.getElementById('incidentEmptyRow');
    const totalCountEl = document.getElementById('incidentTotalCount');
    const dayFilterButtons = Array.from(document.querySelectorAll('[data-incident-day-filter]'));

    let currentDayFilter = '';

    const applyDayFilter = () => {
        if (!listBody) return;
        const rows = Array.from(listBody.querySelectorAll('[data-incident-row]'));
        let visible = 0;
        rows.forEach((row) => {
            const matches = currentDayFilter === '' || row.dataset.incidentDay === currentDayFilter;
            row.classList.toggle('hidden', !matches);
            if (matches) visible++;
        });
        emptyRow?.classList.toggle('hidden', visible > 0);
    };

    dayFilterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentDayFilter = btn.dataset.incidentDayFilter || '';
            dayFilterButtons.forEach((b) => {
                const active = (b.dataset.incidentDayFilter || '') === currentDayFilter;
                b.className = active
                    ? 'px-2 py-0.5 rounded-md border text-[11px] font-bold bg-indigo-600 text-white border-indigo-600 cursor-pointer'
                    : 'px-2 py-0.5 rounded-md border text-[11px] font-bold bg-white text-slate-700 border-slate-300 hover:bg-slate-100 cursor-pointer';
            });
            applyDayFilter();
        });
    });

    // 定型文クイック入力チップ
    document.querySelectorAll('[data-incident-preset]').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (categorySelect && chip.dataset.presetCategory) {
                categorySelect.value = chip.dataset.presetCategory;
            }
            if (severitySelect && chip.dataset.presetSeverity) {
                severitySelect.value = chip.dataset.presetSeverity;
            }
            if (descInput && chip.dataset.presetText) {
                descInput.value = chip.dataset.presetText;
                descInput.focus();
            }
        });
    });

    const buildIncidentRow = (inc) => {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-slate-50/60 transition';
        tr.dataset.incidentRow = '1';
        tr.dataset.incidentId = String(inc.id);
        tr.dataset.incidentDay = inc.incident_day !== null && inc.incident_day !== undefined ? String(inc.incident_day) : '';

        const tdDay = document.createElement('td');
        tdDay.className = 'py-2.5 px-3 whitespace-nowrap';
        const dayBadge = document.createElement('span');
        dayBadge.className = 'px-1.5 py-0.5 rounded text-[10px] font-bold border border-slate-200 bg-slate-50 text-slate-700';
        dayBadge.textContent = inc.incident_day_label || 'その他';
        tdDay.appendChild(dayBadge);

        const tdTime = document.createElement('td');
        tdTime.className = 'py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap';
        tdTime.textContent = inc.occurred_at_label || '—';

        const tdSev = document.createElement('td');
        tdSev.className = 'py-2.5 px-3 whitespace-nowrap';
        const sevSpan = document.createElement('span');
        sevSpan.className = `px-2 py-0.5 rounded text-[11px] font-bold border ${inc.severity_badge_classes || ''}`;
        sevSpan.textContent = inc.severity_label || '';
        tdSev.appendChild(sevSpan);

        const tdCat = document.createElement('td');
        tdCat.className = 'py-2.5 px-3 font-bold text-slate-700 whitespace-nowrap';
        tdCat.textContent = inc.category_label || '';

        const tdVendor = document.createElement('td');
        tdVendor.className = 'py-2.5 px-3 whitespace-nowrap';
        if (inc.vendor_name || inc.application_code) {
            const vName = document.createElement('span');
            vName.className = 'font-bold text-slate-900';
            vName.textContent = inc.vendor_name || '(名称未設定)';
            const vCode = document.createElement('span');
            vCode.className = 'text-[10px] font-mono text-slate-500 ml-1';
            vCode.textContent = inc.application_code || '';
            tdVendor.append(vName, vCode);
        } else {
            const globalSpan = document.createElement('span');
            globalSpan.className = 'text-slate-400';
            globalSpan.textContent = '全体事象';
            tdVendor.appendChild(globalSpan);
        }

        const tdDesc = document.createElement('td');
        tdDesc.className = 'py-2.5 px-3 text-slate-800 max-w-md';
        tdDesc.textContent = inc.description || '';

        const tdReporter = document.createElement('td');
        tdReporter.className = 'py-2.5 px-3 text-[11px] text-slate-500 whitespace-nowrap';
        tdReporter.textContent = inc.reporter_name || '—';

        const tdAction = document.createElement('td');
        tdAction.className = 'py-2.5 px-3 text-right whitespace-nowrap';
        if (inc.can_delete && inc.delete_url) {
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.dataset.action = 'delete-incident';
            delBtn.dataset.deleteUrl = inc.delete_url;
            delBtn.className = 'inline-flex items-center space-x-1 px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition cursor-pointer';
            delBtn.textContent = '🗑️ 削除';
            tdAction.appendChild(delBtn);
        }

        tr.append(tdDay, tdTime, tdSev, tdCat, tdVendor, tdDesc, tdReporter, tdAction);
        return tr;
    };

    // 新規登録（AJAX）
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!form.action) return;

        if (submitBtn) submitBtn.disabled = true;
        try {
            const body = {
                festival_edition_id: editionIdInput?.value || '',
                incident_day: daySelect?.value || '',
                goza_application_id: appSelect?.value || '',
                category: categorySelect?.value || '',
                severity: severitySelect?.value || '',
                occurred_at: occurredAtInput?.value || '',
                description: descInput?.value || '',
            };
            const data = await requestJson(form.action, { method: 'POST', body });
            if (data.incident && listBody) {
                listBody.prepend(buildIncidentRow(data.incident));
                applyDayFilter();
            }
            if (totalCountEl && typeof data.total_count === 'number') {
                totalCountEl.textContent = String(data.total_count);
            }
            if (descInput) descInput.value = '';
            if (occurredAtInput) occurredAtInput.value = '';
            if (data.message) showToast(String(data.message), 'success');
        } catch (err) {
            showToast(err.message || 'インシデントの登録に失敗しました。', 'error');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });

    // 削除（確認モーダル + AJAX）
    listBody?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-action="delete-incident"]');
        if (!btn) return;
        const url = btn.dataset.deleteUrl;
        const row = btn.closest('[data-incident-row]');
        if (!url || !row) return;

        const ok = await confirmDialog('このインシデント記録を削除しますか？', { variant: 'danger' });
        if (!ok) return;

        btn.disabled = true;
        try {
            const data = await requestJson(url, { method: 'DELETE' });
            row.remove();
            if (totalCountEl && typeof data.total_count === 'number') {
                totalCountEl.textContent = String(data.total_count);
            }
            applyDayFilter();
            if (data.message) showToast(String(data.message), 'success');
        } catch (err) {
            btn.disabled = false;
            showToast(err.message || 'インシデントの削除に失敗しました。', 'error');
        }
    });
});
