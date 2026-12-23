<?php

namespace App\Actions\Logistics;

use App\Enums\LogisticsDayPhase;
use App\Enums\LogisticsOperationStatus;
use App\Enums\LogisticsOperationType;
use App\Enums\LogisticsOperatorType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Models\Location;
use App\Models\LogisticsOperation;
use App\Models\Section;
use App\Services\LogisticsOperationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GenerateStandardLogisticsAction
{
    public function __construct(
        protected LogisticsOperationService $logisticsService,
    ) {}

    /**
     * 開催回次の標準搬入出プラン（13便＋対象機材明細）を一括生成（冪等）
     *
     * @return array{operation_count: int, item_count: int}
     */
    public function execute(
        FestivalEdition $edition,
        bool $overwrite = false,
        ?int $createdBy = null,
    ): array {
        $dates = $this->logisticsService->resolveEditionDates($edition);

        $locations = Location::query()->get()->keyBy('name');
        $sections = Section::query()->get()->keyBy('name');
        $equipments = Equipment::query()->get()->keyBy('name');

        $banshoUnderground = $locations->get('番所地下倉庫');
        $banshoSpace = $locations->get('番所前スペース');
        $taxOfficeParking = $locations->get('税務署前駐車場');
        $communityRoom = $locations->get('コミュニティルーム');

        $coneSection = $sections->get('カラーコーン');
        $waterSection = $sections->get('給水設備');
        $gozaSection = $sections->get('ござ市');
        $honjinSection = $sections->get('本陣');
        $kanjiSection = $sections->get('幹事会');

        $definitions = [
            [
                'source_key' => 'std_pre_vendor_receive',
                'day_phase' => LogisticsDayPhase::PreDay->value,
                'operation_type' => LogisticsOperationType::VendorReceive->value,
                'title' => 'レンタル機材 業者納品受取・検品立会',
                'target_date' => $dates['pre_day'],
                'start_time' => '11:00',
                'end_time' => '13:00',
                'from_location_id' => null,
                'from_location' => '業者トラック',
                'to_location_id' => $banshoSpace?->id,
                'to_location' => $banshoSpace?->name ?? '番所前スペース',
                'operator_type' => LogisticsOperatorType::EventCompany->value,
                'section_id' => $kanjiSection?->id,
                'witness_required' => true,
                'notes' => 'ペダル動作・ポリタンク数・テーブル・イス等を受領検品しサイン（立会必須）',
                'display_order' => 10,
                'items' => [
                    $this->buildEquipItem($equipments, '足踏み式給水設備', 5, 'ポリタンク4個付属'),
                    $this->buildEquipItem($equipments, '給水タンク', 5),
                    $this->buildEquipItem($equipments, 'ベニヤテーブル', null),
                    $this->buildEquipItem($equipments, '折りたたみイス', null),
                    $this->buildEquipItem($equipments, 'ダストボックス', null),
                    $this->buildEquipItem($equipments, 'コードリール', null),
                ],
            ],
            [
                'source_key' => 'goza_pre_out',
                'day_phase' => LogisticsDayPhase::PreDay->value,
                'operation_type' => LogisticsOperationType::StorageOut->value,
                'title' => '番所地下倉庫 一括倉庫出し',
                'target_date' => $dates['pre_day'],
                'start_time' => '13:00',
                'end_time' => '15:00',
                'from_location_id' => $banshoUnderground?->id,
                'from_location' => $banshoUnderground?->name ?? '番所地下倉庫',
                'to_location_id' => $banshoSpace?->id,
                'to_location' => $banshoSpace?->name ?? '番所前スペース',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $kanjiSection?->id,
                'witness_required' => false,
                'notes' => '地下倉庫から地上スペースへ台車等で一括搬出し員数確認',
                'display_order' => 20,
                'items' => [
                    $this->buildEquipItem($equipments, 'カラーコーン', 100),
                    $this->buildEquipItem($equipments, 'タープテント', 20),
                    $this->buildEquipItem($equipments, 'タープテント用三方幕', 15),
                    $this->buildEquipItem($equipments, 'ウエイト（ござ市用）', 60),
                    $this->buildEquipItem($equipments, '消火器', 10),
                ],
            ],
            [
                'source_key' => 'std_pre_staging_move',
                'day_phase' => LogisticsDayPhase::PreDay->value,
                'operation_type' => LogisticsOperationType::Move->value,
                'title' => '貸切駐車場へ中継待機移動',
                'target_date' => $dates['pre_day'],
                'start_time' => '18:00',
                'end_time' => '19:00',
                'from_location_id' => $banshoSpace?->id,
                'from_location' => $banshoSpace?->name ?? '番所前スペース',
                'to_location_id' => $taxOfficeParking?->id,
                'to_location' => $taxOfficeParking?->name ?? '税務署前駐車場',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $kanjiSection?->id,
                'witness_required' => false,
                'notes' => '番所前スペースが翌日ブース化するため、駐車場貸切開始後に一括移動',
                'display_order' => 30,
                'items' => [
                    $this->buildEquipItem($equipments, 'カラーコーン', 100),
                    $this->buildEquipItem($equipments, '足踏み式給水設備', 5),
                    $this->buildEquipItem($equipments, 'タープテント', 20),
                    $this->buildEquipItem($equipments, 'タープテント用三方幕', 15),
                    $this->buildEquipItem($equipments, 'ウエイト（ござ市用）', 60),
                    $this->buildEquipItem($equipments, '消火器', 10),
                ],
            ],
            [
                'source_key' => 'std_d1m_vendor_full',
                'day_phase' => LogisticsDayPhase::Day1Morning->value,
                'operation_type' => LogisticsOperationType::VendorFull->value,
                'title' => '大型パイプテント・ステージ機材 業者搬入設営',
                'target_date' => $dates['day1'],
                'start_time' => '07:00',
                'end_time' => '09:30',
                'from_location_id' => null,
                'from_location' => '業者トラック',
                'to_location_id' => null,
                'to_location' => '本陣・各ステージ・本部テント位置',
                'operator_type' => LogisticsOperatorType::EventCompany->value,
                'section_id' => $honjinSection?->id,
                'witness_required' => false,
                'notes' => '1日目早朝にイベント会社が搬入・設営完了。放送設備テストを含む',
                'display_order' => 40,
                'items' => [
                    $this->buildEquipItem($equipments, 'パイプテント【天幕カラー】', null),
                    $this->buildEquipItem($equipments, '横幕(三方)', null),
                    $this->buildEquipItem($equipments, '鉄製ウエイト', null),
                    $this->buildEquipItem($equipments, '発電機', null),
                ],
            ],
            [
                'source_key' => 'goza_day1_morning',
                'day_phase' => LogisticsDayPhase::Day1Morning->value,
                'operation_type' => LogisticsOperationType::Move->value,
                'title' => 'ござ市貸出資材 本陣受渡場所へ展開',
                'target_date' => $dates['day1'],
                'start_time' => '07:30',
                'end_time' => '08:45',
                'from_location_id' => $taxOfficeParking?->id,
                'from_location' => $taxOfficeParking?->name ?? '税務署前駐車場',
                'to_location_id' => null,
                'to_location' => 'ござ市本陣受渡場所',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $gozaSection?->id,
                'witness_required' => false,
                'notes' => '9:00受付開始前に本陣受渡場所へ展開',
                'display_order' => 50,
                'items' => [
                    $this->buildEquipItem($equipments, 'タープテント', 20),
                    $this->buildEquipItem($equipments, 'タープテント用三方幕', 15),
                    $this->buildEquipItem($equipments, 'ウエイト（ござ市用）', 60),
                    $this->buildEquipItem($equipments, '消火器', 10),
                ],
            ],
            [
                'source_key' => 'std_d1m_cone_setup',
                'day_phase' => LogisticsDayPhase::Day1Morning->value,
                'operation_type' => LogisticsOperationType::Move->value,
                'title' => 'カラーコーン 通行止め用仮設置・本設置',
                'target_date' => $dates['day1'],
                'start_time' => '08:00',
                'end_time' => '10:30',
                'from_location_id' => $taxOfficeParking?->id,
                'from_location' => $taxOfficeParking?->name ?? '税務署前駐車場',
                'to_location_id' => null,
                'to_location' => '会場各規制ポイント',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $coneSection?->id,
                'witness_required' => false,
                'notes' => '10:00通行止め開始前に仮置きし、開始直後に支道出入口から順に本配置',
                'display_order' => 60,
                'items' => [
                    $this->buildEquipItem($equipments, 'カラーコーン', 100),
                ],
            ],
            [
                'source_key' => 'std_d1m_water_setup',
                'day_phase' => LogisticsDayPhase::Day1Morning->value,
                'operation_type' => LogisticsOperationType::Move->value,
                'title' => '足踏み式給水設備 会場各ポイント設置・通水',
                'target_date' => $dates['day1'],
                'start_time' => '10:00',
                'end_time' => '11:00',
                'from_location_id' => $taxOfficeParking?->id,
                'from_location' => $taxOfficeParking?->name ?? '税務署前駐車場',
                'to_location_id' => null,
                'to_location' => '各給水ポイント',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $waterSection?->id,
                'witness_required' => false,
                'notes' => '注水・水漏れ・ペダル動作確認を実施',
                'display_order' => 70,
                'items' => [
                    $this->buildEquipItem($equipments, '足踏み式給水設備', 5),
                    $this->buildEquipItem($equipments, '給水タンク', 5),
                ],
            ],
            [
                'source_key' => 'std_d1e_cone_water_night',
                'day_phase' => LogisticsDayPhase::Day1Evening->value,
                'operation_type' => LogisticsOperationType::NightStorage->value,
                'title' => '1日目終了 コーン・給水設備 撤去・夜間保管',
                'target_date' => $dates['day1'],
                'start_time' => '17:00',
                'end_time' => '18:00',
                'from_location_id' => null,
                'from_location' => '会場各設置ポイント',
                'to_location_id' => $taxOfficeParking?->id,
                'to_location' => $taxOfficeParking?->name ?? '税務署前駐車場',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $coneSection?->id,
                'witness_required' => false,
                'notes' => '支道出入口から速やかに撤去し、2日目再設置に近い駐車場へ夜間保管',
                'display_order' => 80,
                'items' => [
                    $this->buildEquipItem($equipments, 'カラーコーン', 100),
                    $this->buildEquipItem($equipments, '足踏み式給水設備', 5),
                    $this->buildEquipItem($equipments, '給水タンク', 5),
                ],
            ],
            [
                'source_key' => 'goza_day1_evening',
                'day_phase' => LogisticsDayPhase::Day1Evening->value,
                'operation_type' => LogisticsOperationType::NightStorage->value,
                'title' => '1日目終了 ござ市貸出資材 夜間保管回収',
                'target_date' => $dates['day1'],
                'start_time' => '17:00',
                'end_time' => '18:30',
                'from_location_id' => null,
                'from_location' => 'ござ市本陣受渡場所',
                'to_location_id' => $communityRoom?->id ?? $taxOfficeParking?->id,
                'to_location' => ($communityRoom ?? $taxOfficeParking)?->name ?? 'コミュニティルーム',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $gozaSection?->id,
                'witness_required' => false,
                'notes' => '1日目終了時の全量返却確認・夜間保管',
                'display_order' => 90,
                'items' => [
                    $this->buildEquipItem($equipments, 'タープテント', 20),
                    $this->buildEquipItem($equipments, 'タープテント用三方幕', 15),
                    $this->buildEquipItem($equipments, 'ウエイト（ござ市用）', 60),
                    $this->buildEquipItem($equipments, '消火器', 10),
                ],
            ],
            [
                'source_key' => 'goza_day2_morning',
                'day_phase' => LogisticsDayPhase::Day2Morning->value,
                'operation_type' => LogisticsOperationType::Move->value,
                'title' => '2日目朝 ござ市貸出資材 再展開',
                'target_date' => $dates['day2'],
                'start_time' => '07:30',
                'end_time' => '08:45',
                'from_location_id' => $communityRoom?->id ?? $taxOfficeParking?->id,
                'from_location' => ($communityRoom ?? $taxOfficeParking)?->name ?? 'コミュニティルーム',
                'to_location_id' => null,
                'to_location' => 'ござ市本陣受渡場所',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $gozaSection?->id,
                'witness_required' => false,
                'notes' => '2日目朝の本陣再貸出準備',
                'display_order' => 100,
                'items' => [
                    $this->buildEquipItem($equipments, 'タープテント', 20),
                    $this->buildEquipItem($equipments, 'タープテント用三方幕', 15),
                    $this->buildEquipItem($equipments, 'ウエイト（ござ市用）', 60),
                    $this->buildEquipItem($equipments, '消火器', 10),
                ],
            ],
            [
                'source_key' => 'std_d2m_cone_water_setup',
                'day_phase' => LogisticsDayPhase::Day2Morning->value,
                'operation_type' => LogisticsOperationType::Move->value,
                'title' => '2日目朝 コーン・給水設備 再設置',
                'target_date' => $dates['day2'],
                'start_time' => '08:30',
                'end_time' => '10:30',
                'from_location_id' => $taxOfficeParking?->id,
                'from_location' => $taxOfficeParking?->name ?? '税務署前駐車場',
                'to_location_id' => null,
                'to_location' => '会場各設置ポイント',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $coneSection?->id,
                'witness_required' => false,
                'notes' => '通行止め開始に合わせてコーン本設置および給水設備注水稼働',
                'display_order' => 110,
                'items' => [
                    $this->buildEquipItem($equipments, 'カラーコーン', 100),
                    $this->buildEquipItem($equipments, '足踏み式給水設備', 5),
                    $this->buildEquipItem($equipments, '給水タンク', 5),
                ],
            ],
            [
                'source_key' => 'goza_day2_evening',
                'day_phase' => LogisticsDayPhase::Day2Evening->value,
                'operation_type' => LogisticsOperationType::ReturnStorage->value,
                'title' => '2日目終了 撤収・番所地下倉庫格納・集約',
                'target_date' => $dates['day2'],
                'start_time' => '17:00',
                'end_time' => '19:00',
                'from_location_id' => null,
                'from_location' => '会場各所・本陣受渡場所',
                'to_location_id' => $banshoUnderground?->id,
                'to_location' => $banshoUnderground?->name ?? '番所地下倉庫',
                'operator_type' => LogisticsOperatorType::Committee->value,
                'section_id' => $kanjiSection?->id,
                'witness_required' => false,
                'notes' => '自前資機材は清掃・員数確認のうえ地下倉庫へ格納、レンタル設備は番所前スペースへ集約',
                'display_order' => 120,
                'items' => [
                    $this->buildEquipItem($equipments, 'カラーコーン', 100),
                    $this->buildEquipItem($equipments, 'タープテント', 20),
                    $this->buildEquipItem($equipments, 'タープテント用三方幕', 15),
                    $this->buildEquipItem($equipments, 'ウエイト（ござ市用）', 60),
                    $this->buildEquipItem($equipments, '消火器', 10),
                    $this->buildEquipItem($equipments, '足踏み式給水設備', 5, '番所前へ集約'),
                ],
            ],
            [
                'source_key' => 'std_post_vendor_pickup',
                'day_phase' => LogisticsDayPhase::PostDay->value,
                'operation_type' => LogisticsOperationType::VendorPickup->value,
                'title' => 'レンタル機材 業者回収・引渡立会',
                'target_date' => $dates['post_day'],
                'start_time' => '11:00',
                'end_time' => '12:00',
                'from_location_id' => $banshoSpace?->id,
                'from_location' => $banshoSpace?->name ?? '番所前スペース',
                'to_location_id' => null,
                'to_location' => '業者トラック回収',
                'operator_type' => LogisticsOperatorType::Joint->value,
                'section_id' => $kanjiSection?->id,
                'witness_required' => true,
                'notes' => '業者トラック積み込みに立ち会い、員数確認の上で返却サイン（立会必須）',
                'display_order' => 130,
                'items' => [
                    $this->buildEquipItem($equipments, '足踏み式給水設備', 5),
                    $this->buildEquipItem($equipments, '給水タンク', 5),
                    $this->buildEquipItem($equipments, 'ベニヤテーブル', null),
                    $this->buildEquipItem($equipments, '折りたたみイス', null),
                    $this->buildEquipItem($equipments, 'ダストボックス', null),
                    $this->buildEquipItem($equipments, 'コードリール', null),
                ],
            ],
        ];

        return DB::transaction(function () use ($edition, $definitions, $overwrite, $createdBy): array {
            if ($overwrite) {
                LogisticsOperation::query()->forEdition($edition)->delete();
            }

            $opCount = 0;
            $itemCount = 0;

            foreach ($definitions as $def) {
                $items = $def['items'];
                unset($def['items']);

                $operation = LogisticsOperation::updateOrCreate(
                    [
                        'festival_edition_id' => $edition->id,
                        'source_key' => $def['source_key'],
                    ],
                    array_merge($def, [
                        'status' => LogisticsOperationStatus::Planned->value,
                        'created_by' => $createdBy,
                    ])
                );
                $opCount++;

                $operation->items()->delete();
                $order = 10;
                foreach ($items as $itemData) {
                    $operation->items()->create(array_merge($itemData, [
                        'is_checked' => false,
                        'checked_at' => null,
                        'display_order' => $order,
                    ]));
                    $order += 10;
                    $itemCount++;
                }
            }

            return [
                'operation_count' => $opCount,
                'item_count' => $itemCount,
            ];
        });
    }

    /**
     * @param  Collection<string, Equipment>  $equipments
     * @return array<string, mixed>
     */
    protected function buildEquipItem(Collection $equipments, string $name, ?int $qty, ?string $note = null): array
    {
        $eq = $equipments->get($name);

        return [
            'equipment_id' => $eq?->id,
            'item_name' => $eq?->name ?? $name,
            'quantity' => $qty,
            'unit' => $eq?->unit,
            'quantity_note' => $note,
        ];
    }
}
