<?php

namespace App\Repositories\Contracts;

use App\Models\Timetable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

interface TimetableRepositoryInterface
{
    /**
     * IDによるタイムテーブル取得
     */
    public function findById(int $id): ?Timetable;

    /**
     * IDによるタイムテーブル取得（存在しない場合は例外）
     */
    public function findOrFail(int $id): Timetable;

    /**
     * デフォルト運行日（準備中・運行中のうち現在日時に最も近い運行日）を取得
     */
    public function findFirstActiveOrEarliest(?Carbon $now = null): ?Timetable;

    /**
     * 運行情報セレクタ用の準備中・運行中タイムテーブル一覧を取得（時系列順）
     *
     * @return Collection<int, Timetable>
     */
    public function getSelectableTimetables(): Collection;

    /**
     * 運行完了（アーカイブ）タイムテーブル一覧を取得（新しい日付順）
     *
     * @return Collection<int, Timetable>
     */
    public function getCompletedTimetables(): Collection;

    /**
     * 全タイムテーブル一覧の取得（日付順）
     *
     * @return Collection<int, Timetable>
     */
    public function getAll(): Collection;

    /**
     * ステータス絞り込み付き一覧取得
     *
     * @return Collection<int, Timetable>
     */
    public function getFiltered(?string $status = null): Collection;

    /**
     * 指定日付の最も早いタイムテーブルを取得
     */
    public function findEarliestForDate(string $dateStr): ?Timetable;

    /**
     * IDによる取得（作成者・開催回次付き）
     */
    public function findWithDetails(int $id): ?Timetable;

    /**
     * 新規作成
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Timetable;

    /**
     * 更新
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Timetable $timetable, array $attributes): bool;

    /**
     * 指定日以降で開催回次または対象日に一致する運行日程一覧を取得
     *
     * @param  array<int, int>  $editionIds
     * @param  array<int, string>  $targetDates
     * @return Collection<int, Timetable>
     */
    public function getUpcomingForEditionsOrDates(string $fromDate, array $editionIds, array $targetDates): Collection;

    /**
     * 所属開催回次における開催日番号（1=1日目, 2=2日目）を解決
     */
    public function getEditionDayNumber(Timetable $timetable): ?int;

    /**
     * 削除
     */
    public function delete(Timetable $timetable): bool;
}
