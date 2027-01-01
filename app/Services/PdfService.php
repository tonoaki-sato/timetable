<?php

namespace App\Services;

use DOMDocument;
use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\Frame\FrameTree;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\HeaderUtils;

class PdfService
{
    /**
     * 日本語フォントのローカルファイルパスを取得
     */
    public function getJapaneseFontPath(): string
    {
        $storageFont = storage_path('fonts/DroidSansFallbackFull.ttf');
        if (file_exists($storageFont)) {
            return $storageFont;
        }

        $resourceFont = resource_path('fonts/DroidSansFallbackFull.ttf');
        if (file_exists($resourceFont)) {
            return $resourceFont;
        }

        return '/usr/share/fonts/google-droid-sans-fonts/DroidSansFallbackFull.ttf';
    }

    /**
     * フォントディレクトリを確保してパスを返す
     */
    protected function ensureFontDirectory(): string
    {
        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            mkdir($fontDir, 0755, true);
        }

        return $fontDir;
    }

    /**
     * 共通の Dompdf Options インスタンスを構築
     */
    protected function buildDompdfOptions(string $fontDir): Options
    {
        return new Options([
            'isHtml5ParserEnabled' => true,
            'isJavascriptEnabled' => false,
            'isRemoteEnabled' => true,
            'enable_font_subsetting' => true,
            'defaultFont' => 'JapaneseFont',
            'chroot' => base_path(),
            'font_dir' => $fontDir,
            'font_cache' => $fontDir,
            'temp_dir' => sys_get_temp_dir(),
        ]);
    }

    /**
     * Blade ビューをレンダリングし、Dompdf 非対応の 4 バイト UTF-8 文字を除去する
     *
     * @param  array<string, mixed>  $data
     */
    protected function renderSanitizedHtml(string $viewPath, array $data): string
    {
        $data['japaneseFontPath'] = $this->getJapaneseFontPath();
        $html = view($viewPath, $data)->render();

        // 4バイトUTF-8絵文字・異体字セレクタ等はDompdf/php-font-libでサロゲートペア化され文字化けの原因となるため安全に除去
        return preg_replace('/[\x{10000}-\x{10FFFF}\x{FE00}-\x{FE0F}]/u', '', $html) ?? $html;
    }

    /**
     * 描画済み DOMDocument / FrameTree の循環参照を解放する（CSS・Canvas は保持）
     */
    protected function disposeDomTree(Dompdf $dompdf): void
    {
        $tree = $dompdf->getTree();
        $root = $tree->get_root();
        if ($root !== null) {
            $root->dispose(true);
        }

        $dompdf->setTree(new FrameTree(new DOMDocument));
        $dompdf->setDom(new DOMDocument);
        gc_collect_cycles();
    }

    /**
     * PDF バイナリ用の HTTP レスポンスを構築
     */
    protected function buildPdfResponse(string $binary, string $filename, bool $inline = false): Response
    {
        $cleanFilename = basename(str_replace(["\r", "\n"], '', $filename));
        $asciiBase = Str::ascii($cleanFilename);
        $fallbackFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $asciiBase) ?: 'document.pdf';
        if ($fallbackFilename === '.' || $fallbackFilename === '..') {
            $fallbackFilename = 'document.pdf';
        }

        $disposition = HeaderUtils::makeDisposition(
            $inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
            $cleanFilename,
            $fallbackFilename,
        );

        return new Response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition,
        ]);
    }

    /**
     * レンダリング済みDompdfインスタンスを取得（コールバックによるレイアウト計測用途）
     *
     * @param  array<string, mixed>  $data
     * @param  'portrait'|'landscape'  $orientation
     * @param  array<int, array{event: string, f: callable}>  $callbacks
     */
    public function renderDompdf(
        string $viewPath,
        array $data,
        string $orientation = 'portrait',
        array $callbacks = []
    ): Dompdf {
        $options = $this->buildDompdfOptions($this->ensureFontDirectory());
        $html = $this->renderSanitizedHtml($viewPath, $data);

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('a4', $orientation);
        if ($callbacks !== []) {
            $dompdf->setCallbacks($callbacks);
        }
        $dompdf->loadHtml($html);
        unset($html);
        $dompdf->render();

        return $dompdf;
    }

    /**
     * 複数ページを 1 ページずつ共有 CPDF キャンバスへ逐次描画し、ピークメモリを抑制する
     *
     * @param  list<array<string, mixed>>  $pageDataList
     * @param  'portrait'|'landscape'  $orientation
     * @param  array<int, array{event: string, f: callable}>  $callbacks
     */
    public function renderPagesDompdf(
        string $viewPath,
        array $pageDataList,
        string $orientation = 'portrait',
        array $callbacks = []
    ): Dompdf {
        if ($pageDataList === []) {
            throw new InvalidArgumentException('レンダリング対象のページデータが空です。');
        }

        $baseOptions = $this->buildDompdfOptions($this->ensureFontDirectory());
        /** @var Canvas|null $sharedCanvas */
        $sharedCanvas = null;
        /** @var Dompdf|null $primaryDompdf */
        $primaryDompdf = null;

        foreach (array_values($pageDataList) as $index => $pageData) {
            $html = $this->renderSanitizedHtml($viewPath, $pageData);

            $pageDompdf = new Dompdf(clone $baseOptions);
            $pageDompdf->setPaper('a4', $orientation);

            if ($sharedCanvas !== null) {
                $sharedCanvas->new_page();
                $pageDompdf->setCanvas($sharedCanvas);
                $pageDompdf->getFontMetrics()->setCanvas($sharedCanvas);
            }

            if ($callbacks !== []) {
                $pageDompdf->setCallbacks($callbacks);
            }

            $pageDompdf->loadHtml($html);
            unset($html);
            $pageDompdf->render();

            if ($index === 0) {
                $sharedCanvas = $pageDompdf->getCanvas();
                $primaryDompdf = $pageDompdf;
            }

            $this->disposeDomTree($pageDompdf);
            if ($index > 0) {
                unset($pageDompdf);
            }
        }

        /** @var Dompdf $primaryDompdf */
        return $primaryDompdf;
    }

    /**
     * PDFダウンロード用HTTPレスポンスを生成
     *
     * @param  array<string, mixed>  $data
     * @param  'portrait'|'landscape'  $orientation
     */
    public function download(
        string $viewPath,
        array $data,
        string $filename,
        string $orientation = 'portrait'
    ): Response {
        $dompdf = $this->renderDompdf($viewPath, $data, $orientation);
        $this->disposeDomTree($dompdf);
        $binary = (string) $dompdf->output();
        unset($dompdf);
        gc_collect_cycles();

        return $this->buildPdfResponse($binary, $filename, inline: false);
    }

    /**
     * 複数ページ逐次レンダリングによるPDFダウンロード用HTTPレスポンスを生成
     *
     * @param  list<array<string, mixed>>  $pageDataList
     * @param  'portrait'|'landscape'  $orientation
     */
    public function downloadPages(
        string $viewPath,
        array $pageDataList,
        string $filename,
        string $orientation = 'portrait'
    ): Response {
        $dompdf = $this->renderPagesDompdf($viewPath, $pageDataList, $orientation);
        $binary = (string) $dompdf->output();
        unset($dompdf);
        gc_collect_cycles();

        return $this->buildPdfResponse($binary, $filename, inline: false);
    }

    /**
     * ブラウザインライン表示用HTTPレスポンスを生成
     *
     * @param  array<string, mixed>  $data
     * @param  'portrait'|'landscape'  $orientation
     */
    public function stream(
        string $viewPath,
        array $data,
        string $filename,
        string $orientation = 'portrait'
    ): Response {
        $dompdf = $this->renderDompdf($viewPath, $data, $orientation);
        $this->disposeDomTree($dompdf);
        $binary = (string) $dompdf->output();
        unset($dompdf);
        gc_collect_cycles();

        return $this->buildPdfResponse($binary, $filename, inline: true);
    }
}
