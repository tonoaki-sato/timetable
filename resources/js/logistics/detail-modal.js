/**
 * 搬入出作業（便）閲覧専用詳細モーダル
 */
export function initLogisticsDetailModal() {
    const modal = document.getElementById('logistics-detail-modal');
    if (!modal) {
        return;
    }

    const phaseEl = document.getElementById('detail-op-phase');
    const typeEl = document.getElementById('detail-op-type');
    const statusEl = document.getElementById('detail-op-status');
    const witnessBadgeEl = document.getElementById('detail-op-witness-badge');
    const titleEl = document.getElementById('detail-op-title');
    const datetimeEl = document.getElementById('detail-op-datetime');
    const actorEl = document.getElementById('detail-op-actor');
    const fromEl = document.getElementById('detail-op-from');
    const toEl = document.getElementById('detail-op-to');
    const witnessStaffEl = document.getElementById('detail-op-witness-staff');
    const itemsSummaryEl = document.getElementById('detail-op-items-summary');
    const itemsListEl = document.getElementById('detail-op-items-list');
    const itemsEmptyEl = document.getElementById('detail-op-items-empty');
    const notesEl = document.getElementById('detail-op-notes');

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-action="open-operation-detail"]');
        if (!trigger) {
            return;
        }
        const card = trigger.closest('[data-operation-card]');
        if (!card || !card.dataset.operation) {
            return;
        }

        let op;
        try {
            op = JSON.parse(card.dataset.operation);
        } catch {
            return;
        }

        if (phaseEl) {
            phaseEl.textContent = op.phase_label || '—';
            phaseEl.className = `px-2 py-0.5 rounded-md text-[11px] font-bold border ${op.phase_badge_class || 'bg-slate-100 text-slate-700 border-slate-200'}`;
        }
        if (typeEl) {
            typeEl.textContent = `${op.operation_type_icon || ''} ${op.operation_type_label || ''}`.trim();
        }
        if (statusEl) {
            statusEl.textContent = `${op.status_icon || ''} ${op.status_label || ''}`.trim();
            statusEl.className = `px-2 py-0.5 rounded-md text-[11px] font-bold border ${op.status_badge_class || 'bg-slate-100 text-slate-700 border-slate-200'}`;
        }
        if (witnessBadgeEl) {
            witnessBadgeEl.classList.toggle('hidden', !op.witness_required);
        }
        if (titleEl) {
            titleEl.textContent = op.title || '—';
        }
        if (datetimeEl) {
            const dt = [op.target_date || '日付未定', op.formatted_time_range || '時刻未定'].join(' ');
            datetimeEl.textContent = dt;
        }
        if (actorEl) {
            const sectionPart = op.section_name ? `${op.section_icon || ''} ${op.section_name}` : '班指定なし';
            actorEl.textContent = `${sectionPart} / ${op.operator_label || ''}`;
        }
        if (fromEl) {
            fromEl.textContent = op.resolved_from_location || '—';
        }
        if (toEl) {
            toEl.textContent = op.resolved_to_location || '—';
        }
        if (witnessStaffEl) {
            if (op.witness_staff_name) {
                witnessStaffEl.textContent = op.witness_staff_name;
            } else {
                witnessStaffEl.textContent = op.witness_required ? '（必須・担当者未定）' : '指定なし';
            }
        }
        if (notesEl) {
            notesEl.textContent = op.notes || '—';
        }

        const items = Array.isArray(op.items) ? op.items : [];
        if (itemsSummaryEl) {
            itemsSummaryEl.textContent = `${op.checked_items_count || 0} / ${items.length} 品目 検品済`;
        }
        if (itemsListEl && itemsEmptyEl) {
            itemsListEl.innerHTML = '';
            itemsListEl.classList.toggle('hidden', items.length === 0);
            itemsEmptyEl.classList.toggle('hidden', items.length > 0);

            items.forEach((item) => {
                const row = document.createElement('div');
                row.className = 'px-3 py-2 flex items-center justify-between gap-2 text-xs';

                const left = document.createElement('div');
                left.className = 'flex items-center space-x-2 min-w-0';
                const icon = document.createElement('span');
                icon.className = item.is_checked ? 'text-emerald-600 font-bold' : 'text-slate-400';
                icon.textContent = item.is_checked ? '☑' : '☐';
                const name = document.createElement('span');
                name.className = 'font-bold text-slate-900 truncate';
                name.textContent = item.item_name || '';
                left.append(icon, name);

                const right = document.createElement('span');
                right.className = 'font-mono text-slate-600 shrink-0';
                right.textContent = item.formatted_quantity || '—';

                row.append(left, right);
                itemsListEl.appendChild(row);
            });
        }

        modal.classList.remove('hidden');
    });
}
