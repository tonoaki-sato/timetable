<?php

namespace App\Repositories\Eloquent;

use App\DTOs\VendorFilterDTO;
use App\Models\Vendor;
use App\Repositories\Contracts\VendorRepositoryInterface;
use App\Support\TableQueryOptions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class VendorRepository implements VendorRepositoryInterface
{
    /**
     * 全出展・出店者一覧を取得
     */
    public function getAll(): Collection
    {
        return Vendor::with(['evaluations.festivalEdition', 'relations.relatedVendor'])
            ->orderBy('id', 'asc')
            ->get();
    }

    public function getAllForSelect(): Collection
    {
        return Vendor::query()
            ->select(['id', 'name', 'member_type'])
            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    public function getAllBasic(): Collection
    {
        return Vendor::orderBy('id', 'asc')->get();
    }

    /**
     * 出展・出店者一覧をページネーション取得
     */
    public function paginate(VendorFilterDTO $filter): LengthAwarePaginator
    {
        $query = Vendor::with([
            'evaluations.festivalEdition',
            'relations.relatedVendor',
            'inverseRelations.vendor',
        ]);

        if ($filter->search !== null && $filter->search !== '') {
            $search = '%'.$filter->search.'%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', $search)
                    ->orWhere('name_kana', 'like', $search)
                    ->orWhere('contact_person', 'like', $search)
                    ->orWhere('contact', 'like', $search)
                    ->orWhere('email', 'like', $search)
                    ->orWhere('roadside_landmark', 'like', $search);
            });
        }

        if ($filter->memberType !== null) {
            $query->where('member_type', $filter->memberType);
        }

        if ($filter->watchlisted === '1') {
            $query->where('is_watchlisted', true);
        } elseif ($filter->watchlisted === '0') {
            $query->where('is_watchlisted', false);
        }

        if ($filter->roadside === '1') {
            $query->where('is_roadside', true);
        }

        if ($filter->contactMethod !== null) {
            $query->where('contact_method', $filter->contactMethod);
        }

        $resolved = TableQueryOptions::resolveSort(
            $filter->sort,
            $filter->direction,
            ['id', 'name', 'name_kana', 'member_type', 'contact_person', 'contact'],
            'id',
            'asc',
        );

        return $query->orderBy($resolved['sort'], $resolved['direction'])
            ->orderBy('id', 'asc')
            ->paginate($filter->perPage)
            ->withQueryString();
    }

    /**
     * グローバル検索用のクイック検索
     */
    public function searchQuick(string $keyword, int $limit = 5): Collection
    {
        return Vendor::query()
            ->search($keyword)
            ->orderBy('name', 'asc')
            ->limit($limit)
            ->get();
    }

    /**
     * IDで出展・出店者を取得
     */
    public function findById(int $id): ?Vendor
    {
        return Vendor::with(['evaluations.festivalEdition', 'relations.relatedVendor'])->find($id);
    }

    /**
     * 出展・出店者を登録
     */
    public function create(array $data): Vendor
    {
        return Vendor::create($data);
    }

    /**
     * 出展・出店者を更新
     */
    public function update(Vendor $vendor, array $data): Vendor
    {
        $vendor->update($data);

        return $vendor->fresh(['evaluations.festivalEdition', 'relations.relatedVendor']);
    }

    public function updateWithoutReload(Vendor $vendor, array $data): Vendor
    {
        $vendor->update($data);

        return $vendor;
    }

    /**
     * 出展・出店者を削除
     */
    public function delete(Vendor $vendor): bool
    {
        return (bool) $vendor->delete();
    }
}
