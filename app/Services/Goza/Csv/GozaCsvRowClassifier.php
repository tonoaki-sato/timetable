<?php

namespace App\Services\Goza\Csv;

use App\Enums\Goza\GozaBoothCategory;
use App\Enums\Goza\GozaFireUsageType;
use App\Enums\Goza\GozaFoodHygieneType;
use App\Enums\Goza\GozaItemRole;
use App\Models\GozaItem;

class GozaCsvRowClassifier
{
    /**
     * @return array{0: GozaBoothCategory, 1: GozaFoodHygieneType}
     */
    public function resolveBoothCategoryAndHygiene(string $raw): array
    {
        if (str_contains($raw, 'C') || str_contains($raw, '現地') || str_contains($raw, '調理') || str_contains($raw, '区分B')) {
            return [GozaBoothCategory::FoodOnsiteCooking, GozaFoodHygieneType::OnsiteCooking];
        }

        if (str_contains($raw, 'B') || str_contains($raw, '仕入') || str_contains($raw, '食品') || str_contains($raw, '区分A')) {
            return [GozaBoothCategory::FoodPrepackaged, GozaFoodHygieneType::Prepackaged];
        }

        return [GozaBoothCategory::General, GozaFoodHygieneType::None];
    }

    public function resolveFireUsageType(string $heatingRaw): GozaFireUsageType
    {
        $trimmed = trim($heatingRaw);
        if ($trimmed === '' || preg_match('/^(なし|無し|無|使用しない|なし（.*）)$/u', $trimmed) === 1) {
            return GozaFireUsageType::None;
        }

        $hasFireKeywords = preg_match('/ガス|コンロ|プロパン|LP|カセット|炭|七輪|火気|バーナー|フライヤー|発電機/u', $trimmed) === 1;
        $hasElectricKeywords = preg_match('/電気|IH|かき氷|ホットプレート|電子レンジ|保温器|コーヒー/u', $trimmed) === 1;

        if ($hasElectricKeywords && ! $hasFireKeywords) {
            return GozaFireUsageType::ElectricityOnly;
        }

        return GozaFireUsageType::Fire;
    }

