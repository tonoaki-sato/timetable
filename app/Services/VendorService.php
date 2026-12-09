<?php

namespace App\Services;

use App\DTOs\VendorFilterDTO;
use App\Models\FestivalEdition;
use App\Models\Vendor;
use App\Models\VendorEvaluation;
use App\Models\VendorRelation;
use App\Repositories\Contracts\FestivalEditionRepositoryInterface;
use App\Repositories\Contracts\VendorEvaluationRepositoryInterface;
use App\Repositories\Contracts\VendorRelationRepositoryInterface;
use App\Repositories\Contracts\VendorRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class VendorService
{
    public function __construct(
        protected VendorRepositoryInterface $vendorRepository,
        protected VendorEvaluationRepositoryInterface $evaluationRepository,
        protected VendorRelationRepositoryInterface $relationRepository,
        protected FestivalEditionRepositoryInterface $editionRepository,
    ) {}

    /**
     * ページネーション一覧を取得
     */
    public function paginateVendors(VendorFilterDTO $filter): LengthAwarePaginator
    {
        return $this->vendorRepository->paginate($filter);
    }

    /**
     * 会員区分ごとの登録件数を取得
     *
     * @return array{all: int, member: int, general: int}
     */
    public function getCountsByMemberType(): array
    {
        return $this->vendorRepository->getCountsByMemberType();
    }

    /**
     * 相性設定・評価用セレクトデータを取得
     *
     * @return array{editions: Collection<int, FestivalEdition>, allVendors: Collection<int, Vendor>}
     */
    public function getMasterSelectOptions(): array
    {
        return [
            'editions' => $this->editionRepository->getAllWithCounts(),
            'allVendors' => $this->vendorRepository->getAllForSelect(),
        ];
    }

    /**
     * 出展・出店者を登録
     *
     * @param  array<string, mixed>  $data
     */
    public function createVendor(array $data): Vendor
    {
        return $this->vendorRepository->create($data);
    }

    /**
     * 出展・出店者を更新
     *
     * @param  array<string, mixed>  $data
     */
    public function updateVendor(Vendor $vendor, array $data): Vendor
    {
        return $this->vendorRepository->update($vendor, $data);
    }

    /**
     * 出展・出店者を削除
     */
    public function deleteVendor(Vendor $vendor): bool
    {
        return $this->vendorRepository->delete($vendor);
    }

    /**
     * 開催回別評価を登録・更新
     *
     * @param  array<string, mixed>  $data
     */
    public function saveEvaluation(Vendor $vendor, array $data): VendorEvaluation
    {
        return $this->evaluationRepository->upsertForEdition(
            $vendor->id,
            (int) $data['festival_edition_id'],
            [
                'grade' => $data['grade'],
                'issue_tags' => $data['issue_tags'] ?? [],
                'notes' => $data['notes'] ?? null,
            ]
        );
    }

    /**
     * 開催回別評価を削除
     */
    public function deleteEvaluation(VendorEvaluation $evaluation): bool
    {
        return $this->evaluationRepository->delete($evaluation);
    }

    /**
     * 出店者間の相性・配置関係を登録・更新
     *
     * @param  array<string, mixed>  $data
     */
    public function saveRelation(Vendor $vendor, array $data): VendorRelation
    {
        return $this->relationRepository->upsertPair(
            $vendor->id,
            (int) $data['related_vendor_id'],
            [
                'relation_type' => $data['relation_type'],
                'reason' => $data['reason'] ?? null,
            ]
        );
    }

    /**
     * 出店者間の相性・配置関係を削除
     */
    public function deleteRelation(VendorRelation $relation): bool
    {
        return $this->relationRepository->delete($relation);
    }
}
