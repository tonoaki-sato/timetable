<?php

namespace App\Services;

use App\DTOs\WorkspaceContextDTO;
use App\Models\FestivalEdition;

class WorkspaceRedirectResolver
{
    /**
     * @var array<int, string>
     */
    private const array EDITION_SCOPED_PATHS = [
        '/pdf-reports',
        '/assignments',
        '/booth-facility-masters',
        '/site-maps',
        '/visitor-maps',
        '/goza/applications',
        '/goza/applications/import',
        '/goza/roster',
        '/goza/checkin',
        '/goza/incidents',
        '/goza/settlement',
        '/equipments/rentals',
        '/equipments/requirements',
    ];

    /**
     * コンテキスト切替後の安全なリダイレクト先URLおよび案内メッセージを解決
     *
     * @return array{url: string, notice: ?string}
     */
    public function resolveSwitchRedirect(
        ?string $currentUrl,
        WorkspaceContextDTO $context,
        string $changedField = 'timetable',
    ): array {
        $fallback = ['url' => route('dashboard'), 'notice' => null];
        if (! is_string($currentUrl) || trim($currentUrl) === '') {
            return $fallback;
        }

        $parsed = parse_url($currentUrl);
        if (! is_array($parsed)) {
            return $fallback;
        }

        // オープンリダイレクト防止: 同一ホストまたは相対パスのみ許可
        if (isset($parsed['host'])) {
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            $requestHost = request()->getHost();
            if ($parsed['host'] !== $requestHost && $parsed['host'] !== $appHost) {
                return $fallback;
            }
        }

        $path = $parsed['path'] ?? '/dashboard';
        if (! str_starts_with($path, '/')) {
            return $fallback;
        }

        $queryParams = [];
        if (! empty($parsed['query'])) {
            parse_str($parsed['query'], $queryParams);
        }

        $selectedTimetableId = $context->timetable?->id;
        $selectedEditionId = $context->edition?->id;

        if ($changedField === 'timetable' || $changedField === 'edition') {
            if (preg_match('#^/timetables/\d+(/.*)?$#', $path, $matches) === 1) {
                if ($selectedTimetableId !== null) {
                    $suffix = $matches[1] ?? '';

                    return [
                        'url' => '/timetables/'.$selectedTimetableId.$suffix
                            .($queryParams !== [] ? '?'.http_build_query($queryParams) : ''),
                        'notice' => null,
                    ];
                }

                return [
                    'url' => route('timetables.index'),
                    'notice' => $this->buildNoTimetableNotice($context->edition),
                ];
            }

            if ($path === '/timetable') {
                if ($selectedTimetableId !== null) {
                    $queryParams['timetable_id'] = $selectedTimetableId;

                    return [
                        'url' => '/timetable?'.http_build_query($queryParams),
                        'notice' => null,
                    ];
                }

                return [
                    'url' => route('timetables.index'),
                    'notice' => $this->buildNoTimetableNotice($context->edition),
                ];
            }

            if (preg_match('#^/site-maps/\d+/editor$#', $path) === 1) {
                return [
                    'url' => route('site-maps.index', $selectedEditionId !== null ? ['festival_edition_id' => $selectedEditionId] : []),
                    'notice' => null,
                ];
            }

            if (preg_match('#^/visitor-maps/\d+/(editor|preview)$#', $path) === 1) {
                return [
                    'url' => route('visitor-maps.index', $selectedEditionId !== null ? ['festival_edition_id' => $selectedEditionId] : []),
                    'notice' => null,
                ];
            }

            if ($selectedEditionId !== null && in_array($path, self::EDITION_SCOPED_PATHS, true)) {
                unset($queryParams['page']);
                $queryParams['festival_edition_id'] = $selectedEditionId;

                return [
                    'url' => $path.'?'.http_build_query($queryParams),
                    'notice' => null,
                ];
            }
        }

        return [
            'url' => $path.($queryParams !== [] ? '?'.http_build_query($queryParams) : ''),
            'notice' => null,
        ];
    }

    protected function buildNoTimetableNotice(?FestivalEdition $edition): string
    {
        $editionLabel = $edition?->name ?? '選択した開催回次';

        return "「{$editionLabel}」にはまだ運行日程が登録されていません。運行日程を登録してください。";
    }
}
