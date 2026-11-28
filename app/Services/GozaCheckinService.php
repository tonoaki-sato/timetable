<?php

namespace App\Services;

use App\Enums\Goza\GozaApplicationStatus;
use App\Enums\Goza\GozaAttendanceStatus;
use App\Enums\Goza\GozaExtinguisherStatus;
use App\Enums\LayoutItemType;
use App\Models\FestivalEdition;
use App\Models\GozaApplication;
use App\Models\GozaDayCheckin;
use App\Models\GozaDayEquipmentHandover;
use App\Models\GozaExtinguisherAllocation;
use App\Models\GozaPricingSetting;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\Timetable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GozaCheckinService
{
    /**
     * 当日ゴミ袋現行単価を取得
     *
     * @return array{bag_45l_price: int, bag_70l_price: int}
     */
    public function getCurrentBagPrices(): array
    {
        $settings = GozaPricingSetting::query()
            ->whereIn('setting_key', ['garbage_bag_45l_price', 'garbage_bag_70l_price'])
            ->pluck('amount', 'setting_key');

        return [
            'bag_45l_price' => (int) ($settings->get('garbage_bag_45l_price') ?? 100),
            'bag_70l_price' => (int) ($settings->get('garbage_bag_70l_price') ?? 150),
        ];
    }

    /**
     * 本陣受付（9:00〜）一覧用データを取得
     *
     * @return array{
     *   rows: array<int, array<string, mixed>>,
     *   bag_prices: array{bag_45l_price: int, bag_70l_price: int},
     *   summary: array<string, int>,
     *   edition_id: ?int
     * }
     */
    public function getReceptionData(Timetable $timetable): array
    {
        $editionId = $timetable->festival_edition_id ?? FestivalEdition::orderedDesc()->value('id');
        $bagPrices = $this->getCurrentBagPrices();

        if (! $editionId) {
            return [
                'rows' => [],
                'bag_prices' => $bagPrices,
                'summary' => $this->emptyReceptionSummary(),
                'edition_id' => null,
            ];
        }

        $mapIds = LayoutMap::query()->where('timetable_id', $timetable->id)->pluck('id');

        $applications = GozaApplication::query()
            ->where('festival_edition_id', $editionId)
            ->where('status', GozaApplicationStatus::Approved->value)
            ->with([
                'vendor',
                'lines',
                'equipments' => function ($q) use ($timetable): void {
                    $q->with([
                        'rentalItem.equipment',
                        'dayHandovers' => fn ($hq) => $hq->where('timetable_id', $timetable->id),
                    ]);
                },
                'dayCheckins.timetable',
                'layoutItems' => function ($lq) use ($mapIds): void {
                    $lq->whereIn('layout_map_id', $mapIds)->with(['area', 'extinguisherAllocation'])->orderBy('code');
                },
            ])
            ->orderBy('application_code')
            ->get();

        $allRows = [];
        $summary = $this->emptyReceptionSummary();
        $summary['approved_count'] = $applications->count();

        foreach ($applications as $app) {
            $todayCheckin = $app->dayCheckins->firstWhere('timetable_id', $timetable->id);
            $otherCheckins = $app->dayCheckins->where('timetable_id', '!=', $timetable->id);

            $paidOther = $otherCheckins->firstWhere('payment_completed', true);
            $permitOther = $otherCheckins->firstWhere('permit_issued', true);
            $bagsOther = $otherCheckins->firstWhere('base_garbage_bags_issued', true);

            $paidToday = (bool) ($todayCheckin?->payment_completed ?? false);
            $paidOtherDay = $paidOther !== null;
            $paidAnywhere = $paidToday || $paidOtherDay;

            $permitToday = (bool) ($todayCheckin?->permit_issued ?? false);
            $permitOtherDay = $permitOther !== null;
            $permitAnywhere = $permitToday || $permitOtherDay;

            $bagsToday = (bool) ($todayCheckin?->base_garbage_bags_issued ?? false);
            $bagsOtherDay = $bagsOther !== null;
            $bagsAnywhere = $bagsToday || $bagsOtherDay;

            $attendanceValue = $todayCheckin?->attendance_status ?? GozaAttendanceStatus::Expected->value;
            $attendanceEnum = GozaAttendanceStatus::tryFrom($attendanceValue) ?? GozaAttendanceStatus::Expected;

            $boothCodes = $app->layoutItems->pluck('code')->filter()->values()->all();
            $primaryCode = $boothCodes[0] ?? '未配置';

            $handovers = [];
            $unreturnedQty = 0;
            $requestedEquipTotal = 0;
            $deliveredEquipTotal = 0;
            $returnedEquipTotal = 0;

            foreach ($app->equipments as $eq) {
                if ((int) $eq->requested_qty <= 0) {
                    continue;
                }
                $handover = $eq->dayHandovers->first();
                $delivered = (int) ($handover?->delivered_qty ?? 0);
                $returned = (int) ($handover?->returned_qty ?? 0);
                $unreturned = max(0, $delivered - $returned);

                $requestedEquipTotal += (int) $eq->requested_qty;
                $deliveredEquipTotal += $delivered;
                $returnedEquipTotal += $returned;
                $unreturnedQty += $unreturned;

                $handovers[] = [
                    'application_equipment_id' => $eq->id,
                    'name' => $eq->rentalItem?->name ?? '備品',
                    'unit_label' => $eq->unit_label ?: ($eq->rentalItem?->unit_label ?? '個'),
                    'requested_qty' => (int) $eq->requested_qty,
                    'delivered_qty' => $delivered,
                    'returned_qty' => $returned,
                    'delivered_at' => $handover?->delivered_at?->format('H:i'),
                    'returned_at' => $handover?->returned_at?->format('H:i'),
                    'condition_notes' => $handover?->condition_notes ?? '',
                ];
            }

            if ($attendanceEnum === GozaAttendanceStatus::CheckedIn) {
                $summary['checked_in_count']++;
            } elseif ($attendanceEnum->isAbsent()) {
                $summary['absent_count']++;
            } else {
                $summary['expected_count']++;
            }

            if (! $paidAnywhere && ! $attendanceEnum->isAbsent()) {
                $summary['unpaid_attending_count']++;
            } elseif (! $paidAnywhere) {
                $summary['unpaid_total_count']++;
            }
            if (! $paidAnywhere) {
                $summary['unpaid_all_count']++;
            }

            $summary['collected_today_amount'] += (int) ($todayCheckin?->collected_amount ?? 0);
            $summary['extra_bag_sales_today_amount'] += (int) ($todayCheckin?->extra_bag_sales_amount ?? 0);
            if ($unreturnedQty > 0) {
                $summary['unreturned_apps_count']++;
            }

            $allRows[] = [
                'application' => $app,
                'checkin' => $todayCheckin,
                'primary_code' => $primaryCode,
                'booth_codes' => $boothCodes,
                'attendance_status' => $attendanceValue,
                'attendance_enum' => $attendanceEnum,
                'paid_today' => $paidToday,
                'paid_other_day' => $paidOtherDay,
                'paid_other_day_label' => $paidOther?->timetable?->name ?? '他日程',
                'paid_anywhere' => $paidAnywhere,
                'due_amount_today' => $paidOtherDay ? 0 : (int) $app->total_fee,
                'permit_today' => $permitToday,
                'permit_other_day' => $permitOtherDay,
                'permit_other_day_label' => $permitOther?->timetable?->name ?? '他日程',
                'permit_anywhere' => $permitAnywhere,
                'bags_today' => $bagsToday,
                'bags_other_day' => $bagsOtherDay,
                'bags_other_day_label' => $bagsOther?->timetable?->name ?? '他日程',
                'bags_anywhere' => $bagsAnywhere,
                'handovers' => $handovers,
                'requested_equip_total' => $requestedEquipTotal,
                'delivered_equip_total' => $deliveredEquipTotal,
                'returned_equip_total' => $returnedEquipTotal,
                'unreturned_qty' => $unreturnedQty,
            ];
        }

        // ブースコード順 -> 申込番号順に並べる
        usort($allRows, function (array $a, array $b): int {
            $codeA = $a['primary_code'] === '未配置' ? 'ZZZZ' : $a['primary_code'];
            $codeB = $b['primary_code'] === '未配置' ? 'ZZZZ' : $b['primary_code'];

            return strcmp($codeA, $codeB)
                ?: strcmp($a['application']->application_code, $b['application']->application_code);
        });

        return [
            'rows' => $allRows,
            'bag_prices' => $bagPrices,
            'summary' => $summary,
            'edition_id' => $editionId,
        ];
    }

    /**
     * 本陣受付の更新後JSONペイロード（単一店舗＋当日KPIサマリー）を構築
     *
     * @return array{row: array<string, mixed>, summary: array<string, int>}
     */
    public function buildReceptionJsonPayload(Timetable $timetable, GozaApplication $application): array
    {
        $data = $this->getReceptionData($timetable);
        $matchedRow = collect($data['rows'])->first(
            static fn (array $row): bool => $row['application']->id === $application->id
        );

        return [
            'row' => $matchedRow ? $this->formatReceptionRowPayload($matchedRow) : [],
            'summary' => $data['summary'],
        ];
    }

    /**
     * 1店舗分の受付行データをJSONレスポンス用に整形
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function formatReceptionRowPayload(array $row): array
    {
        /** @var GozaApplication $app */
        $app = $row['application'];
        /** @var GozaDayCheckin|null $ci */
        $ci = $row['checkin'];
        /** @var GozaAttendanceStatus $attEnum */
        $attEnum = $row['attendance_enum'];

        return [
            'application_id' => $app->id,
            'application_code' => $app->application_code,
            'vendor_name' => $app->vendor?->name ?? '(名称未設定)',
            'items_summary' => $app->items_summary ?? '',
            'booth_codes' => $row['booth_codes'],
            'total_fee' => (int) $app->total_fee,
            'due_amount_today' => (int) $row['due_amount_today'],
            'attendance_status' => $row['attendance_status'],
            'attendance_label' => $attEnum->label(),
            'attendance_badge_classes' => $attEnum->badgeClasses(),
            'is_absent' => $attEnum->isAbsent(),
            'checked_in_at' => $ci?->checked_in_at?->format('H:i'),
            'paid_today' => (bool) $row['paid_today'],
            'paid_other_day' => (bool) $row['paid_other_day'],
            'paid_other_day_label' => (string) $row['paid_other_day_label'],
            'paid_anywhere' => (bool) $row['paid_anywhere'],
            'collected_amount' => (int) ($ci?->collected_amount ?? 0),
            'permit_today' => (bool) $row['permit_today'],
            'permit_other_day' => (bool) $row['permit_other_day'],
            'permit_other_day_label' => (string) $row['permit_other_day_label'],
            'permit_anywhere' => (bool) $row['permit_anywhere'],
            'bags_today' => (bool) $row['bags_today'],
            'bags_other_day' => (bool) $row['bags_other_day'],
            'bags_other_day_label' => (string) $row['bags_other_day_label'],
            'bags_anywhere' => (bool) $row['bags_anywhere'],
            'extra_bag_45l_qty' => (int) ($ci?->extra_bag_45l_qty ?? 0),
            'extra_bag_70l_qty' => (int) ($ci?->extra_bag_70l_qty ?? 0),
            'extra_bag_sales_amount' => (int) ($ci?->extra_bag_sales_amount ?? 0),
            'notes' => (string) ($ci?->notes ?? ''),
            'handovers' => $row['handovers'],
            'requested_equip_total' => (int) $row['requested_equip_total'],
            'delivered_equip_total' => (int) $row['delivered_equip_total'],
            'returned_equip_total' => (int) $row['returned_equip_total'],
            'unreturned_qty' => (int) $row['unreturned_qty'],
        ];
    }

    /**
     * 本陣受付・現金集金・許可証＆ゴミ袋支給・追加ゴミ袋販売を記録（同一申込の日程横断二重防止あり）
     *
     * @param  array<string, mixed>  $data
     */
    public function recordReception(Timetable $timetable, GozaApplication $application, array $data): GozaDayCheckin
    {
        return DB::transaction(function () use ($timetable, $application, $data): GozaDayCheckin {
            $existingToday = GozaDayCheckin::query()
                ->where('goza_application_id', $application->id)
                ->where('timetable_id', $timetable->id)
                ->first();

            $otherDays = GozaDayCheckin::query()
                ->where('goza_application_id', $application->id)
                ->where('timetable_id', '!=', $timetable->id)
                ->get();

            $paidElsewhere = $otherDays->contains(fn (GozaDayCheckin $c): bool => (bool) $c->payment_completed);
            $permitElsewhere = $otherDays->contains(fn (GozaDayCheckin $c): bool => (bool) $c->permit_issued);
            $bagsElsewhere = $otherDays->contains(fn (GozaDayCheckin $c): bool => (bool) $c->base_garbage_bags_issued);

            $attendanceStatus = (string) ($data['attendance_status'] ?? GozaAttendanceStatus::Expected->value);

            // 他日程で集金済みなら本日は0円・false固定（二重請求防止）
            $paymentCompleted = $paidElsewhere ? false : (bool) ($data['payment_completed'] ?? false);
            $collectedAmount = 0;
            if ($paymentCompleted) {
                $collectedAmount = isset($data['collected_amount']) && $data['collected_amount'] !== ''
                    ? max(0, (int) $data['collected_amount'])
                    : (int) $application->total_fee;
            }

            $permitIssued = $permitElsewhere ? false : (bool) ($data['permit_issued'] ?? false);
            $baseBagsIssued = $bagsElsewhere ? false : (bool) ($data['base_garbage_bags_issued'] ?? false);

            $bagPrices = $this->getCurrentBagPrices();
            $extra45Qty = max(0, (int) ($data['extra_bag_45l_qty'] ?? 0));
            $extra70Qty = max(0, (int) ($data['extra_bag_70l_qty'] ?? 0));

            // 既販売分がある場合は既存スナップショット単価を優先（数量変更時は現行単価を適用）
            $price45 = $existingToday && $existingToday->extra_bag_45l_qty === $extra45Qty && $existingToday->extra_bag_45l_unit_price > 0
                ? (int) $existingToday->extra_bag_45l_unit_price
                : $bagPrices['bag_45l_price'];
            $price70 = $existingToday && $existingToday->extra_bag_70l_qty === $extra70Qty && $existingToday->extra_bag_70l_unit_price > 0
                ? (int) $existingToday->extra_bag_70l_unit_price
                : $bagPrices['bag_70l_price'];

            $bagSales = ($extra45Qty * $price45) + ($extra70Qty * $price70);

            $checkedInAt = $existingToday?->checked_in_at;
            if ($attendanceStatus === GozaAttendanceStatus::CheckedIn->value && $checkedInAt === null) {
                $checkedInAt = now();
            }

            // 注意: goza_applications.status (approved) は当日キャンセルでも変更しない（2日目参加可能にするため）
            return GozaDayCheckin::updateOrCreate(
                [
                    'goza_application_id' => $application->id,
                    'timetable_id' => $timetable->id,
                ],
                [
                    'attendance_status' => $attendanceStatus,
                    'checked_in_at' => $checkedInAt,
                    'payment_completed' => $paymentCompleted,
                    'collected_amount' => $collectedAmount,
                    'permit_issued' => $permitIssued,
                    'base_garbage_bags_issued' => $baseBagsIssued,
                    'extra_bag_45l_qty' => $extra45Qty,
                    'extra_bag_45l_unit_price' => $price45,
                    'extra_bag_70l_qty' => $extra70Qty,
                    'extra_bag_70l_unit_price' => $price70,
                    'extra_bag_sales_amount' => $bagSales,
                    'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null,
                ]
            );
        });
    }

    /**
     * 日別の貸出備品引渡・返却を記録（1日目返却 → 2日目再貸出対応）
     *
     * @param  array<int, array{goza_application_equipment_id: int, delivered_qty: int, returned_qty: int, condition_notes?: ?string}>  $items
     */
    public function recordEquipmentHandovers(Timetable $timetable, GozaApplication $application, array $items): void
    {
        $validEquipIds = $application->equipments()->pluck('id')->all();

        DB::transaction(function () use ($timetable, $validEquipIds, $items): void {
            foreach ($items as $row) {
                $appEquipId = (int) ($row['goza_application_equipment_id'] ?? 0);
                if (! in_array($appEquipId, $validEquipIds, true)) {
                    continue;
                }

                $deliveredQty = max(0, (int) ($row['delivered_qty'] ?? 0));
                $returnedQty = max(0, (int) ($row['returned_qty'] ?? 0));
                $existing = GozaDayEquipmentHandover::query()
                    ->where('goza_application_equipment_id', $appEquipId)
                    ->where('timetable_id', $timetable->id)
                    ->first();

                $deliveredAt = $deliveredQty > 0 ? ($existing?->delivered_at ?? now()) : null;
                $returnedAt = ($deliveredQty > 0 && $returnedQty >= $deliveredQty)
                    ? ($existing?->returned_at ?? now())
                    : ($returnedQty > 0 ? ($existing?->returned_at ?? now()) : null);

                GozaDayEquipmentHandover::updateOrCreate(
                    [
                        'goza_application_equipment_id' => $appEquipId,
                        'timetable_id' => $timetable->id,
                    ],
                    [
                        'delivered_qty' => $deliveredQty,
                        'delivered_at' => $deliveredAt,
                        'returned_qty' => $returnedQty,
                        'returned_at' => $returnedAt,
                        'condition_notes' => isset($row['condition_notes']) && trim((string) $row['condition_notes']) !== ''
                            ? trim((string) $row['condition_notes'])
                            : null,
                    ]
                );
            }
        });
    }

    /**
     * 設営確認（10:00〜11:00）および消火器ブース持参配布・回収（17:00〜）巡回用データを取得
     *
     * @return array{
     *   patrol_booths: array<int, array<string, mixed>>,
     *   extinguisher_tasks: array<int, array<string, mixed>>,
     *   summary: array<string, int>
     * }
     */
    public function getSetupPatrolData(Timetable $timetable): array
    {
        $mapIds = LayoutMap::query()->where('timetable_id', $timetable->id)->pluck('id');

        $boothItems = $mapIds->isEmpty()
            ? collect()
            : LayoutItem::query()
                ->whereIn('layout_map_id', $mapIds)
                ->where('item_type', LayoutItemType::Booth->value)
                ->with(['area', 'vendor', 'gozaApplication', 'extinguisherAllocation'])
                ->orderBy('code')
                ->get();

        $appIds = $boothItems->pluck('goza_application_id')->filter()->unique()->values()->all();
        $checkinsByAppId = GozaDayCheckin::query()
            ->where('timetable_id', $timetable->id)
            ->whereIn('goza_application_id', $appIds)
            ->get()
            ->keyBy('goza_application_id');

        // 1申込につき1行巡回（代表ブースコード基準、同一申込が複数コマならまとめて表示）
        $patrolBooths = [];
        $groupedByApp = $boothItems->filter(fn (LayoutItem $i): bool => $i->goza_application_id !== null)
            ->groupBy('goza_application_id');

        foreach ($groupedByApp as $appId => $items) {
            /** @var LayoutItem $primary */
            $primary = $items->first();
            $app = $primary->gozaApplication;
            if (! $app || $app->status !== GozaApplicationStatus::Approved->value) {
                continue;
            }
            /** @var GozaDayCheckin|null $checkin */
            $checkin = $checkinsByAppId->get($appId);
            $attendanceStatus = $checkin?->attendance_status ?? GozaAttendanceStatus::Expected->value;
            $attendanceEnum = GozaAttendanceStatus::tryFrom($attendanceStatus) ?? GozaAttendanceStatus::Expected;

            $needsScreen = (bool) $app->needs_three_side_screen || $primary->category === 'goza_outdoor_cooking';
            $weightChecked = (bool) ($checkin?->weight_checked ?? false);
            $screenChecked = (bool) ($checkin?->screen_checked ?? false);
            $permitDisplayed = (bool) ($checkin?->permit_displayed ?? false);
            $isCompleted = $weightChecked && $permitDisplayed && (! $needsScreen || $screenChecked);

            $patrolBooths[] = [
                'application' => $app,
                'checkin' => $checkin,
                'codes' => $items->pluck('code')->all(),
                'primary_code' => $primary->code,
                'area_name' => $primary->area?->name ?? '通り',
                'attendance_enum' => $attendanceEnum,
                'is_absent' => $attendanceEnum->isAbsent(),
                'needs_screen' => $needsScreen,
                'weight_checked' => $weightChecked,
                'screen_checked' => $screenChecked,
                'permit_displayed' => $permitDisplayed,
                'is_completed' => $isCompleted,
                'checked_at' => $isCompleted ? $checkin?->updated_at?->format('H:i') : null,
            ];
        }

        usort($patrolBooths, static fn (array $a, array $b): int => strcmp($a['primary_code'], $b['primary_code']));

        // 消火器ブース持参配布・回収タスクリスト
        $allocations = GozaExtinguisherAllocation::query()
            ->where('timetable_id', $timetable->id)
            ->with(['layoutItems' => fn ($q) => $q->with(['area', 'vendor', 'gozaApplication'])->orderBy('code')])
            ->orderBy('extinguisher_code')
            ->get();

        $extinguisherTasks = [];
        $absentSkipCount = 0;

        foreach ($allocations as $alloc) {
            $boothStates = [];
            $attendingCount = 0;
            $absentCount = 0;

            foreach ($alloc->layoutItems as $item) {
                $checkin = $item->goza_application_id ? $checkinsByAppId->get($item->goza_application_id) : null;
                $attValue = $checkin?->attendance_status ?? GozaAttendanceStatus::Expected->value;
                $attEnum = GozaAttendanceStatus::tryFrom($attValue) ?? GozaAttendanceStatus::Expected;
                $isAbsent = $attEnum->isAbsent();

                if ($isAbsent) {
                    $absentCount++;
                } else {
                    $attendingCount++;
                }

                $boothStates[] = [
                    'item' => $item,
                    'attendance_enum' => $attEnum,
                    'is_absent' => $isAbsent,
                ];
            }

            if ($alloc->layoutItems->isNotEmpty() && $attendingCount === 0) {
                $deliveryState = 'absent_skip';
                $deliveryLabel = '欠席のため持参不要';
                $absentSkipCount++;
            } elseif ($absentCount > 0 && $attendingCount > 0) {
                $deliveryState = 'single_attending';
                $deliveryLabel = '片方欠席・出席ブースへ1本持参';
            } else {
                $deliveryState = 'normal';
                $deliveryLabel = '通常持参配布対象';
            }

            $extinguisherTasks[] = [
                'allocation' => $alloc,
                'booth_states' => $boothStates,
                'delivery_state' => $deliveryState,
                'delivery_label' => $deliveryLabel,
            ];
        }

        return [
            'patrol_booths' => $patrolBooths,
            'extinguisher_tasks' => $extinguisherTasks,
            'summary' => [
                'patrol_total' => count($patrolBooths),
                'patrol_completed' => collect($patrolBooths)->filter(fn (array $r): bool => $r['is_completed'])->count(),
                'extinguisher_total' => $allocations->count(),
                'extinguisher_distributed' => $allocations->whereIn('distribution_status', [GozaExtinguisherStatus::Distributed->value, GozaExtinguisherStatus::Collected->value])->count(),
                'extinguisher_collected' => $allocations->where('distribution_status', GozaExtinguisherStatus::Collected->value)->count(),
                'extinguisher_absent_skip' => $absentSkipCount,
            ],
        ];
    }

    /**
     * 設営チェック更新後のJSONペイロードを構築
     *
     * @return array{booth: array<string, mixed>, summary: array<string, int>}
     */
    public function buildSetupCheckJsonPayload(Timetable $timetable, GozaApplication $application): array
    {
        $data = $this->getSetupPatrolData($timetable);
        $matched = collect($data['patrol_booths'])->first(
            static fn (array $r): bool => $r['application']->id === $application->id
        );

        return [
            'booth' => $matched ? [
                'application_id' => $application->id,
                'weight_checked' => (bool) $matched['weight_checked'],
                'screen_checked' => (bool) $matched['screen_checked'],
                'permit_displayed' => (bool) $matched['permit_displayed'],
                'needs_screen' => (bool) $matched['needs_screen'],
                'is_completed' => (bool) $matched['is_completed'],
                'checked_at' => $matched['checked_at'],
            ] : [
                'application_id' => $application->id,
                'weight_checked' => false,
                'screen_checked' => false,
                'permit_displayed' => false,
                'needs_screen' => (bool) $application->needs_three_side_screen,
                'is_completed' => false,
                'checked_at' => null,
            ],
            'summary' => $data['summary'],
        ];
    }

    /**
     * 消火器配布・回収更新後のJSONペイロードを構築
     *
     * @return array{extinguisher: array<string, mixed>, summary: array<string, int>}
     */
    public function buildExtinguisherJsonPayload(Timetable $timetable, GozaExtinguisherAllocation $allocation): array
    {
        $data = $this->getSetupPatrolData($timetable);
        $matched = collect($data['extinguisher_tasks'])->first(
            static fn (array $t): bool => $t['allocation']->id === $allocation->id
        );

        /** @var GozaExtinguisherAllocation $alloc */
        $alloc = $matched ? $matched['allocation'] : $allocation;

        return [
            'extinguisher' => [
                'id' => $alloc->id,
                'extinguisher_code' => $alloc->extinguisher_code,
                'distribution_status' => (string) $alloc->distribution_status,
                'distribution_label' => $alloc->distribution_status_enum->label(),
                'distribution_badge_classes' => $alloc->distribution_status_enum->badgeClasses(),
                'distributed_at' => $alloc->distributed_at?->format('H:i'),
                'collected_at' => $alloc->collected_at?->format('H:i'),
                'delivery_state' => $matched ? (string) $matched['delivery_state'] : 'normal',
                'delivery_label' => $matched ? (string) $matched['delivery_label'] : '通常持参配布対象',
            ],
            'summary' => $data['summary'],
        ];
    }

    /**
     * 設営確認（10:00〜11:00）チェック項目を記録
     *
     * @param  array<string, mixed>  $data
     */
    public function recordSetupCheck(Timetable $timetable, GozaApplication $application, array $data): GozaDayCheckin
    {
        $existing = GozaDayCheckin::query()
            ->where('goza_application_id', $application->id)
            ->where('timetable_id', $timetable->id)
            ->first();

        return GozaDayCheckin::updateOrCreate(
            [
                'goza_application_id' => $application->id,
                'timetable_id' => $timetable->id,
            ],
            [
                'attendance_status' => $existing?->attendance_status ?? GozaAttendanceStatus::Expected->value,
                'weight_checked' => (bool) ($data['weight_checked'] ?? false),
                'screen_checked' => (bool) ($data['screen_checked'] ?? false),
                'permit_displayed' => (bool) ($data['permit_displayed'] ?? false),
            ]
        );
    }

    /**
     * 消火器ブース持参配布・回収ステータスを更新
     */
    public function updateExtinguisherDistribution(
        Timetable $timetable,
        GozaExtinguisherAllocation $allocation,
        string $action,
    ): GozaExtinguisherAllocation {
        if ($allocation->timetable_id !== $timetable->id) {
            throw new InvalidArgumentException('対象運行日の消火器割当ではありません。');
        }

        if ($action === 'distribute') {
            $allocation->update([
                'distribution_status' => GozaExtinguisherStatus::Distributed->value,
                'distributed_at' => $allocation->distributed_at ?? now(),
            ]);
        } elseif ($action === 'collect') {
            $allocation->update([
                'distribution_status' => GozaExtinguisherStatus::Collected->value,
                'distributed_at' => $allocation->distributed_at ?? now(),
                'collected_at' => $allocation->collected_at ?? now(),
            ]);
        } elseif ($action === 'reset') {
            $allocation->update([
                'distribution_status' => GozaExtinguisherStatus::Planned->value,
                'distributed_at' => null,
                'collected_at' => null,
            ]);
        }

        return $allocation->fresh();
    }

    /**
     * @return array<string, int>
     */
    protected function emptyReceptionSummary(): array
    {
        return [
            'approved_count' => 0,
            'checked_in_count' => 0,
            'expected_count' => 0,
            'absent_count' => 0,
            'unpaid_attending_count' => 0,
            'unpaid_total_count' => 0,
            'unpaid_all_count' => 0,
            'collected_today_amount' => 0,
            'extra_bag_sales_today_amount' => 0,
            'unreturned_apps_count' => 0,
        ];
    }
}
