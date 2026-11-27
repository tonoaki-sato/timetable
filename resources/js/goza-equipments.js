/**
 * ござ市 貸出備品確定集計画面 JavaScript (CSP完全準拠)
 */
document.addEventListener('DOMContentLoaded', () => {
    const editionSelect = document.getElementById('selectSummaryEdition');
    const filterForm = document.getElementById('gozaEquipmentFilterForm');

    editionSelect?.addEventListener('change', () => {
        filterForm?.submit();
    });
});
