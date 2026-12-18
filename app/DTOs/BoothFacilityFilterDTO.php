<?php

namespace App\DTOs;

use App\Enums\BoothFacilityCategory;
use App\Enums\ParticipationDay;

readonly class BoothFacilityFilterDTO
{
    public const int PER_PAGE = 50;

    /**
     * @param  list<string>|null  $categories  null=全区分表示, []=全解除(0件), 非空配列=指定区分のみ表示
     */
    public function __construct(
        public ?array $categories = null,
        public ?int $areaId = null,
        public ?string $participationDays = null,
        public ?string $search = null,
        public ?string $sort = null,
        public ?string $direction = null,
    ) {}

    /**
     * リクエスト等の配列データからインスタンスを生成
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $categories = self::parseCategories($data['categories'] ?? null);

        $participationDays = isset($data['participation_days']) && in_array($data['participation_days'], ParticipationDay::values(), true)
            ? (string) $data['participation_days']
            : null;

        return new self(
            categories: $categories,
            areaId: isset($data['area_id']) && $data['area_id'] !== '' ? (int) $data['area_id'] : null,
            participationDays: $participationDays,
            search: isset($data['search']) && $data['search'] !== '' ? (string) $data['search'] : null,
            sort: isset($data['sort']) && $data['sort'] !== '' ? (string) $data['sort'] : null,
            direction: isset($data['direction']) && $data['direction'] !== '' ? (string) $data['direction'] : null,
        );
    }

    /**
     * 指定区分が選択中（表示対象）かどうかを判定
     */
    public function isCategorySelected(BoothFacilityCategory $category): bool
    {
        return $this->categories === null || in_array($category->value, $this->categories, true);
    }

    /**
     * 区分が全解除（0件表示）状態かどうかを判定
     */
    public function isNoneSelected(): bool
    {
        return $this->categories === [];
    }

    /**
     * クエリパラメータ用の区分文字列を取得（全選択時は null、全解除時は 'none'）
     */
    public function categoriesQueryValue(): ?string
    {
        if ($this->categories === null) {
            return null;
        }

        if ($this->categories === []) {
            return 'none';
        }

        return implode(',', $this->categories);
    }

    /**
     * いずれかの絞り込み条件が有効かどうかを判定
     */
    public function hasActiveFilters(): bool
    {
        return $this->categories !== null
            || $this->areaId !== null
            || $this->participationDays !== null
            || $this->search !== null;
    }

    /**
     * 編集・削除後のリダイレクト時に引き継ぐクエリ配列を生成
     *
     * @return array<string, string>
     */
    public function toReturnQuery(?int $page = null): array
    {
        $query = [];

        $categoriesQuery = $this->categoriesQueryValue();
        if ($categoriesQuery !== null) {
            $query['categories'] = $categoriesQuery;
        }

        if ($this->areaId !== null) {
            $query['area_id'] = (string) $this->areaId;
        }

        if ($this->participationDays !== null) {
            $query['participation_days'] = $this->participationDays;
        }

        if ($this->search !== null) {
            $query['search'] = $this->search;
        }

        if ($this->sort !== null) {
            $query['sort'] = $this->sort;
        }

        if ($this->direction !== null) {
            $query['direction'] = $this->direction;
        }

        if ($page !== null && $page > 1) {
            $query['page'] = (string) $page;
        }

        return $query;
    }

    /**
     * @return list<string>|null
     */
    protected static function parseCategories(mixed $raw): ?array
    {
        if ($raw === 'none') {
            return [];
        }

        $items = null;
        if (is_string($raw) && trim($raw) !== '') {
            $items = explode(',', $raw);
        } elseif (is_array($raw)) {
            $items = $raw;
        }

        if ($items === null) {
            return null;
        }

        $allowed = BoothFacilityCategory::values();
        $valid = [];
        foreach ($items as $item) {
            if (! is_string($item)) {
                continue;
            }
            $trimmed = trim($item);
            if ($trimmed !== '' && in_array($trimmed, $allowed, true)) {
                $valid[] = $trimmed;
            }
        }

        $valid = array_values(array_unique($valid));

        if ($valid === [] || count($valid) === count(BoothFacilityCategory::cases())) {
            return null;
        }

        return $valid;
    }
}
