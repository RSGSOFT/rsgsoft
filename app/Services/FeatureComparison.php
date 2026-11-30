<?php

namespace App\Services;

use App\Models\Feature;
use App\Models\FeatureProduct;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Reads feature values for the compare page and product pages.
 * A feature without a feature_product row is "unknown", never "no".
 */
class FeatureComparison
{
    /**
     * Value of one feature for one product. Uses the loaded `features`
     * relation when present to avoid extra queries.
     */
    public function cell(Product $product, Feature|int $feature): FeatureCell
    {
        $featureId = $feature instanceof Feature ? $feature->getKey() : $feature;

        $related = $product->relationLoaded('features')
            ? $product->features->firstWhere('id', $featureId)
            : $product->features()->whereKey($featureId)->first();

        return $this->cellFromFeature($related);
    }

    /**
     * Matrix of cells keyed by feature id, then product id.
     *
     * @param  Collection<int, Product>  $products
     * @param  Collection<int, Feature>  $features
     * @return array<int, array<int, FeatureCell>>
     */
    public function matrix(Collection $products, Collection $features): array
    {
        $products = new EloquentCollection($products->values()->all());
        $products->loadMissing('features');

        $matrix = [];

        foreach ($features as $feature) {
            foreach ($products as $product) {
                $matrix[$feature->getKey()][$product->getKey()] = $this->cellFromFeature(
                    $product->features->firstWhere('id', $feature->getKey()),
                );
            }
        }

        return $matrix;
    }

    private function cellFromFeature(?Feature $related): FeatureCell
    {
        $pivot = $related?->pivot;

        if (! $pivot instanceof FeatureProduct || $pivot->value === null) {
            return FeatureCell::unknown();
        }

        return new FeatureCell($pivot->value, $pivot);
    }
}
