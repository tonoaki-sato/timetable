<?php

namespace App\Services\VisitorMap;

use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Services\SiteBaseMap\SvgBaseMapSanitizer;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class VisitorMapAssetStorage
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
        protected SvgBaseMapSanitizer $sanitizer,
    ) {}

    /**
     * アップロードされたベースマップ（SVGサニタイズ / PNG / JPEG）を public/maps/visitor/custom へ保管
     *
     * @return array{path: string, mime: string, viewbox: ?string}
     */
    public function storeBaseMapAsset(UploadedFile $file, string $prefix = 'map'): array
    {
        $targetDir = public_path('maps/visitor/custom');
        File::ensureDirectoryExists($targetDir, 0777, true);

        $ext = strtolower((string) $file->getClientOriginalExtension());
        $mime = (string) ($file->getMimeType() ?: '');

        if ($ext === 'svg' || str_contains($mime, 'svg')) {
            $rawContent = (string) File::get($file->getRealPath());
            $sanitized = $this->sanitizer->sanitizeAndExtract($rawContent);
            $filename = $prefix.'_'.time().'_'.Str::lower(Str::random(8)).'.svg';
            $fullPath = $targetDir.'/'.$filename;
            File::put($fullPath, $sanitized['xml']);
            @chmod($fullPath, 0666);

            return [
                'path' => 'maps/visitor/custom/'.$filename,
                'mime' => 'image/svg+xml',
                'viewbox' => $sanitized['viewbox'],
            ];
        }

        $allowedExts = ['png', 'jpg', 'jpeg'];
        if (! in_array($ext, $allowedExts, true)) {
            throw new DomainException('SVG / PNG / JPEG 形式の画像ファイルを指定してください。');
        }

        $safeExt = $ext === 'jpeg' ? 'jpg' : $ext;
        $filename = $prefix.'_'.time().'_'.Str::lower(Str::random(8)).'.'.$safeExt;
        $file->move($targetDir, $filename);
        @chmod($targetDir.'/'.$filename, 0666);

        return [
            'path' => 'maps/visitor/custom/'.$filename,
            'mime' => $safeExt === 'png' ? 'image/png' : 'image/jpeg',
            'viewbox' => null,
        ];
    }

    /**
     * 未使用のカスタムアップロード画像のみ安全に削除
     */
    public function deleteCustomAssetIfUnused(?string $relativePath, ?int $ignoreMapId = null): void
    {
        if ($relativePath === null || $relativePath === '' || ! Str::startsWith($relativePath, 'maps/visitor/custom/')) {
            return;
        }

        if (! $this->repository->isAssetPathUsed($relativePath, $ignoreMapId)) {
            $fullPath = public_path($relativePath);
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }
    }
}
