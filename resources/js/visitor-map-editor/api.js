/**
 * 来場者マップエディタ API クライアント
 */
function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export async function requestJson(url, method = 'GET', body = null) {
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
    };
    const options = { method, headers };
    if (body !== null && method !== 'GET') {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    const res = await fetch(url, options);
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        throw new Error(data.message || '通信エラーが発生しました。');
    }
    return data;
}

export async function requestFormData(url, formData, methodOverride = null) {
    if (methodOverride) {
        formData.append('_method', methodOverride);
    }
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: formData,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        throw new Error(data.message || 'アップロードに失敗しました。');
    }
    return data;
}
