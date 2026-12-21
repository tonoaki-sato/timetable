/**
 * ござ市 当日受付・集金（開催回次統合・両日一括転記）画面スクリプト (Strict CSP準拠・ES Module)
 */
const formatYen = (value) => `¥${Number(value || 0).toLocaleString('ja-JP')}`;

const setText = (el, text) => {
    if (el) {
        el.textContent = text;
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('gozaBulkCheckinForm');
    if (!form) {
        return;
    }

    const searchInput = document.getElementById('gozaCheckinSearch');
    const filterButtons = Array.from(document.querySelectorAll('[data-filter-btn]'));
    const resetButton = document.getElementById('gozaCheckinFilterReset');
    const visibleCountEl = document.getElementById('gozaVisibleRowCount');
    const dirtyBadge = document.getElementById('gozaDirtyBadge');
    const bulkFillBtn = document.getElementById('btnBulkFillAttended');
    const addSaleBtn = document.getElementById('btnAddItemSaleRow');
    const salesBody = document.getElementById('gozaItemSalesBody');
    const salesEmpty = document.getElementById('gozaItemSalesEmpty');
    const saleTemplate = document.getElementById('gozaItemSaleRowTemplate');

    const getCheckinRows = () => Array.from(document.querySelectorAll('[data-checkin-row]'));
    const getSaleRows = () => Array.from(document.querySelectorAll('[data-item-sale-row]'));

    let currentFilter = '';
    const activeFilterBtn = filterButtons.find((btn) => btn.classList.contains('bg-indigo-600'));
    if (activeFilterBtn) {
        currentFilter = activeFilterBtn.dataset.filterBtn || '';
    }

    let nextSaleIndex = getSaleRows().length;

    const markDirty = () => {
        if (dirtyBadge) {
            dirtyBadge.classList.remove('hidden');
        }
    };

    const resolveSaleUnitPrice = (row) => {
        const select = row.querySelector('[data-role="sale-item"]');
        if (!select) {
            return 0;
        }
        const selectedVal = String(select.value || '');
        const originalItemId = select.dataset.originalItemId || '';
        const originalUnitPrice = select.dataset.originalUnitPrice;

        if (originalItemId !== '' && selectedVal === originalItemId && originalUnitPrice !== undefined) {
            return Number(originalUnitPrice || 0);
        }

        const opt = select.options[select.selectedIndex];
        return Number(opt?.dataset?.unitPrice || 0);
    };

    const updateSaleEmptyState = () => {
        if (!salesEmpty) {
            return;
        }
        salesEmpty.classList.toggle('hidden', getSaleRows().length > 0);
    };

    const recalcKpis = () => {
        let day1CheckedIn = 0;
        let day2CheckedIn = 0;
        let unpaidAll = 0;
        let collectedTotal = 0;
        let collectedDay1 = 0;
        let collectedDay2 = 0;

        getCheckinRows().forEach((row) => {
            const d1Active = row.dataset.day1Active === '1';
            const d2Active = row.dataset.day2Active === '1';
            const d1Select = row.querySelector('[data-role="day1-attendance"]');
            const d2Select = row.querySelector('[data-role="day2-attendance"]');
            const d1Status = d1Select instanceof HTMLSelectElement ? d1Select.value : row.dataset.day1Status || 'expected';
            const d2Status = d2Select instanceof HTMLSelectElement ? d2Select.value : row.dataset.day2Status || 'expected';

            const payChk = row.querySelector('[data-role="payment-completed"]');
            const amtInput = row.querySelector('[data-role="collected-amount"]');
            const daySelect = row.querySelector('[data-role="collected-day"]');
            const paid = Boolean(payChk instanceof HTMLInputElement && payChk.checked);
            const amt = paid && amtInput instanceof HTMLInputElement ? Math.max(0, Number(amtInput.value || 0)) : 0;
            const cDay = daySelect instanceof HTMLSelectElement ? daySelect.value : '';

            row.dataset.day1Status = d1Status;
            row.dataset.day2Status = d2Status;
            row.dataset.paid = paid ? '1' : '0';

            if (d1Active && d1Status === 'checked_in') {
                day1CheckedIn++;
            }
            if (d2Active && d2Status === 'checked_in') {
                day2CheckedIn++;
            }
            if (!paid) {
                unpaidAll++;
            }
            collectedTotal += amt;
            if (paid && cDay === '1') {
                collectedDay1 += amt;
            } else if (paid && cDay === '2') {
                collectedDay2 += amt;
            }
        });

        let itemSalesTotal = 0;
        let itemSalesDay1 = 0;
        let itemSalesDay2 = 0;
        getSaleRows().forEach((row) => {
            const daySelect = row.querySelector('[data-role="sale-day"]');
            const qtyInput = row.querySelector('[data-role="sale-qty"]');
            const subtotalEl = row.querySelector('[data-role="sale-subtotal"]');
            const qty = Math.max(0, Number(qtyInput?.value || 0));
            const subtotal = qty * resolveSaleUnitPrice(row);
            setText(subtotalEl, formatYen(subtotal));
            itemSalesTotal += subtotal;
            if (daySelect instanceof HTMLSelectElement && daySelect.value === '2') {
                itemSalesDay2 += subtotal;
            } else {
                itemSalesDay1 += subtotal;
            }
        });

        setText(document.querySelector('[data-kpi="day1_checked_in"]'), String(day1CheckedIn));
        setText(document.querySelector('[data-kpi="day2_checked_in"]'), String(day2CheckedIn));
        setText(document.querySelector('[data-kpi="unpaid_all"]'), String(unpaidAll));
        setText(document.querySelector('[data-kpi="collected_amount"]'), formatYen(collectedTotal));
        setText(document.querySelector('[data-kpi="item_sales_amount"]'), formatYen(itemSalesTotal));
        setText(document.querySelector('[data-kpi="item_sales_day1"]'), formatYen(itemSalesDay1));
        setText(document.querySelector('[data-kpi="item_sales_day2"]'), formatYen(itemSalesDay2));
        setText(document.querySelector('[data-kpi="total_cash_amount"]'), formatYen(collectedTotal + itemSalesTotal));
        setText(document.querySelector('[data-kpi="total_cash_day1"]'), formatYen(collectedDay1 + itemSalesDay1));
        setText(document.querySelector('[data-kpi="total_cash_day2"]'), formatYen(collectedDay2 + itemSalesDay2));
    };

    const syncUrlParams = () => {
        const url = new URL(window.location.href);
        const term = (searchInput?.value || '').trim();
        if (term) {
            url.searchParams.set('search', term);
        } else {
            url.searchParams.delete('search');
        }
        if (currentFilter) {
            url.searchParams.set('filter', currentFilter);
        } else {
            url.searchParams.delete('filter');
        }
        window.history.replaceState({}, '', url.toString());
    };

    const applyFilters = () => {
        const term = (searchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        getCheckinRows().forEach((row) => {
            const haystack = (row.dataset.search || '').toLowerCase();
            const d1Active = row.dataset.day1Active === '1';
            const d2Active = row.dataset.day2Active === '1';
            const d1Status = row.dataset.day1Status || 'expected';
            const d2Status = row.dataset.day2Status || 'expected';
            const paid = row.dataset.paid === '1';

            const matchesSearch = !term || haystack.includes(term);
            let matchesFilter = true;

            if (currentFilter === 'expected') {
                matchesFilter = (d1Active && d1Status === 'expected') || (d2Active && d2Status === 'expected');
            } else if (currentFilter === 'unpaid') {
                matchesFilter = !paid;
            } else if (currentFilter === 'absent') {
                matchesFilter = (d1Active && (d1Status === 'cancelled' || d1Status === 'no_show'))
                    || (d2Active && (d2Status === 'cancelled' || d2Status === 'no_show'));
            } else if (currentFilter === 'day1') {
                matchesFilter = d1Active;
            } else if (currentFilter === 'day2') {
                matchesFilter = d2Active;
            }

            const show = matchesSearch && matchesFilter;
            row.classList.toggle('hidden', !show);
            if (show) {
                visibleCount++;
            }
        });

        setText(visibleCountEl, String(visibleCount));
        syncUrlParams();
    };

    const updateFilterButtonStyles = () => {
        filterButtons.forEach((btn) => {
            const isActive = (btn.dataset.filterBtn || '') === currentFilter;
            btn.className = isActive
                ? 'px-2.5 py-1 rounded-lg border font-bold transition cursor-pointer bg-indigo-600 text-white border-indigo-600'
                : 'px-2.5 py-1 rounded-lg border font-bold transition cursor-pointer bg-white text-slate-700 border-slate-300 hover:bg-slate-100';
        });
    };

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentFilter = btn.dataset.filterBtn || '';
            updateFilterButtonStyles();
            applyFilters();
        });
    });

    if (resetButton) {
        resetButton.addEventListener('click', () => {
            if (searchInput) {
                searchInput.value = '';
            }
            currentFilter = '';
            updateFilterButtonStyles();
            applyFilters();
        });
    }

    // 集金チェック連動・変更検知
    form.addEventListener('change', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        if (target.matches('[data-role="payment-completed"]')) {
            const row = target.closest('[data-checkin-row]');
            const amtInput = row?.querySelector('[data-role="collected-amount"]');
            const daySelect = row?.querySelector('[data-role="collected-day"]');
            if (amtInput instanceof HTMLInputElement) {
                amtInput.value = target.checked ? String(row?.dataset.totalFee || 0) : '0';
            }
            if (daySelect instanceof HTMLSelectElement) {
                if (target.checked && daySelect.value === '') {
                    daySelect.value = row?.dataset.day1Active === '1' ? '1' : '2';
                } else if (!target.checked) {
                    daySelect.value = '';
                }
            }
        }
        markDirty();
        recalcKpis();
        applyFilters();
    });

    form.addEventListener('input', (e) => {
        const target = e.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        markDirty();
        recalcKpis();
    });

    // 未転記を全員「両日出席・満額集金済(1日目)」に一括セット
    if (bulkFillBtn) {
        bulkFillBtn.addEventListener('click', () => {
            getCheckinRows().forEach((row) => {
                const d1Active = row.dataset.day1Active === '1';
                const d2Active = row.dataset.day2Active === '1';
                const d1Select = row.querySelector('[data-role="day1-attendance"]');
                const d2Select = row.querySelector('[data-role="day2-attendance"]');

                if (d1Active && d1Select instanceof HTMLSelectElement && !d1Select.disabled && d1Select.value === 'expected') {
                    d1Select.value = 'checked_in';
                }
                if (d2Active && d2Select instanceof HTMLSelectElement && !d2Select.disabled && d2Select.value === 'expected') {
                    d2Select.value = 'checked_in';
                }

                const payChk = row.querySelector('[data-role="payment-completed"]');
                const amtInput = row.querySelector('[data-role="collected-amount"]');
                const daySelect = row.querySelector('[data-role="collected-day"]');
                if (payChk instanceof HTMLInputElement && !payChk.disabled && !payChk.checked) {
                    payChk.checked = true;
                    if (amtInput instanceof HTMLInputElement && !amtInput.disabled) {
                        amtInput.value = String(row.dataset.totalFee || 0);
                    }
                    if (daySelect instanceof HTMLSelectElement && !daySelect.disabled && daySelect.value === '') {
                        daySelect.value = d1Active ? '1' : '2';
                    }
                }
            });

            markDirty();
            recalcKpis();
            applyFilters();
        });
    }

    // 当日追加販売 行追加・削除
    if (addSaleBtn && salesBody && saleTemplate instanceof HTMLTemplateElement) {
        addSaleBtn.addEventListener('click', () => {
            const fragment = saleTemplate.content.cloneNode(true);
            const idx = nextSaleIndex++;
            fragment.querySelectorAll('[data-name-field]').forEach((el) => {
                const field = el.getAttribute('data-name-field');
                if (field) {
                    el.setAttribute('name', `item_sales[${idx}][${field}]`);
                }
            });
            salesBody.appendChild(fragment);
            updateSaleEmptyState();
            markDirty();
            recalcKpis();
        });
    }

    if (salesBody) {
        salesBody.addEventListener('click', (e) => {
            const target = e.target;
            if (!(target instanceof HTMLElement)) {
                return;
            }
            const removeBtn = target.closest('[data-remove-sale-row]');
            if (!removeBtn) {
                return;
            }
            removeBtn.closest('[data-item-sale-row]')?.remove();
            updateSaleEmptyState();
            markDirty();
            recalcKpis();
        });
    }

    // 閲覧専用詳細モーダル
    const detailModal = document.getElementById('gozaReceptionDetailModal');
    const closeDetailModal = () => {
        detailModal?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const fillList = (id, items, formatter, emptyLabel) => {
        const ul = document.getElementById(id);
        if (!ul) {
            return;
        }
        ul.textContent = '';
        if (!Array.isArray(items) || items.length === 0) {
            const li = document.createElement('li');
            li.className = 'text-slate-400';
            li.textContent = emptyLabel;
            ul.appendChild(li);
            return;
        }
        items.forEach((item) => {
            const li = document.createElement('li');
            li.textContent = formatter(item);
            ul.appendChild(li);
        });
    };

    document.querySelectorAll('[data-open-reception-detail]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!detailModal) {
                return;
            }
            let d = {};
            try {
                d = JSON.parse(btn.dataset.detail || '{}');
            } catch {
                return;
            }

            const codes = Array.isArray(d.booth_codes) && d.booth_codes.length > 0 ? d.booth_codes.join(', ') : '未配置';
            setText(document.getElementById('gozaDetailTitle'), d.vendor_name || '(名称未設定)');
            setText(document.getElementById('gozaDetailSub'), `[${codes}] ${d.application_code || ''}${d.vendor_kana ? ` / ${d.vendor_kana}` : ''}`);
            setText(document.getElementById('detailBoothFee'), formatYen(d.booth_fee_subtotal));
            setText(document.getElementById('detailRentalFee'), formatYen(d.rental_fee_subtotal));
            const adj = Number(d.fee_adjustment || 0);
            setText(document.getElementById('detailAdjustment'), `${adj > 0 ? '+' : ''}${formatYen(adj)}`);
            setText(document.getElementById('detailAdjustmentReason'), d.adjustment_reason ? `理由: ${d.adjustment_reason}` : '');
            setText(document.getElementById('detailTotalFee'), formatYen(d.total_fee));
            const payLabel = d.payment_completed
                ? `集金済 ${formatYen(d.collected_amount)}${d.collected_day ? ` (${d.collected_day}日目)` : ''}`
                : '未集金';
            setText(document.getElementById('detailPaymentStatus'), payLabel);
            setText(document.getElementById('detailParticipation'), d.participation_label || '両日');
            setText(document.getElementById('detailAttendancePair'), `1日目: ${d.day1_status_label || '—'} ／ 2日目: ${d.day2_status_label || '—'}`);
            setText(document.getElementById('detailMemberType'), d.member_type_label || '—');
            setText(document.getElementById('detailItemsSummary'), d.items_summary || '—');
            setText(document.getElementById('detailContactPerson'), d.contact_person || '—');
            setText(document.getElementById('detailContact'), d.contact || '—');

            fillList(
                'detailLinesList',
                d.lines,
                (l) => `・${l.category_label} ${l.booth_units}区画 (${formatYen(l.subtotal_fee)})`,
                '区分明細なし'
            );
            fillList(
                'detailEquipmentsList',
                d.equipments,
                (eq) => {
                    const pack = Number(eq.unit_pack_size || 1) > 1 ? ` [実${eq.physical_qty}個]` : '';
                    const bundle = Number(eq.bundled_qty || 0) > 0 ? ` [付属無料${eq.bundled_qty}${eq.unit_label}]` : '';
                    return `・${eq.name} ×${eq.requested_qty}${eq.unit_label}${pack}${bundle} (${formatYen(eq.subtotal_fee)})`;
                },
                '貸出備品なし'
            );
            fillList(
                'detailItemSalesList',
                d.item_sales,
                (s) => `・[${s.sale_day}日目] ${s.item_name} ×${s.quantity}${s.unit_label} (${formatYen(s.subtotal_amount)})${s.notes ? ` — ${s.notes}` : ''}`,
                '当日追加販売なし'
            );

            const watchEl = document.getElementById('detailWatchlistFlag');
            if (watchEl) {
                watchEl.classList.toggle('hidden', !d.is_watchlisted);
            }
            setText(document.getElementById('detailVendorNotes'), d.vendor_notes ? `出店者メモ: ${d.vendor_notes}` : '');
            setText(document.getElementById('detailConsultationMemo'), d.consultation_memo ? `相談メモ: ${d.consultation_memo}` : '');

            detailModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        });
    });

    document.querySelectorAll('[data-close-detail-modal]').forEach((el) => {
        el.addEventListener('click', closeDetailModal);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeDetailModal();
        }
    });

    updateSaleEmptyState();
    recalcKpis();
    applyFilters();
});
