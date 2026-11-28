/**
 * アプリ共通 JSON API 通信ユーティリティ (Strict CSP準拠)
 */

/**
 * CSRF トークンを取得
 *
 * @returns {string}
 */
export function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

/**
 * JSON リクエストを送信し、失敗時はわかりやすい日本語メッセージ付き Error を送出する
 *
 * @param {string} url
 * @param {{ method?: string, body?: unknown }} options
 * @returns {Promise<Record<string, unknown>>}
 */
export async function requestJson(url, { method = 'POST', body = null } = {}) {
    const upperMethod = String(method || 'POST').toUpperCase();
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': getCsrfToken(),
    };

    const fetchOptions = {
        method: upperMethod,
        credentials: 'same-origin',
        headers,
    };

    if (body !== null && upperMethod !== 'GET' && upperMethod !== 'HEAD') {
        headers['Content-Type'] = 'application/json';
        fetchOptions.body = JSON.stringify(body);
    }

    const response = await fetch(url, fetchOptions);
    let data = null;
    try {
        data = await response.json();
    } catch {
        data = null;
    }

    if (!response.ok) {
        let message = '';
        if (data?.errors && typeof data.errors === 'object') {
            const firstKey = Object.keys(data.errors)[0];
            const firstErrors = firstKey ? data.errors[firstKey] : null;
            if (Array.isArray(firstErrors) && firstErrors.length > 0) {
                message = String(firstErrors[0]);
            }
        }
        if (!message && typeof data?.message === 'string' && data.message.trim() !== '') {
            message = data.message.trim();
        }
        if (!message) {
            if (response.status === 403) {
                message = 'この操作を実行する権限がありません。';
            } else if (response.status === 419) {
                message = 'セッションの有効期限が切れました。ページを再読み込みしてください。';
            } else {
                message = `通信エラーが発生しました (HTTP ${response.status})。`;
            }
        }
        const error = new Error(message);
        error.status = response.status;
        error.data = data;
        throw error;
    }

    return data || {};
}
