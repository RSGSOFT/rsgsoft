<?php

namespace App\Actions\Admin\Catalog;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Models\Edition;
use App\Models\Product;
use Illuminate\Support\Arr;

/**
 * Replaces the editions of a product with the given list (in display order).
 * Must run inside the product save transaction.
 */
class SaveProductEditions
{
    use FillsCatalogRecord;

    /**
     * Editions missing from the list are deleted (leads keep the product, their edition link becomes null).
     *
     * @param  list<array<string, mixed>>  $rows  validated, normalized rows from ProductForm
     */
    public function handle(Product $product, array $rows): void
    {
        $existing = Edition::query()->where('product_id', $product->getKey())->get()->keyBy('id');
        $keptIds = array_values(array_filter(array_map(fn (array $row): ?int => $row['id'] ?? null, $rows)));

        Edition::query()
            ->where('product_id', $product->getKey())
            ->whereNotIn('id', $keptIds)
            ->delete();

        // Free the slugs that change first, so two editions can swap slugs without hitting the unique index.
        foreach ($rows as $row) {
            $edition = $row['id'] !== null ? $existing->get($row['id']) : null;

            if ($edition !== null && $edition->slug !== $row['slug']) {
                Edition::query()->whereKey($edition->getKey())->update(['slug' => '__moving-'.$edition->getKey()]);
                $edition->slug = '__moving-'.$edition->getKey();
                $edition->syncOriginalAttribute('slug');
            }
        }

        foreach ($rows as $row) {
            $edition = $row['id'] !== null ? $existing->get($row['id']) : null;
            $edition ??= new Edition;

            $includes = Arr::pull($row, 'includes');
            unset($row['id']);

            $this->fillRecord($edition, $row);
            $this->applyIncludes($edition, is_array($includes) ? $includes : []);
            $edition->product_id = $product->getKey();
            $edition->save();
        }
    }

    /**
     * @param  array<string, list<string>>  $includes  lines per locale
     */
    private function applyIncludes(Edition $edition, array $includes): void
    {
        $clean = array_filter($includes, fn (mixed $lines): bool => is_array($lines) && $lines !== []);

        if ($clean === []) {
            $edition->forgetTranslations('includes', asNull: true);

            return;
        }

        $edition->replaceTranslations('includes', $clean);
    }
}
