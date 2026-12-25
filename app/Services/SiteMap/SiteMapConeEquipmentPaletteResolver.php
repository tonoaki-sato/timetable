<?php

namespace App\Services\SiteMap;

use App\Enums\BarricadeType;
use App\Enums\EquipmentType;
use App\Models\Equipment;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\FestivalEditionEquipmentRepositoryInterface;

class SiteMapConeEquipmentPaletteResolver
{
    /**
     * 未シード環境向け標準安全機材フォールバック定義
     *
     * @var array<string, array{name: string, specification: string, unit: string}>
     */
    private const array STANDARD_EQUIPMENT_DEFINITIONS = [
        Equipment::CODE_SAFETY_CONE => [
            'name' => 'カラーコーン',
            'specification' => 'H700mm / 底面388×388mm',
            'unit' => '個',
        ],
        Equipment::CODE_SAFETY_CONE_WEIGHT => [
            'name' => 'コーンウェイト（おもり）',
            'specification' => '2kg ラバーウェイト',
            'unit' => '個',
        ],
        Equipment::CODE_SAFETY_CONE_BAR => [
            'name' => 'コーンバー',
            'specification' => 'L2000mm / φ34mm',
            'unit' => '本',
        ],
        Equipment::CODE_SAFETY_BARRICADE_A => [
            'name' => 'A型バリケード',
            'specification' => '1200×460×H800mm',
            'unit' => '台',
        ],
        Equipment::CODE_SAFETY_BARRICADE_RESIN => [
            'name' => '樹脂製単管バリケード',
            'specification' => '1200×640×H820mm',
            'unit' => '台',
        ],
    ];

    public function __construct(
        protected FestivalEditionEquipmentRepositoryInterface $editionEquipmentRepository,
    ) {}

    /**
     * 標準管理コードから機材マスターを解決（未存在時は標準レコードを自動補完）
     */
    public function resolveByCode(string $code): Equipment
    {
        $existing = Equipment::query()->where('code', $code)->first();
        if ($existing instanceof Equipment) {
            return $existing;
        }

        $def = self::STANDARD_EQUIPMENT_DEFINITIONS[$code] ?? [
            'name' => $code,
            'specification' => null,
            'unit' => '個',
        ];

        return Equipment::query()->firstOrCreate(
            ['code' => $code],
            [
                'type' => EquipmentType::Committee->value,
                'name' => $def['name'],
                'specification' => $def['specification'],
                'unit' => $def['unit'],
            ]
        );
    }

    /**
     * カラーコーン用機材IDを解決
     */
    public function resolveConeEquipmentId(?int $requestedId = null): int
    {
        if ($requestedId !== null && $requestedId > 0 && Equipment::whereKey($requestedId)->exists()) {
            return $requestedId;
        }

        return (int) $this->resolveByCode(Equipment::CODE_SAFETY_CONE)->id;
    }

    /**
     * コーンウェイト用機材IDを解決
     */
    public function resolveWeightEquipmentId(?int $requestedId = null): int
    {
        if ($requestedId !== null && $requestedId > 0 && Equipment::whereKey($requestedId)->exists()) {
            return $requestedId;
        }

        return (int) $this->resolveByCode(Equipment::CODE_SAFETY_CONE_WEIGHT)->id;
    }

    /**
     * コーンバー用機材IDを解決
     */
    public function resolveBarEquipmentId(?int $requestedId = null): int
    {
        if ($requestedId !== null && $requestedId > 0 && Equipment::whereKey($requestedId)->exists()) {
            return $requestedId;
        }

        return (int) $this->resolveByCode(Equipment::CODE_SAFETY_CONE_BAR)->id;
    }

    /**
     * バリケード種別に応じた機材IDを解決
     */
    public function resolveBarricadeEquipmentId(string $barricadeType, ?int $requestedId = null): int
    {
        if ($requestedId !== null && $requestedId > 0 && Equipment::whereKey($requestedId)->exists()) {
            return $requestedId;
        }

        $code = $barricadeType === BarricadeType::ResinPipe->value
            ? Equipment::CODE_SAFETY_BARRICADE_RESIN
            : Equipment::CODE_SAFETY_BARRICADE_A;

        return (int) $this->resolveByCode($code)->id;
    }

    /**
     * エディタ・インスペクタ用の配置機材パレットメタデータ一覧を構築
     *
     * @return list<array<string, mixed>>
     */
    public function buildPaletteMetadata(FestivalEdition $edition): array
    {
        $editionEquipments = $this->editionEquipmentRepository->getMapByEquipmentId($edition);
        $codes = Equipment::systemCalculationCodes();

        $equipments = Equipment::query()
            ->with('storageLocation')
            ->whereIn('code', $codes)
            ->get()
            ->keyBy('code');

        $palette = [];
        foreach ($codes as $code) {
            $eq = $equipments->get($code) ?? $this->resolveByCode($code);
            $eq->loadMissing('storageLocation');
            $edEq = $editionEquipments->get($eq->id);

            $palette[] = [
                'id' => (int) $eq->id,
                'code' => (string) $eq->code,
                'name' => (string) $eq->name,
                'specification' => $eq->specification,
                'unit' => (string) ($eq->unit ?: '個'),
                'storage_location_name' => $eq->storageLocation?->name,
                'placement_kind' => match ($code) {
                    Equipment::CODE_SAFETY_CONE => 'cone',
                    Equipment::CODE_SAFETY_CONE_WEIGHT => 'weight',
                    Equipment::CODE_SAFETY_CONE_BAR => 'bar',
                    Equipment::CODE_SAFETY_BARRICADE_A => 'barricade_type_a',
                    Equipment::CODE_SAFETY_BARRICADE_RESIN => 'barricade_resin_pipe',
                    default => 'generic',
                },
                'required_quantity' => $edEq?->required_quantity,
                'stock_quantity' => $edEq?->stock_quantity,
                'bring_in_quantity' => $edEq?->bring_in_quantity,
            ];
        }

        return $palette;
    }
}
