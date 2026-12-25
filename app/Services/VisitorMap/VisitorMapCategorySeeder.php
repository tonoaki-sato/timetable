<?php

namespace App\Services\VisitorMap;

use App\Enums\VisitorMap\VisitorCategoryIcon;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;
use Illuminate\Support\Collection;

class VisitorMapCategorySeeder
{
    /**
     * 標準カテゴリ定義
     *
     * @var list<array{code: string, name: string, color_hex: string, icon_key: VisitorCategoryIcon, display_order: int}>
     */
    private const array DEFAULT_CATEGORIES = [
        ['code' => 'outdoor_cooking', 'name' => '屋外調理', 'color_hex' => '#D9532F', 'icon_key' => VisitorCategoryIcon::Cooking, 'display_order' => 10],
        ['code' => 'cooked_food', 'name' => '食品・飲料', 'color_hex' => '#15803D', 'icon_key' => VisitorCategoryIcon::Food, 'display_order' => 20],
        ['code' => 'general_goods', 'name' => '雑貨・体験', 'color_hex' => '#0369A1', 'icon_key' => VisitorCategoryIcon::Goods, 'display_order' => 30],
        ['code' => 'corporate_kc', 'name' => 'キッチンカー・企業', 'color_hex' => '#EA580C', 'icon_key' => VisitorCategoryIcon::KitchenCar, 'display_order' => 40],
        ['code' => 'special_event', 'name' => '特設展示・イベント', 'color_hex' => '#7C3AED', 'icon_key' => VisitorCategoryIcon::Event, 'display_order' => 50],
    ];

    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
    ) {}

    /**
     * 標準5カテゴリが存在することを保証し code => model マップを返す
     *
     * @return Collection<string, VisitorMapCategory>
     */
    public function ensureDefaultCategories(VisitorMap $visitorMap): Collection
    {
        $existing = $visitorMap->categories()->get()->keyBy('code');

        foreach (self::DEFAULT_CATEGORIES as $def) {
            if (! $existing->has($def['code'])) {
                $created = $this->repository->createCategory($visitorMap, [
                    'code' => $def['code'],
                    'name' => $def['name'],
                    'color_hex' => $def['color_hex'],
                    'icon_key' => $def['icon_key'],
                    'display_order' => $def['display_order'],
                    'is_visible_in_legend' => true,
                ]);
                $existing->put($def['code'], $created);
            }
        }

        return $existing;
    }
}
