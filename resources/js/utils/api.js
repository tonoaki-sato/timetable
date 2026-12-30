/**
 * アプリ共通 JSON API 通信ユーティリティ (Strict CSP準拠・CSRF取得一元化)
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
 * レスポンスから表示用の日本語エラーメッセージを抽出する
 *
 * @param {Response} response
 * @param {Record<string, any>|null} data
 * @returns {string}
 */
function parseApiErrorMessage(response, data) {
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
    if (!message && !response.ok) {
        if (response.status === 403) {
            message = 'この操作を実行する権限がありません。';
        } else if (response.status === 419) {
            message = 'セッションの有効期限が切れました。ページを再読み込みしてください。';
        } else {
            message = `通信エラーが発生しました (HTTP ${response.status})。`;
        }
    }

    return message;
}

/**
 * JSON リクエストを送信し、ステータスコードと解析結果・メッセージを構造化して返す
 * （409 競合確認など呼び出し側でステータス分岐したい場合に使用）
 *
 * @param {string} url
 * @param {{ method?: string, body?: unknown, signal?: AbortSignal|null }} options
 * @returns {Promise<{ ok: boolean, status: number, data: Record<string, any>, message: string }>}
 */
export async function requestJsonResult(url, { method = 'POST', body = null, signal = null } = {}) {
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

    if (signal) {
        fetchOptions.signal = signal;
    }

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

    return {
        ok: response.ok,
        status: response.status,
        data: data || {},
        message: parseApiErrorMessage(response, data),
    };
}

/**
 * JSON リクエストを送信し、失敗時はわかりやすい日本語メッセージ付き Error を送出する
 *
 * @param {string} url
 * @param {{ method?: string, body?: unknown, signal?: AbortSignal|null }} options
 * @returns {Promise<Record<string, any>>}
 */
export async function requestJson(url, options = {}) {
    const result = await requestJsonResult(url, options);
    if (!result.ok) {
        const error = new Error(result.message);
        error.status = result.status;
        error.data = result.data;
        throw error;
    }

    return result.data;
}

/**
 * FormData リクエストを送信し、ステータスコードと解析結果・メッセージを構造化して返す
 *
 * @param {string} url
 * @param {FormData} formData
 * @param {{ method?: string, methodOverride?: string|null, signal?: AbortSignal|null }} options
 * @returns {Promise<{ ok: boolean, status: number, data: Record<string, any>, message: string }>}
 */
export async function requestFormDataResult(
    url,
    formData,
    { method = 'POST', methodOverride = null, signal = null } = {},
) {
    if (methodOverride) {
        formData.append('_method', methodOverride);
    }

    const fetchOptions = {
        method: String(method || 'POST').toUpperCase(),
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: formData,
    };

    if (signal) {
        fetchOptions.signal = signal;
    }

    const response = await fetch(url, fetchOptions);
    let data = null;
    try {
        data = await response.json();
    } catch {
        data = null;
    }

    return {
        ok: response.ok,
        status: response.status,
        data: data || {},
        message: parseApiErrorMessage(response, data),
    };
}

/**
 * FormData リクエストを送信し、失敗時はわかりやすい日本語メッセージ付き Error を送出する
 *
 * @param {string} url
 * @param {FormData} formData
 * @param {{ method?: string, methodOverride?: string|null, signal?: AbortSignal|null }} options
 * @returns {Promise<Record<string, any>>}
 */
export async function requestFormData(url, formData, options = {}) {
    const result = await requestFormDataResult(url, formData, options);
    if (!result.ok) {
        const error = new Error(result.message);
        error.status = result.status;
        error.data = result.data;
        throw error;
    }

    return result.data;
}
