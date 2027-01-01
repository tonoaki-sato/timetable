import { showToast } from '../utils/ui.js';

const LOADING_BUTTON_CLASSES = ['pointer-events-none', 'opacity-60', 'cursor-wait'];

/**
 * ダウンロード中のスピナー SVG 要素を生成（Strict CSP 準拠）
 *
 * @returns {SVGSVGElement}
 */
function createSpinnerSvg() {
    const svgNS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('class', 'animate-spin h-3.5 w-3.5 shrink-0');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('aria-hidden', 'true');

    const circle = document.createElementNS(svgNS, 'circle');
    circle.setAttribute('class', 'opacity-25');
    circle.setAttribute('cx', '12');
    circle.setAttribute('cy', '12');
    circle.setAttribute('r', '10');
    circle.setAttribute('stroke', 'currentColor');
    circle.setAttribute('stroke-width', '4');

    const path = document.createElementNS(svgNS, 'path');
    path.setAttribute('class', 'opacity-75');
    path.setAttribute('fill', 'currentColor');
    path.setAttribute('d', 'M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z');

    svg.appendChild(circle);
    svg.appendChild(path);

    return svg;
}

/**
 * Content-Disposition ヘッダーからダウンロードファイル名を抽出
 *
 * @param {string|null} headerValue
 * @param {string} fallbackFilename
 * @returns {string}
 */
function extractFilename(headerValue, fallbackFilename) {
    if (!headerValue) {
        return fallbackFilename;
    }

    const utf8Match = headerValue.match(/filename\*\s*=\s*UTF-8''([^;]+)/i);
    if (utf8Match && utf8Match[1]) {
        const raw = utf8Match[1].trim().replace(/^["']|["']$/g, '');
        try {
            const decoded = decodeURIComponent(raw);
            if (decoded !== '') {
                return decoded;
            }
        } catch {
            // 無効なパーセントエンコード時は次の形式へフォールバック
        }
    }

    const quotedMatch = headerValue.match(/filename\s*=\s*"([^"]+)"/i);
    if (quotedMatch && quotedMatch[1]) {
        return quotedMatch[1];
    }

    const plainMatch = headerValue.match(/filename\s*=\s*([^;]+)/i);
    if (plainMatch && plainMatch[1]) {
        const trimmed = plainMatch[1].trim().replace(/^["']|["']$/g, '');
        if (trimmed !== '') {
            return trimmed;
        }
    }

    return fallbackFilename;
}

/**
 * PDF 非同期ダウンロードと「ダウンロード中」進捗表示の初期化
 */
export function initPdfDownload() {
    const buttons = Array.from(document.querySelectorAll('[data-pdf-download="1"]'));
    if (buttons.length === 0) {
        return;
    }

    const statusBanner = document.getElementById('breakdown-pdf-download-status');
    const statusTitle = document.getElementById('breakdown-pdf-download-status-title');
    let isDownloading = false;

    for (const btn of buttons) {
        btn.addEventListener('click', async (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
                return;
            }

            event.preventDefault();

            if (isDownloading) {
                return;
            }

            const url = btn.getAttribute('href');
            if (!url) {
                return;
            }

            const downloadLabel = btn.dataset.downloadLabel || 'PDF';
            const loadingLabel = btn.dataset.loadingLabel || 'ダウンロード中...';
            const fallbackFilename = btn.dataset.defaultFilename || 'download.pdf';
            const originalNodes = Array.from(btn.childNodes).map((node) => node.cloneNode(true));

            isDownloading = true;

            const loadingText = document.createElement('span');
            loadingText.textContent = loadingLabel;
            btn.replaceChildren(createSpinnerSvg(), loadingText);
            btn.classList.add(...LOADING_BUTTON_CLASSES);
            btn.setAttribute('aria-busy', 'true');
            btn.setAttribute('aria-disabled', 'true');

            if (statusTitle) {
                statusTitle.textContent = `${downloadLabel}を作成・ダウンロード中です...`;
            }
            if (statusBanner) {
                statusBanner.classList.remove('hidden');
            }

            try {
                const response = await fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/pdf',
                    },
                });

                if (!response.ok) {
                    if (response.status === 401 || response.status === 419) {
                        throw new Error('セッションの有効期限が切れました。ページを再読み込みしてください。');
                    }
                    if (response.status === 403) {
                        throw new Error(`${downloadLabel}をダウンロードする権限がありません。`);
                    }
                    throw new Error(`${downloadLabel}の生成に失敗しました (HTTP ${response.status})。`);
                }

                const contentType = response.headers.get('Content-Type') || '';
                if (!contentType.toLowerCase().includes('application/pdf')) {
                    throw new Error(`${downloadLabel}のダウンロードに失敗しました。ページを再読み込みして再度お試しください。`);
                }

                const blob = await response.blob();
                const filename = extractFilename(response.headers.get('Content-Disposition'), fallbackFilename);
                const blobUrl = URL.createObjectURL(blob);

                const tempLink = document.createElement('a');
                tempLink.href = blobUrl;
                tempLink.download = filename;
                tempLink.className = 'hidden';
                document.body.appendChild(tempLink);
                tempLink.click();
                tempLink.remove();

                setTimeout(() => URL.revokeObjectURL(blobUrl), 10000);
                showToast(`${downloadLabel}のダウンロードを開始しました。`, 'success');
            } catch (error) {
                const message = error instanceof Error && error.message
                    ? error.message
                    : `${downloadLabel}のダウンロード中にエラーが発生しました。`;
                showToast(message, 'error', 5000);
            } finally {
                btn.replaceChildren(...originalNodes);
                btn.classList.remove(...LOADING_BUTTON_CLASSES);
                btn.removeAttribute('aria-busy');
                btn.removeAttribute('aria-disabled');
                if (statusBanner) {
                    statusBanner.classList.add('hidden');
                }
                isDownloading = false;
            }
        });
    }
}
