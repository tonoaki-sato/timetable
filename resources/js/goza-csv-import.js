/**
 * 28項目Web申込CSV取込＆クレンジング画面スクリプト (CSP準拠・外部ESモジュール)
 */
document.addEventListener('DOMContentLoaded', () => {
    const commitForm = document.getElementById('form-goza-csv-commit');
    if (!commitForm) return;

    commitForm.addEventListener('submit', () => {
        const submitBtn = commitForm.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = '取り込み中...';
        }
    });
});
