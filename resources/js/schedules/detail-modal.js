/**
 * スケジュール閲覧専用 詳細モーダルモジュール (CSP準拠・Vanilla JS)
 */
function syncBodyScrollLock() {
    const hasOpenModal = [
        'modal-schedule-form',
        'modal-schedule-detail',
        'modal-schedule-share',
    ].some((id) => {
        const el = document.getElementById(id);
        return el && !el.classList.contains('hidden');
    });

    document.body.classList.toggle('overflow-hidden', hasOpenModal);
}

export function initScheduleDetailModal({ onOpenShare } = {}) {
    const modal = document.getElementById('modal-schedule-detail');
    if (!modal) {
        return {
            openDetail: () => {},
            close: () => {},
        };
    }

    let currentPayload = null;

    const categoryIcon = document.getElementById('detailCategoryIcon');
    const titleEl = document.getElementById('scheduleDetailTitle');
    const categoryBadge = document.getElementById('detailCategoryBadge');
    const statusBadge = document.getElementById('detailStatusBadge');
    const todayBadge = document.getElementById('detailTodayBadge');
    const scheduleIdEl = document.getElementById('detailScheduleId');

    const timetableBanner = document.getElementById('detailTimetableBanner');
    const timetableShowLink = document.getElementById('detailTimetableShowLink');
    const timetableMatrixLink = document.getElementById('detailTimetableMatrixLink');

    const formattedDatetime = document.getElementById('detailFormattedDatetime');
    const locationFull = document.getElementById('detailLocationFull');
    const assigneeName = document.getElementById('detailAssigneeName');
    const assigneeAffiliation = document.getElementById('detailAssigneeAffiliation');
    const descriptionEl = document.getElementById('detailDescription');
    const creatorName = document.getElementById('detailCreatorName');
    const createdAt = document.getElementById('detailCreatedAt');
    const icsLink = document.getElementById('detailIcsLink');
    const openShareBtn = document.getElementById('detailOpenShareBtn');

    function openDetail(payload) {
        if (!payload) return;
        currentPayload = payload;

        if (categoryIcon) categoryIcon.textContent = payload.category_icon || '📅';
        if (titleEl) titleEl.textContent = payload.title || '';
        if (scheduleIdEl) scheduleIdEl.textContent = payload.id ? `ID: #${payload.id}` : '';

        if (categoryBadge) {
            categoryBadge.className = `px-2 py-0.5 rounded text-[11px] font-bold border inline-flex items-center space-x-1 whitespace-nowrap ${payload.category_badge_class || 'bg-slate-100 text-slate-700 border-slate-200'}`;
            categoryBadge.textContent = `${payload.category_badge_icon || '📌'} ${payload.category_label || ''}`.trim();
        }

        if (statusBadge) {
            statusBadge.className = `px-2 py-0.5 rounded text-[11px] font-bold border inline-flex items-center space-x-1 whitespace-nowrap ${payload.status_badge_class || 'bg-slate-100 text-slate-600 border-slate-200'}`;
            statusBadge.textContent = `${payload.status_icon || ''} ${payload.status_label || ''}`.trim();
        }

        if (todayBadge) {
            todayBadge.classList.toggle('hidden', !payload.is_today);
        }

        if (timetableBanner) {
            const isLinked = Boolean(payload.is_linked_to_timetable);
            timetableBanner.classList.toggle('hidden', !isLinked);

            if (timetableShowLink) {
                if (isLinked && payload.timetable_show_url) {
                    timetableShowLink.href = payload.timetable_show_url;
                    timetableShowLink.classList.remove('hidden');
                } else {
                    timetableShowLink.href = '#';
                    timetableShowLink.classList.add('hidden');
                }
            }

            if (timetableMatrixLink) {
                if (isLinked && payload.timetable_matrix_url) {
                    timetableMatrixLink.href = payload.timetable_matrix_url;
                    timetableMatrixLink.classList.remove('hidden');
                } else {
                    timetableMatrixLink.href = '#';
                    timetableMatrixLink.classList.add('hidden');
                }
            }
        }

        if (formattedDatetime) formattedDatetime.textContent = payload.formatted_datetime || '—';
        if (locationFull) locationFull.textContent = payload.location || '未定';

        if (assigneeName) {
            assigneeName.textContent = payload.assignee_name || '未設定';
            assigneeName.classList.toggle('text-slate-400', !payload.assignee_name);
            assigneeName.classList.toggle('italic', !payload.assignee_name);
            assigneeName.classList.toggle('text-slate-900', Boolean(payload.assignee_name));
        }

        if (assigneeAffiliation) {
            assigneeAffiliation.textContent = payload.assignee_affiliation || '';
            assigneeAffiliation.classList.toggle('hidden', !payload.assignee_affiliation);
        }

        if (descriptionEl) {
            descriptionEl.textContent = payload.description || '詳細説明の登録はありません。';
        }

        if (creatorName) creatorName.textContent = payload.creator_name || 'システム';
        if (createdAt) createdAt.textContent = payload.created_at || '-';
        if (icsLink) icsLink.href = payload.ics_url || '#';

        if (openShareBtn) {
            const canShare = Boolean(payload.has_announcement && payload.share_text);
            openShareBtn.classList.toggle('hidden', !canShare);
            openShareBtn.classList.toggle('inline-flex', canShare);
        }

        modal.classList.remove('hidden');
        syncBodyScrollLock();
    }

    function close() {
        modal.classList.add('hidden');
        syncBodyScrollLock();
    }

    document.addEventListener('click', (e) => {
        const viewBtn = e.target.closest('.btn-view-schedule');
        if (viewBtn && viewBtn.dataset.schedule) {
            try {
                openDetail(JSON.parse(viewBtn.dataset.schedule));
            } catch (err) {
                console.error('Failed to parse schedule detail payload', err);
            }
            return;
        }

        if (e.target.closest('[data-action="open-share-from-detail"]')) {
            const targetPayload = currentPayload;
            close();
            if (targetPayload && targetPayload.has_announcement && targetPayload.share_text && typeof onOpenShare === 'function') {
                onOpenShare(targetPayload);
            }
            return;
        }

        if (e.target.closest('[data-action="close-schedule-detail-modal"]')) {
            close();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            close();
        }
    });

    return {
        openDetail,
        close,
    };
}
