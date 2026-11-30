<?php

namespace App\Support;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;

/**
 * Category choices for admin selects: top-level categories, each followed by its sub-categories.
 */
class CategoryOptions
{
    /**
     * @param  bool  $activeOnly  only active categories (plus $alsoInclude)
     * @param  ?int  $alsoInclude  a category to keep even when inactive (the record's current one)
     * @return list<array{id: int, label: string, active: bool, child: bool}>
     */
    public static function tree(bool $activeOnly = false, ?int $alsoInclude = null): array
    {
        $filter = function (Builder $query) use ($activeOnly, $alsoInclude): void {
            if (! $activeOnly) {
                return;
            }

            $query->where(function (Builder $query) use ($alsoInclude): void {
                $query->where('is_active', true);

                if ($alsoInclude !== null) {
                    $query->orWhere('id', $alsoInclude);
                }
            });
        };

        $categories = Category::query()->tap($filter)->orderBy('sort_order')->orderBy('id')->get();
        $children = $categories->whereNotNull('parent_id')->groupBy('parent_id');
        $options = [];

        foreach ($categories->whereNull('parent_id') as $parent) {
            $options[] = self::option($parent, false);

            foreach ($children->get($parent->getKey(), []) as $child) {
                $options[] = self::option($child, true);
            }
        }

        // Sub-categories whose parent was filtered out still need to be selectable.
        $listed = array_column($options, 'id');

        foreach ($categories->whereNotNull('parent_id') as $child) {
            if (! in_array($child->getKey(), $listed, true)) {
                $options[] = self::option($child, true);
            }
        }

        return $options;
    }

    /**
     * @return array{id: int, label: string, active: bool, child: bool}
     */
    private static function option(Category $category, bool $child): array
    {
        $label = (string) $category->name;

        return [
            'id' => (int) $category->getKey(),
            'label' => ($child ? '— ' : '').$label.($category->is_active ? '' : ' ('.__('admin.common.inactive').')'),
            'active' => (bool) $category->is_active,
            'child' => $child,
        ];
    }
}
