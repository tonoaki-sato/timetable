<?php

namespace App\Services\BoothFacility;

use App\Enums\BoothFacilityCategory;
use App\Models\Area;
use App\Models\BoothFacilityMaster;
use App\Models\FestivalEdition;
use App\Repositories\Contracts\BoothFacilityMasterRepositoryInterface;
use Illuminate\Support\Collection;

class BoothFacilityCodeSuggester
{
    public function __construct(
        protected BoothFacilityMasterRepositoryInterface $masterRepository,
    ) {}

    /**
     * エリア別・設備区分別の次期識別コード候補を算出
     *
     * @param  Collection<int, Area>  $areas
     * @return array{
     *   by_area: array<int|string, string>,
     *   by_category: array<string, string>,
     *   default_booth: string
     * }
     */
    public function suggestNextCodes(FestivalEdition $edition, Collection $areas): array
    {
        $masters = $this->masterRepository->getForFestivalEdition($edition->id);
        $usedCodes = $masters
            ->pluck('code')
            ->map(static fn (mixed $code): string => strtoupper(trim((string) $code)))
            ->filter()
            ->values()
            ->all();

        $byArea = [];
        foreach ($areas as $area) {
            $areaMasters = $masters->where('area_id', $area->id);
            $prefix = $this->inferAreaPrefix($area, $areaMasters);
            $byArea[(string) $area->id] = $this->nextAvailableSequentialCode($prefix, $usedCodes);
        }

        $byCategory = [];
        foreach (BoothFacilityCategory::facilityCases() as $category) {
            $byCategory[$category->value] = $this->nextAvailableSequentialCode($category->codePrefix(), $usedCodes);
        }

        $defaultBooth = $byArea[(string) ($areas->first()?->id ?? '')] ?? $this->nextAvailableSequentialCode('A', $usedCodes);

        return [
            'by_area' => $byArea,
            'by_category' => $byCategory,
            'default_booth' => $defaultBooth,
        ];
    }

    /**
     * エリア名称および既存登録コードからブース識別コード接頭辞を推測
     *
     * @param  Collection<int, BoothFacilityMaster>  $areaMasters
     */
    private function inferAreaPrefix(Area $area, Collection $areaMasters): string
    {
        foreach ($areaMasters as $master) {
            $code = strtoupper(trim((string) $master->code));
            if ($master->isBooth() && preg_match('/^([A-Z]+-?)\d/', $code, $matches) === 1) {
                return $matches[1];
            }
        }

        $name = trim((string) $area->name);
        if (str_contains($name, 'A') || str_contains($name, 'Ａ')) {
            return 'A';
        }
        if (str_contains($name, 'B') || str_contains($name, 'Ｂ')) {
            return 'B';
        }
        if (str_contains($name, '公園')) {
            return 'PARK-';
        }

        return 'SP-';
    }

    /**
     * 未使用の連番コード（2桁ゼロ埋め）を生成
     *
     * @param  list<string>  $usedCodes
     */
    private function nextAvailableSequentialCode(string $prefix, array $usedCodes): string
    {
        $upperPrefix = strtoupper($prefix);
        $maxNum = 0;

        foreach ($usedCodes as $code) {
            if (str_starts_with($code, $upperPrefix)) {
                $rest = substr($code, strlen($upperPrefix));
                if (preg_match('/^(\d+)/', $rest, $matches) === 1) {
                    $maxNum = max($maxNum, (int) $matches[1]);
                }
            }
        }

        $candidateNum = $maxNum + 1;
        while (true) {
            $candidate = $prefix.str_pad((string) $candidateNum, 2, '0', STR_PAD_LEFT);
            if (! in_array(strtoupper($candidate), $usedCodes, true)) {
                return $candidate;
            }
            $candidateNum++;
        }
    }
}
