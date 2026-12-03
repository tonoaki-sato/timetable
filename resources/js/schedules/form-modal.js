/**
 * 予定・スケジュール 登録・編集共通モーダルモジュール (CSP準拠・Vanilla JS)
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

export function initScheduleFormModal() {
    const modal = document.getElementById('modal-schedule-form');
    const form = document.getElementById('scheduleMutationForm');
    if (!modal || !form) {
        return {
            openCreate: () => {},
            openEdit: () => {},
            close: () => {},
        };
    }

    const methodInput = document.getElementById('scheduleFormMethod');
    const modalTitle = document.getElementById('scheduleFormModalTitle');
    const submitBtn = document.getElementById('submitScheduleFormBtn');
    const linkedWarning = document.getElementById('scheduleLinkedWarning');
    const linkedTimetableLink = document.getElementById('scheduleLinkedTimetableLink');

    const titleInput = document.getElementById('eventTitle');
    const singleBox = document.getElementById('singleDateFields');
    const periodBox = document.getElementById('periodDateFields');
    const btnSingle = document.getElementById('btnModeSingle');
    const btnPeriod = document.getElementById('btnModePeriod');

    const eventDate = document.getElementById('eventDate');
    const eventStartTime = document.getElementById('eventStartTime');
    const eventEndTime = document.getElementById('eventEndTime');
    const eventStartDate = document.getElementById('eventStartDate');
    const eventEndDate = document.getElementById('eventEndDate');

    const eventLocation = document.getElementById('eventLocation');
    const eventStaffId = document.getElementById('eventStaffId');
    const eventStatus = document.getElementById('eventStatus');
    const eventDescription = document.getElementById('eventDescription');
    const announcementOffRadio = document.getElementById('eventHasAnnouncementOff');
    const announcementOnRadio = document.getElementById('eventHasAnnouncementOn');

    function setAnnouncement(enabled) {
        if (enabled) {
            if (announcementOnRadio) announcementOnRadio.checked = true;
        } else if (announcementOffRadio) {
            announcementOffRadio.checked = true;
        }
    }

    function handleCategoryChange(category) {
        const hostLabel = document.getElementById('hostFieldLabel');
        const modalIcon = document.getElementById('modalCategoryIcon');

        if (modalIcon) {
            const selectedInput = Array.from(form.querySelectorAll('input[name="category"]'))
                .find((el) => el.value === category);
            modalIcon.textContent = selectedInput?.dataset.icon || '📅';
        }

        if (hostLabel) {
            hostLabel.replaceChildren();
            const labelText = document.createTextNode(
                category === 'committee' ? '主催者（スタッフ） ' : '担当スタッフ '
            );
            const optionalSpan = document.createElement('span');
            optionalSpan.className = 'text-slate-400 font-normal';
            optionalSpan.textContent = '（任意・未定可）';
            hostLabel.appendChild(labelText);
            hostLabel.appendChild(optionalSpan);
        }
    }

    function switchDateMode(mode) {
        if (mode === 'period') {
            singleBox?.classList.add('hidden');
            periodBox?.classList.remove('hidden');

            if (eventDate) {
                eventDate.disabled = true;
                eventDate.required = false;
            }
            if (eventStartTime) eventStartTime.disabled = true;
            if (eventEndTime) eventEndTime.disabled = true;

            if (eventStartDate) {
                eventStartDate.disabled = false;
                eventStartDate.required = true;
            }
            if (eventEndDate) {
                eventEndDate.disabled = false;
                eventEndDate.required = true;
            }

            btnPeriod?.classList.add('bg-white', 'text-indigo-700', 'shadow-xs');
            btnPeriod?.classList.remove('text-slate-600');
            btnSingle?.classList.remove('bg-white', 'text-indigo-700', 'shadow-xs');
            btnSingle?.classList.add('text-slate-600');
        } else {
            singleBox?.classList.remove('hidden');
            periodBox?.classList.add('hidden');

            if (eventDate) {
                eventDate.disabled = false;
                eventDate.required = true;
            }
            if (eventStartTime) eventStartTime.disabled = false;
            if (eventEndTime) eventEndTime.disabled = false;

            if (eventStartDate) {
                eventStartDate.disabled = true;
                eventStartDate.required = false;
            }
            if (eventEndDate) {
                eventEndDate.disabled = true;
                eventEndDate.required = false;
            }

            btnSingle?.classList.add('bg-white', 'text-indigo-700', 'shadow-xs');
            btnSingle?.classList.remove('text-slate-600');
            btnPeriod?.classList.remove('bg-white', 'text-indigo-700', 'shadow-xs');
            btnPeriod?.classList.add('text-slate-600');
        }
    }

    function selectCategory(category) {
        const target = form.querySelector(`input[name="category"][value="${category}"]`)
            || form.querySelector('input[name="category"][value="other"]');
        if (target) {
            target.checked = true;
            handleCategoryChange(target.value);
        }
    }

    function openCreate({ date = null, category = 'committee' } = {}) {
        form.reset();

        const storeUrl = modal.dataset.schedulesStoreUrl || '';
        if (storeUrl) form.action = storeUrl;
        if (methodInput) methodInput.value = 'POST';
        if (modalTitle) modalTitle.textContent = '新しい予定・会議の登録';
        if (submitBtn) submitBtn.textContent = '登録する';

        linkedWarning?.classList.add('hidden');
        if (linkedTimetableLink) {
            linkedTimetableLink.classList.add('hidden');
            linkedTimetableLink.classList.remove('inline-flex');
            linkedTimetableLink.href = '#';
        }

        const defaultDate = date || modal.dataset.defaultDate || '';
        switchDateMode('single');

        if (eventDate) eventDate.value = defaultDate;
        if (eventStartDate) eventStartDate.value = defaultDate;
        if (eventEndDate) eventEndDate.value = defaultDate;
        if (eventStartTime) eventStartTime.value = '';
        if (eventEndTime) eventEndTime.value = '';
        if (eventStatus) eventStatus.value = 'planned';
        setAnnouncement(false);

        selectCategory(category);

        modal.classList.remove('hidden');
        syncBodyScrollLock();
        titleInput?.focus();
    }

    function openEdit(payload) {
        if (!payload) return;

        form.reset();

        if (payload.update_url) form.action = payload.update_url;
        if (methodInput) methodInput.value = 'PUT';
        if (modalTitle) modalTitle.textContent = 'スケジュールの編集';
        if (submitBtn) submitBtn.textContent = '変更を保存する';

        if (payload.is_linked_to_timetable) {
            linkedWarning?.classList.remove('hidden');
            if (linkedTimetableLink && payload.timetable_show_url) {
                linkedTimetableLink.href = payload.timetable_show_url;
                linkedTimetableLink.classList.remove('hidden');
                linkedTimetableLink.classList.add('inline-flex');
            } else if (linkedTimetableLink) {
                linkedTimetableLink.classList.add('hidden');
                linkedTimetableLink.classList.remove('inline-flex');
            }
        } else {
            linkedWarning?.classList.add('hidden');
        }

        selectCategory(payload.category || 'other');

        if (titleInput) titleInput.value = payload.title || '';
        if (eventLocation) eventLocation.value = payload.location || '';
        if (eventStaffId) eventStaffId.value = payload.staff_id !== null && payload.staff_id !== undefined ? String(payload.staff_id) : '';
        if (eventStatus) eventStatus.value = payload.status || 'planned';
        if (eventDescription) eventDescription.value = payload.description || '';
        setAnnouncement(Boolean(payload.has_announcement));

        const hasPeriod = Boolean(payload.end_date && payload.start_date && payload.end_date !== payload.start_date);
        if (hasPeriod) {
            switchDateMode('period');
            if (eventStartDate) eventStartDate.value = payload.start_date || '';
            if (eventEndDate) eventEndDate.value = payload.end_date || '';
        } else {
            switchDateMode('single');
            if (eventDate) eventDate.value = payload.start_date || '';
            if (eventStartTime) eventStartTime.value = payload.start_time || '';
            if (eventEndTime) eventEndTime.value = payload.end_time || '';
        }

        modal.classList.remove('hidden');
        syncBodyScrollLock();
        titleInput?.focus();
    }

    function close() {
        modal.classList.add('hidden');
        syncBodyScrollLock();
    }

    document.addEventListener('click', (e) => {
        const addBtn = e.target.closest('.add-event-cell-btn');
        if (addBtn && addBtn.dataset.date) {
            openCreate({ date: addBtn.dataset.date });
            return;
        }

        if (e.target.closest('[data-action="open-new-event-modal"]')) {
            openCreate();
            return;
        }

        const editBtn = e.target.closest('.btn-edit-schedule');
        if (editBtn && editBtn.dataset.schedule) {
            try {
                openEdit(JSON.parse(editBtn.dataset.schedule));
            } catch (err) {
                console.error('Failed to parse schedule edit payload', err);
            }
            return;
        }

        if (e.target.closest('[data-action="close-schedule-form-modal"]')) {
            close();
            return;
        }

        const modeBtn = e.target.closest('[data-date-mode]');
        if (modeBtn) {
            switchDateMode(modeBtn.getAttribute('data-date-mode'));
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            close();
        }
    });

    form.addEventListener('change', (e) => {
        if (e.target.name === 'category') {
            handleCategoryChange(e.target.value);
        }
    });

    return {
        openCreate,
        openEdit,
        close,
    };
}
