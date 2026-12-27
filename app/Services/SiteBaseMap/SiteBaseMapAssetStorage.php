<?php

namespace App\Services\SiteBaseMap;

use App\Repositories\Contracts\SiteBaseMapRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteBaseMapAssetStorage
{
    public const string PRIVATE_DISK = 'local';

    public const string CUSTOM_DIR = 'maps/custom';

    public function __construct(
        protected SiteBaseMapRepositoryInterface $repository,
        protected SvgBaseMapSanitizer $sanitizer,
    ) {}

    /**
     * アップロードされたSVGをサニタイズし、viewBoxを抽出して非公開ストレージに保存
     *
     * @return array{path: string, viewbox: string}
     */
    public function storeSanitizedSvg(UploadedFile $file): array
    {
        $rawContent = (string) File::get($file->getRealPath());
        $result = $this->sanitizer->sanitizeAndExtract($rawContent);

        $filename = 'base_map_'.time().'_'.Str::lower(Str::random(8)).'.svg';
        $relativePath = self::CUSTOM_DIR.'/'.$filename;

        Storage::disk(self::PRIVATE_DISK)->put($relativePath, $result['xml']);

        return [
            'path' => $relativePath,
            'viewbox' => $result['viewbox'],
        ];
    }

    /**
     * アップロードされたPDF原本ファイルを非公開ストレージに保存
     */
    public function storePdf(UploadedFile $file): string
    {
        $filename = 'base_map_'.time().'_'.Str::lower(Str::random(8)).'.pdf';
        $relativePath = self::CUSTOM_DIR.'/'.$filename;

        Storage::disk(self::PRIVATE_DISK)->putFileAs(self::CUSTOM_DIR, $file, $filename);

        return $relativePath;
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
            || ! Str::startsWith($relativePath, 'maps/')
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

        $mapsRoot = realpath(public_path('maps'));
        $targetReal = realpath(public_path($relativePath));

        if ($mapsRoot === false
            || $targetReal === false
            || ! str_starts_with($targetReal, $mapsRoot.DIRECTORY_SEPARATOR)
            || ! is_file($targetReal)
        ) {
            return null;
        }

        return $targetReal;
    }

    /**
     * カスタムアップロードファイルのみ安全に物理削除（プリセット資産および他レコード参照中は保護）
     */
    public function deleteCustomAssetIfUnused(string $relativePath): void
    {
        if (! Str::startsWith($relativePath, self::CUSTOM_DIR.'/')) {
            return;
        }

        if (! $this->repository->isAssetPathUsed($relativePath)) {
            $disk = Storage::disk(self::PRIVATE_DISK);
            if ($disk->exists($relativePath)) {
                $disk->delete($relativePath);
            }
        }
    }

    /**
     * プリセット（public/maps 配下）およびカスタム（非公開ストレージ配下）の既存SVG/PDF一覧を取得
     *
     * @return array<int, string>
     */
    public function scanMapAssetPaths(string $extension): array
    {
        $extLower = strtolower($extension);
        $paths = [];

        $mapsRoot = public_path('maps');
        if (File::isDirectory($mapsRoot)) {
            foreach (File::allFiles($mapsRoot) as $file) {
                $relativeToMaps = str_replace('\\', '/', $file->getRelativePathname());
                if (Str::startsWith($relativeToMaps, ['icons/', 'visitor/', 'custom/'])) {
                    continue;
                }
                if (strtolower($file->getExtension()) !== $extLower) {
                    continue;
                }
                $paths[] = 'maps/'.$relativeToMaps;
            }
        }

        $disk = Storage::disk(self::PRIVATE_DISK);
        foreach ($disk->files(self::CUSTOM_DIR) as $relativePath) {
            if (strtolower(pathinfo($relativePath, PATHINFO_EXTENSION)) !== $extLower) {
                continue;
            }
            $paths[] = $relativePath;
        }

        $paths = array_values(array_unique($paths));
        sort($paths);

        return $paths;
    }
}
