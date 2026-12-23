/**
 * スタッフ検索・表示用文字列ユーティリティ
 */
export function normalizeForSearch(value) {
    if (value === null || value === undefined) {
        return '';
    }

    const nfkc = String(value).normalize('NFKC');
    // ひらがな (U+3041..U+3096) を全角カタカナ (U+30A1..U+30F6) へ変換
    const katakana = nfkc.replace(/[\u3041-\u3096]/g, (ch) =>
        String.fromCharCode(ch.charCodeAt(0) + 0x60)
    );

    return katakana.replace(/[\s\u3000]+/g, '').toLowerCase();
}
