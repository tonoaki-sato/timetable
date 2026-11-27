/**
 * 事後収支サマリー・年度評価確定画面 JavaScript (CSP完全準拠)
 */
document.addEventListener('DOMContentLoaded', () => {
    const editionSelect = document.getElementById('selectSettlementEdition');
    const editionForm = document.getElementById('settlementEditionForm');

    editionSelect?.addEventListener('change', () => {
        editionForm?.submit();
    });
});
