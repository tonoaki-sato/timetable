<?php

namespace App\Services;

use App\Enums\VisitorMap\VisitorCategoryIcon;
use App\Models\VisitorMap;
use App\Models\VisitorMapCategory;
use App\Repositories\Contracts\VisitorMapRepositoryInterface;

class VisitorMapCategoryService
{
    public function __construct(
        protected VisitorMapRepositoryInterface $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(VisitorMap $visitorMap, array $validated): VisitorMapCategory
    {
        return $this->repository->createCategory($visitorMap, [
            'code' => $validated['code'],
            'name' => $validated['name'],
            'color_hex' => $validated['color_hex'],
            'icon_key' => VisitorCategoryIcon::from((string) $validated['icon_key'])->value,
            'display_order' => (int) ($validated['display_order'] ?? 50),
            'is_visible_in_legend' => (bool) ($validated['is_visible_in_legend'] ?? true),
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(VisitorMapCategory $category, array $validated): VisitorMapCategory
    {
        return $this->repository->updateCategory($category, [
            'name' => $validated['name'],
            'color_hex' => $validated['color_hex'],
            'icon_key' => VisitorCategoryIcon::from((string) $validated['icon_key'])->value,
            'display_order' => (int) ($validated['display_order'] ?? $category->display_order),
            'is_visible_in_legend' => (bool) ($validated['is_visible_in_legend'] ?? $category->is_visible_in_legend),
        ]);
    }

    public function delete(VisitorMapCategory $category): void
    {
        $this->repository->deleteCategory($category);
    }
}
