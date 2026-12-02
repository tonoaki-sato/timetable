<?php

namespace App\Services\SiteMap;

use App\Enums\BoothCategory;
use App\Enums\BoothType;
use App\Enums\FacilityType;
use App\Enums\LayoutItemType;
use App\Models\LayoutArea;
use App\Models\LayoutItem;
use App\Models\LayoutMap;
use App\Models\SiteMapIconDefinition;
use App\Models\SiteMapPlacement;
use Illuminate\Support\Collection;

class SiteMapPlacementResolver
{
    /**
     * 台帳に紐づけず配置できる図面補助シンボル種別
     *
     * @var list<string>
     */
    public const array AUXILIARY_SHAPE_TYPES = [
        'area_note',
        'free_area',
    ];

    /**
     * 図面補助シンボル（テキスト注記・フリーエリア・カスタムPNG画像）か判定
     */
    public function isAuxiliaryShape(string $shapeType, ?SiteMapIconDefinition $iconDef = null): bool
    {
        if (in_array($shapeType, self::AUXILIARY_SHAPE_TYPES, true)) {
            return true;
        }

        return $iconDef !== null && $iconDef->render_style === 'image';
    }

    /**
     * 通りブースの識別コード（A01, B01, B09-2 等）か判定
     */
    public function isStreetBoothCode(string $code): bool
    {
        return preg_match('/^[AB]\d+(?:-\d+)?$/i', trim($code)) === 1;
    }

    /**
     * 図面上の表示テキストが台帳コード固定（自動同期・編集不可）か判定
     */
    public function isDisplayTextLocked(LayoutItem $item): bool
    {
        if ($item->isFacility()) {
            return $item->facilityType()?->isPictogramSymbol() ?? false;
        }

        return $item->isBooth() && $this->isStreetBoothCode((string) $item->code);
    }

    /**
     * 台帳アイテムに対応する標準CADシンボル種別を解決
     */
    public function resolveShapeType(LayoutItem $item): string
    {
        if ($item->isFacility()) {
            return $item->facilityType()?->defaultShapeType() ?? 'tent_2x15_horiz';
        }

        return match ((string) $item->booth_type) {
            BoothType::KitchenCar->value => 'kitchen_car',
            BoothType::PipeTent->value => 'tent_2x15_horiz',
            BoothType::OpenStall->value => 'booth_standard',
            default => 'booth_with_tent',
        };
    }

    /**
     * 台帳アイテムに対応する標準カラーテーマを解決
     */
    public function resolveColorTheme(LayoutItem $item): string
    {
        if ($item->isFacility()) {
            return $item->facilityType()?->defaultMapColorTheme() ?? 'black';
        }

        $category = $item->boothCategory();
        if ((string) $item->booth_type === BoothType::KitchenCar->value && $category !== BoothCategory::GozaOutdoorCooking) {
            return 'orange';
        }

        return $category?->mapColorTheme() ?? 'black';
    }

    /**
     * 台帳アイテムに対応する既定の図面表示テキストを解決
     */
    public function resolveDefaultDisplayText(LayoutItem $item): string
    {
        $normalizedCode = strtoupper(trim((string) $item->code));
        if ($this->isDisplayTextLocked($item)) {
            return $normalizedCode;
        }

        $label = trim((string) ($item->name ?: $item->vendor?->name ?: $normalizedCode));

        return $label !== '' ? $label : $normalizedCode;
    }

    /**
     * シンボル種別に応じた Z-Index を解決
     */
    public function resolveZIndex(string $shapeType): int
    {
        return match ($shapeType) {
            'free_area' => 5,
            'area_note' => 8,
            'water_supply', 'toilet_paid', 'toilet_free', 'nursing_room' => 30,
            default => 10,
        };
    }

