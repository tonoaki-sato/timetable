/**
 * 予定・スケジュール新規登録モーダル共通モジュール (CSP準拠・Vanilla JS)
 */
export function initScheduleCreateModal() {
    const newEventModal = document.getElementById('newEventModal');
    const newEventForm = document.getElementById('newEventForm');
    if (!newEventModal || !newEventForm) {
        return;
    }

    function openNewEventModal(date = null, category = 'committee') {
        newEventForm.reset();

        const defaultDate = date || newEventModal.getAttribute('data-default-date') || '';
        const eventDate = document.getElementById('eventDate');
        const eventStartDate = document.getElementById('eventStartDate');
        const eventEndDate = document.getElementById('eventEndDate');

        if (eventDate) eventDate.value = defaultDate;
        if (eventStartDate) eventStartDate.value = defaultDate;
        if (eventEndDate) eventEndDate.value = defaultDate;

        const categoryRadio = newEventForm.querySelector(`input[name="category"][value="${category}"]`);
        if (categoryRadio) {
            categoryRadio.checked = true;
            handleCategoryChange(category);
        }

        newEventModal.classList.remove('hidden');
    }

    function closeNewEventModal() {
        newEventModal.classList.add('hidden');
    }

    function switchDateMode(mode) {
        const singleBox = document.getElementById('singleDateFields');
        const periodBox = document.getElementById('periodDateFields');
        const btnSingle = document.getElementById('btnModeSingle');
        const btnPeriod = document.getElementById('btnModePeriod');
        const eventDate = document.getElementById('eventDate');
        const eventStartDate = document.getElementById('eventStartDate');
        const eventEndDate = document.getElementById('eventEndDate');

        if (mode === 'period') {
            singleBox?.classList.add('hidden');
            periodBox?.classList.remove('hidden');
            eventDate?.removeAttribute('required');
            eventStartDate?.setAttribute('required', 'required');
            eventEndDate?.setAttribute('required', 'required');

            btnPeriod?.classList.add('bg-white', 'text-indigo-700', 'shadow-xs');
            btnPeriod?.classList.remove('text-slate-600');
            btnSingle?.classList.remove('bg-white', 'text-indigo-700', 'shadow-xs');
            btnSingle?.classList.add('text-slate-600');
        } else {
            singleBox?.classList.remove('hidden');
            periodBox?.classList.add('hidden');
            eventDate?.setAttribute('required', 'required');
            eventStartDate?.removeAttribute('required');
            eventEndDate?.removeAttribute('required');

            btnSingle?.classList.add('bg-white', 'text-indigo-700', 'shadow-xs');
            btnSingle?.classList.remove('text-slate-600');
            btnPeriod?.classList.remove('bg-white', 'text-indigo-700', 'shadow-xs');
            btnPeriod?.classList.add('text-slate-600');
        }
    }

    function handleCategoryChange(category) {
        const timeFields = document.getElementById('timeFields');
        const hostLabel = document.getElementById('hostFieldLabel');
        const modalIcon = document.getElementById('modalCategoryIcon');
        const eventStaffId = document.getElementById('eventStaffId');
        const eventDate = document.getElementById('eventDate');

        const icons = {
            committee: '🤝',
            permit: '📑',
            briefing: '📢',
            operation: '🎪',
            other: '📌',
        };
        if (modalIcon) modalIcon.textContent = icons[category] || '📅';

        const storeUrl = newEventModal.getAttribute('data-schedules-store-url');
        if (storeUrl) newEventForm.action = storeUrl;

        if (eventDate) eventDate.name = 'start_date';
        if (eventStaffId) eventStaffId.name = 'staff_id';

        if (category === 'committee') {
            timeFields?.classList.remove('hidden');
            if (hostLabel) hostLabel.innerHTML = '主催者（スタッフ） <span class="text-slate-400 font-normal">（任意・未定可）</span>';
        } else {
            if (hostLabel) hostLabel.innerHTML = '担当スタッフ <span class="text-slate-400 font-normal">（任意・未定可）</span>';
        }
    }

    document.addEventListener('click', (e) => {
        const addBtn = e.target.closest('.add-event-cell-btn');
        if (addBtn && addBtn.dataset.date) {
            openNewEventModal(addBtn.dataset.date);
            return;
        }

        if (e.target.closest('[data-action="open-new-event-modal"]')) {
            openNewEventModal();
            return;
        }

        if (e.target.closest('[data-action="close-new-event-modal"]')) {
            closeNewEventModal();
            return;
        }

        const modeBtn = e.target.closest('[data-date-mode]');
        if (modeBtn) {
            switchDateMode(modeBtn.getAttribute('data-date-mode'));
        }
    });

    newEventForm.addEventListener('change', (e) => {
        if (e.target.name === 'category') {
            handleCategoryChange(e.target.value);
        }
    });
}
