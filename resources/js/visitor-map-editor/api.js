import { getCsrfToken, requestJson as sharedRequestJson } from '../utils/api.js';

/**
 * 来場者マップエディタ API クライアント
 */
export async function requestJson(url, method = 'GET', body = null) {
    return sharedRequestJson(url, { method, body });
}

export async function requestFormData(url, formData, methodOverride = null) {
    if (methodOverride) {
        formData.append('_method', methodOverride);
    }
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: formData,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        throw new Error(data.message || 'アップロードに失敗しました。');
    }
    return data;
}