    /**
     * 台帳アイテムから白地図配置時の全デフォルト属性を解決
     *
     * @param  Collection<string, SiteMapIconDefinition>|null  $iconDefs
     * @return array{
     *   shape_type: string,
     *   color_theme: string,
     *   display_text: string,
     *   width: float,
     *   height: float,
     *   z_index: int,
     *   show_hygiene_circle: bool,
     *   is_display_text_locked: bool,
     *   is_hygiene_target: bool
     * }
     */
    public function resolveDefaultsForLayoutItem(LayoutItem $item, ?Collection $iconDefs = null, ?string $preferredShapeType = null): array
    {
        $shapeType = $preferredShapeType !== null && $preferredShapeType !== ''
            ? $preferredShapeType
            : $this->resolveShapeType($item);

        $iconDef = $iconDefs?->get($shapeType)
            ?? SiteMapIconDefinition::where('icon_key', $shapeType)->first();

        $width = $iconDef ? (float) $iconDef->default_width : 13.86;
        $height = $iconDef ? (float) $iconDef->default_height : 13.86;

        return [
            'shape_type' => $shapeType,
            'color_theme' => $this->resolveColorTheme($item),
            'display_text' => $this->resolveDefaultDisplayText($item),
            'width' => $width,
            'height' => $height,
            'z_index' => $this->resolveZIndex($shapeType),
            'show_hygiene_circle' => $shapeType === 'water_supply' || ($iconDef?->has_hygiene_circle ?? false),
            'is_display_text_locked' => $this->isDisplayTextLocked($item),
            'is_hygiene_target' => $item->isBooth() && ($item->boothCategory()?->isHygieneTarget() ?? false),
        ];
    }

