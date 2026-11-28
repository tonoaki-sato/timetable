import { requestJson } from './utils/api.js';
import { confirmDialog, showToast } from './utils/ui.js';

/**
 * ござ市 現場インシデント記録 JavaScript (Strict CSP準拠・ノンリロードAJAX)
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('gozaIncidentForm');
    const appSelect = document.getElementById('incAppSelect');
    const categorySelect = document.getElementById('incCategorySelect');
    const severitySelect = document.getElementById('incSeveritySelect');
    const occurredAtInput = document.getElementById('incOccurredAt');
    const descInput = document.getElementById('incDescription');
    const submitBtn = document.getElementById('incSubmitBtn');
    const listBody = document.getElementById('incidentListBody');
    const emptyRow = document.getElementById('incidentEmptyRow');
    const totalCountEl = document.getElementById('incidentTotalCount');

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

        tr.append(tdTime, tdSev, tdCat, tdVendor, tdDesc, tdReporter, tdAction);
        return tr;
    };

    // 新規登録（AJAX）
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!form.action) return;

        if (submitBtn) submitBtn.disabled = true;
        try {
            const body = {
                goza_application_id: appSelect?.value || '',
                category: categorySelect?.value || '',
                severity: severitySelect?.value || '',
                occurred_at: occurredAtInput?.value || '',
                description: descInput?.value || '',
            };
            const data = await requestJson(form.action, { method: 'POST', body });
            if (data.incident && listBody) {
                emptyRow?.classList.add('hidden');
                listBody.prepend(buildIncidentRow(data.incident));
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
                if (data.total_count === 0) {
                    emptyRow?.classList.remove('hidden');
                }
            }
            if (data.message) showToast(String(data.message), 'success');
        } catch (err) {
            btn.disabled = false;
            showToast(err.message || 'インシデントの削除に失敗しました。', 'error');
        }
    });
});
