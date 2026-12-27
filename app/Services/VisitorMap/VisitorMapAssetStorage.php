<?php

namespace App\Services\VisitorMap;

use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use App\Services\SiteBaseMap\SvgBaseMapSanitizer;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VisitorMapAssetStorage
{
    public const string PRIVATE_DISK = 'local';

    public const string CUSTOM_DIR = 'maps/visitor/custom';

    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
        protected SvgBaseMapSanitizer $sanitizer,
    ) {}

    /**
     * アップロードされたベースマップ（SVGサニタイズ / PNG / JPEG）を非公開ストレージへ保管
     *
     * @return array{path: string, mime: string, viewbox: ?string}
     */
    public function storeBaseMapAsset(UploadedFile $file, string $prefix = 'map'): array
    {
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $mime = (string) ($file->getMimeType() ?: '');

        if ($ext === 'svg' || str_contains($mime, 'svg')) {
            $rawContent = (string) File::get($file->getRealPath());
            $sanitized = $this->sanitizer->sanitizeAndExtract($rawContent);
            $filename = $prefix.'_'.time().'_'.Str::lower(Str::random(8)).'.svg';
            $relativePath = self::CUSTOM_DIR.'/'.$filename;
            Storage::disk(self::PRIVATE_DISK)->put($relativePath, $sanitized['xml']);

            return [
                'path' => $relativePath,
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
        $relativePath = self::CUSTOM_DIR.'/'.$filename;
        Storage::disk(self::PRIVATE_DISK)->putFileAs(self::CUSTOM_DIR, $file, $filename);

        return [
            'path' => $relativePath,
            'mime' => $safeExt === 'png' ? 'image/png' : 'image/jpeg',
            'viewbox' => null,
        ];
    }

    /**
     * 相対パスを検証し、実ファイル絶対パスを安全に解決
     */
    public function resolveFullPath(string $relativePath): ?string
    {
        if ($relativePath === ''
            || str_starts_with($relativePath, '/')
            || str_contains($relativePath, '..')
            || str_contains($relativePath, '\\')
            || str_contains($relativePath, "\0")
            || ! Str::startsWith($relativePath, 'maps/visitor/')
        ) {
            return null;
        }

        if (Str::startsWith($relativePath, self::CUSTOM_DIR.'/')) {
            $disk = Storage::disk(self::PRIVATE_DISK);
            $customRoot = realpath($disk->path(self::CUSTOM_DIR));
            $targetReal = realpath($disk->path($relativePath));

            if ($customRoot === false
                || $targetReal === false
                || ! str_starts_with($targetReal, $customRoot.DIRECTORY_SEPARATOR)
                || ! is_file($targetReal)
            ) {
                return null;
            }

            return $targetReal;
        }

        $visitorRoot = realpath(public_path('maps/visitor'));
        $targetReal = realpath(public_path($relativePath));

        if ($visitorRoot === false
            || $targetReal === false
            || ! str_starts_with($targetReal, $visitorRoot.DIRECTORY_SEPARATOR)
            || ! is_file($targetReal)
        ) {
            return null;
        }

        return $targetReal;
    }

    /**
     * 未使用のカスタムアップロード画像のみ安全に削除
     */
    public function deleteCustomAssetIfUnused(?string $relativePath, ?int $ignoreMapId = null): void
    {
        if ($relativePath === null || $relativePath === '' || ! Str::startsWith($relativePath, self::CUSTOM_DIR.'/')) {
            return;
        }

        if (! $this->repository->isAssetPathUsed($relativePath, $ignoreMapId)) {
            $disk = Storage::disk(self::PRIVATE_DISK);
            if ($disk->exists($relativePath)) {
                $disk->delete($relativePath);
            }
        }
    }
}