    /**
     * 台帳更新時に、紐づく白地図配置のコード・枠色・設備形状を自動同期する
     */
    public function syncPlacementsForLayoutItem(
        LayoutItem $item,
        ?string $previousCode = null,
        ?string $previousName = null,
    ): int {
        $item->loadMissing('vendor');
        $placements = $item->placements()->get();
        if ($placements->isEmpty()) {
            return 0;
        }

        $targetColor = $this->resolveColorTheme($item);
        $locked = $this->isDisplayTextLocked($item);
        $defaultText = $this->resolveDefaultDisplayText($item);
        $resolvedFacilityShape = $item->isFacility() ? $this->resolveShapeType($item) : null;
        $facilityIconDef = $resolvedFacilityShape !== null
            ? SiteMapIconDefinition::where('icon_key', $resolvedFacilityShape)->first()
            : null;

        $prevCodeUpper = $previousCode !== null ? strtoupper(trim($previousCode)) : null;
        $prevNameTrim = $previousName !== null ? trim($previousName) : null;

        $updatedCount = 0;

        /** @var SiteMapPlacement $placement */
        foreach ($placements as $placement) {
            $dirty = false;

            if ($placement->color_theme !== $targetColor) {
                $placement->color_theme = $targetColor;
                $dirty = true;
            }

            if ($locked) {
                if ($placement->display_text !== $defaultText) {
                    $placement->display_text = $defaultText;
                    $dirty = true;
                }
            } else {
                $currentText = trim((string) $placement->display_text);
                if (
                    $currentText === ''
                    || ($prevCodeUpper !== null && strtoupper($currentText) === $prevCodeUpper)
                    || ($prevNameTrim !== null && $prevNameTrim !== '' && $currentText === $prevNameTrim)
                ) {
                    if ($placement->display_text !== $defaultText) {
                        $placement->display_text = $defaultText;
                        $dirty = true;
                    }
                }
            }

            if ($item->isFacility() && $resolvedFacilityShape !== null) {
                $isPictogram = $item->facilityType()?->isPictogramSymbol() ?? false;
                if ($isPictogram && $placement->shape_type !== $resolvedFacilityShape) {
                    $placement->shape_type = $resolvedFacilityShape;
                    if ($facilityIconDef !== null) {
                        $placement->width = $facilityIconDef->default_width;
                        $placement->height = $facilityIconDef->default_height;
                    }
                    $placement->z_index = $this->resolveZIndex($resolvedFacilityShape);
                    $dirty = true;
                }
            }

            if ($dirty) {
                $placement->save();
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * 既存登録コードをもとに、エリア別・設備種別別の「次の空きコード候補」を算出する
     *
     * @param  Collection<int, LayoutArea>  $areas
     * @return array{
     *   by_area: array<int, string>,
     *   by_facility_type: array<string, string>,
     *   default_booth: string
     * }
     */
    public function suggestNextCodes(LayoutMap $map, Collection $areas): array
    {
        $items = LayoutItem::query()
            ->where('layout_map_id', $map->id)
            ->get(['code', 'layout_area_id', 'item_type', 'category']);

        $allCodes = $items->pluck('code')->all();
        $existingUpper = $items->pluck('code')
            ->map(static fn (mixed $c): string => strtoupper(trim((string) $c)))
            ->flip()
            ->all();

        $byArea = [];
        foreach ($areas as $area) {
            $areaCodes = $items->where('layout_area_id', $area->id)
                ->where('item_type', LayoutItemType::Booth)
                ->pluck('code')
                ->all();
            $prefix = $this->inferAreaPrefix($area->name, $areaCodes);
            $byArea[$area->id] = $this->nextAvailableSequentialCode($prefix, $allCodes, $existingUpper, 2);
        }

        $byFacilityType = [];
        foreach (FacilityType::cases() as $fType) {
            $prefix = $fType->codePrefix();
            $byFacilityType[$fType->value] = $this->nextAvailableSequentialCode($prefix, $allCodes, $existingUpper, 2);
        }

        $defaultBooth = $this->nextAvailableSequentialCode('A', $allCodes, $existingUpper, 2);

        return [
            'by_area' => $byArea,
            'by_facility_type' => $byFacilityType,
            'default_booth' => $defaultBooth,
        ];
    }

    /**
     * 標準見本配置（JSON/Seeder）の1レコードに対して最も適切な未割当 LayoutItem を1:1で突合する
     *
     * @param  array<string, mixed>  $presetRow
     * @param  Collection<int, LayoutItem>  $layoutItems
     * @param  array<int, true>  $usedItemIds
     */
    public function matchLayoutItemForPreset(array $presetRow, Collection $layoutItems, array &$usedItemIds): ?LayoutItem
    {
        $displayText = trim((string) ($presetRow['display_text'] ?? ''));
        $normalizedUpper = strtoupper($displayText);
        $shapeType = (string) ($presetRow['shape_type'] ?? '');
        $compactText = preg_replace('/\s+/u', '', $displayText) ?? $displayText;

        $available = $layoutItems->filter(
            static fn (LayoutItem $item): bool => ! isset($usedItemIds[$item->id])
        );

        // 1. 識別コードの完全一致 (A01..A51, B01..B30, KC-01 等)
        if ($normalizedUpper !== '') {
            $exact = $available->first(
                static fn (LayoutItem $item): bool => strtoupper(trim((string) $item->code)) === $normalizedUpper
            );
            if ($exact !== null) {
                $usedItemIds[$exact->id] = true;

                return $exact;
            }
        }

        // 2. 給水設備 (水 / 水1..水5 → W-01..W-05)
        if ($shapeType === 'water_supply') {
            if (preg_match('/^水(\d+)$/u', $compactText, $m) === 1) {
                $targetCode = sprintf('W-%02d', (int) $m[1]);
                $byWaterCode = $available->first(
                    static fn (LayoutItem $item): bool => strtoupper((string) $item->code) === $targetCode
                );
                if ($byWaterCode !== null) {
                    $usedItemIds[$byWaterCode->id] = true;

                    return $byWaterCode;
                }
            }

            $nextWater = $available
                ->filter(static fn (LayoutItem $item): bool => $item->isFacility() && $item->category === FacilityType::WaterSupply->value)
                ->sortBy('code')
                ->first();
            if ($nextWater !== null) {
                $usedItemIds[$nextWater->id] = true;

                return $nextWater;
            }
        }

        // 3. トイレ・授乳室ピクトグラム
        $facilityMap = [
            'toilet_paid' => FacilityType::ToiletPaid->value,
            'toilet_free' => FacilityType::ToiletFree->value,
            'nursing_room' => FacilityType::NursingRoom->value,
        ];
        if (isset($facilityMap[$shapeType])) {
            $matchedFac = $available
                ->filter(static fn (LayoutItem $item): bool => $item->isFacility() && $item->category === $facilityMap[$shapeType])
                ->sortBy('code')
                ->first();
            if ($matchedFac !== null) {
                $usedItemIds[$matchedFac->id] = true;

                return $matchedFac;
            }
        }

        // 4. 名称・キーワードによる1:1突合（本陣・救護所・駐車場特設等）
        if ($compactText !== '' && $shapeType !== 'area_note') {
            $keywordCandidates = $this->extractMatchKeywords($compactText);
            foreach ($keywordCandidates as $kw) {
                $matched = $available->first(function (LayoutItem $item) use ($kw): bool {
                    $itemName = preg_replace('/\s+/u', '', (string) ($item->name ?: $item->vendor?->name ?? ''));

                    return $itemName !== '' && str_contains($itemName, $kw);
                });
                if ($matched !== null) {
                    $usedItemIds[$matched->id] = true;

                    return $matched;
                }
            }
        }

        return null;
    }

    /**
     * エリア名および既存コード群から採番プレフィックスを推論
     *
     * @param  array<int, string>  $areaCodes
     */
    protected function inferAreaPrefix(string $areaName, array $areaCodes): string
    {
        $counts = [];
        foreach ($areaCodes as $code) {
            if (preg_match('/^([A-Z]+-?)/i', trim($code), $m) === 1) {
                $prefix = strtoupper($m[1]);
                $counts[$prefix] = ($counts[$prefix] ?? 0) + 1;
            }
        }
        if ($counts !== []) {
            arsort($counts);

            return (string) array_key_first($counts);
        }

        if (str_contains($areaName, 'A列')) {
            return 'A';
        }
        if (str_contains($areaName, 'B列')) {
            return 'B';
        }
        if (str_contains($areaName, '北川')) {
            return 'KC-';
        }
        if (str_contains($areaName, 'S&S')) {
            return 'SS-';
        }
        if (str_contains($areaName, '税務署')) {
            return 'TAX-';
        }

        return 'SP-';
    }

    /**
     * プレフィックスに続く未使用の連番コードを生成
     *
     * @param  array<int, string>  $allCodes
     * @param  array<string, int|string>  $existingUpper
     */
    protected function nextAvailableSequentialCode(string $prefix, array $allCodes, array $existingUpper, int $padDigits): string
    {
        $maxNum = 0;
        $quotedPrefix = preg_quote($prefix, '/');
        foreach ($allCodes as $code) {
            if (preg_match('/^'.$quotedPrefix.'0*(\d+)$/i', trim($code), $m) === 1) {
                $num = (int) $m[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                }
            }
        }

        $next = $maxNum + 1;
        do {
            $candidate = $prefix.str_pad((string) $next, $padDigits, '0', STR_PAD_LEFT);
            $next++;
        } while (isset($existingUpper[strtoupper($candidate)]));

        return $candidate;
    }

    /**
     * プリセット名称から台帳突合用の正規化キーワード列を生成
     *
     * @return list<string>
     */
    protected function extractMatchKeywords(string $compactText): array
    {
        $halfWidth = mb_convert_kana($compactText, 'ask', 'UTF-8');
        $candidates = array_values(array_unique(array_filter([
            $compactText,
            $halfWidth,
        ])));

        $aliasMap = [
            'ハングリータイガー' => ['ハングリータイガー'],
            'ﾊﾝｸﾞﾘｰﾀｲｶﾞｰ' => ['ハングリータイガー'],
            '水浅青果' => ['水浅青果'],
            '横浜屋' => ['横浜屋'],
            'エデンの園' => ['横浜エデンの園', 'エデンの園'],
            '税理士会' => ['税理士会'],
            '防犯' => ['防犯啓発'],
            'フェイスペイント' => ['フェイスペイント'],
            'ﾌｪｲｽﾍﾟｲﾝﾄ' => ['フェイスペイント'],
            '白バイ' => ['白バイ'],
            'ミニバス' => ['ミニバス'],
            '歴史展示' => ['歴史展示'],
            '救護所' => ['救護所'],
            '本陣' => ['本陣'],
        ];

        foreach ($aliasMap as $needle => $targets) {
            if (str_contains($compactText, $needle) || str_contains($halfWidth, $needle)) {
                foreach ($targets as $t) {
                    $candidates[] = $t;
                }
            }
        }

        return array_values(array_unique($candidates));
    }
}