    public function detectTestCandidate(string ...$values): bool
    {
        foreach ($values as $value) {
            if ($value === '') {
                continue;
            }
            $lower = mb_strtolower($value, 'UTF-8');
            $cleaned = preg_replace('/テスト(?:申込|申し込み|送信)?では(?:あり|ござい)ません|テストではない/u', '', $lower) ?? $lower;

            if (preg_match('/テスト|てすと|test|ダミー|dummy|動作確認/u', $cleaned) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * CSV行のレンタル小計から最も整合するウエイト貸出単価品目を自動判定する（4個セット 1,000円 / 単品 250円 等）
     *
     * @param  array<int, GozaItem>  $weightItems
     * @param  array<string, GozaItem>  $rentalItemsByRole
     */
    public function resolveWeightRentalItemForCsvRow(
        array $weightItems,
        int $weightQty,
        int $tarpQty,
        int $tableQty,
        int $chairQty,
        array $rentalItemsByRole,
        ?int $csvRentalFee,
    ): ?GozaItem {
        if ($weightItems === []) {
            return null;
        }

        if ($weightQty > 0 && $csvRentalFee !== null) {
            $otherRentalSubtotal =
                ($tarpQty * (int) ($rentalItemsByRole[GozaItemRole::TarpTent->value]->unit_price ?? 0))
                + ($tableQty * (int) ($rentalItemsByRole[GozaItemRole::Table->value]->unit_price ?? 0))
                + ($chairQty * (int) ($rentalItemsByRole[GozaItemRole::Chair->value]->unit_price ?? 0));

            $impliedWeightFee = $csvRentalFee - $otherRentalSubtotal;
            $matched = array_values(array_filter(
                $weightItems,
                static fn (GozaItem $item): bool => ($weightQty * (int) $item->unit_price) === $impliedWeightFee
            ));

            if ($matched !== []) {
                foreach ($matched as $item) {
                    if ((int) $item->unit_pack_size === 4) {
                        return $item;
                    }
                }

                return $matched[0];
            }
        }

        foreach ($weightItems as $item) {
            if ((int) $item->unit_pack_size === 4) {
                return $item;
            }
        }

        return $weightItems[0];
    }

    /**
     * @return array<int, string>
     */
    public function buildRowWarnings(
        ?string $phone,
        string $proxyName,
        int $tarpQty,
        int $weightQty,
        ?GozaItem $weightItem,
        ?GozaItem $singleWeightItem,
        string $memo,
        ?int $csvBoothFee,
        int $calculatedBoothFee,
        ?int $csvRentalFee,
        int $calculatedRentalFee,
        ?int $csvTotalFee,
        int $calculatedTotalFee,
        bool $isDuplicateInDb,
        bool $isDuplicateInFile,
    ): array {
        $warnings = [];

        if ($isDuplicateInDb) {
            $warnings[] = '同一外部IDが既に取り込み済みのため重複スキップ対象です';
        } elseif ($isDuplicateInFile) {
            $warnings[] = '同じCSVファイル内に同一外部IDが重複しています';
        }

        if ($phone === null) {
            $warnings[] = '電話番号が空欄です';
        }

        $digitsInProxy = preg_replace('/\D/', '', $proxyName) ?? '';
        if ($proxyName !== '' && strlen($digitsInProxy) >= 8) {
            $warnings[] = '代理者欄に電話番号らしき数値が入力されています（要確認）';
        }

        if ($tarpQty > 0 && $weightQty === 0) {
            $unitHint = $weightItem !== null
                ? "（現行単位: {$weightItem->unit_label} / 1{$weightItem->unit_label}=実数{$weightItem->unit_pack_size}）"
                : '';
            $warnings[] = "タープテント希望ありですがウエイト数量が0です{$unitHint}";
        } elseif (
            $weightQty > 0
            && $weightItem !== null
            && $weightItem->unit_pack_size > 1
            && ($weightQty >= 20 || ($weightQty >= 4 && ($tarpQty === 0 || $weightQty > $tarpQty * 2)))
        ) {
            $actualCount = $weightQty * $weightItem->unit_pack_size;
            $weightSubtotal = number_format($weightQty * (int) $weightItem->unit_price);
            $singleHint = $singleWeightItem !== null
                ? "単品（{$weightQty}{$singleWeightItem->unit_label}＝".number_format($weightQty * (int) $singleWeightItem->unit_price).'円）'
                : "単品（{$weightQty}個）";
            $warnings[] = "ウエイト申込 {$weightQty}{$weightItem->unit_label}（実数換算 {$actualCount}個 / {$weightSubtotal}円）— {$singleHint}のつもりで誤入力していないか確認してください";
        }

        if ($memo !== '' && preg_match('/混在|複数|2区分|半区画|0\.5|テーブル|キャンセル/u', $memo) === 1) {
            $warnings[] = 'ご相談メモに区分混在・区画調整等の要望があります（取込後に明細補完推奨）';
        }

        $hasSubtotalDiff = false;
        if ($csvBoothFee !== null && $csvBoothFee !== $calculatedBoothFee) {
            $diff = $calculatedBoothFee - $csvBoothFee;
            $sign = $diff > 0 ? '+' : '';
            $warnings[] = "出店料再計算差異あり（CSV: {$csvBoothFee}円 vs 計算: {$calculatedBoothFee}円 / {$sign}{$diff}円）";
            $hasSubtotalDiff = true;
        }
        if ($csvRentalFee !== null && $csvRentalFee !== $calculatedRentalFee) {
            $diff = $calculatedRentalFee - $csvRentalFee;
            $sign = $diff > 0 ? '+' : '';
            $warnings[] = "レンタル料再計算差異あり（CSV: {$csvRentalFee}円 vs 計算: {$calculatedRentalFee}円 / {$sign}{$diff}円）";
            $hasSubtotalDiff = true;
        }
        if (! $hasSubtotalDiff && $csvTotalFee !== null && $csvTotalFee !== $calculatedTotalFee) {
            $diff = $calculatedTotalFee - $csvTotalFee;
            $sign = $diff > 0 ? '+' : '';
            $warnings[] = "合計金額再計算差異あり（CSV: {$csvTotalFee}円 vs 計算: {$calculatedTotalFee}円 / {$sign}{$diff}円）";
        }

        return $warnings;
    }
}
