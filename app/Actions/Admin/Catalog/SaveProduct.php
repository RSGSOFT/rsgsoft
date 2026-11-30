<?php

namespace App\Actions\Admin\Catalog;

use App\Actions\Admin\Catalog\Concerns\FillsCatalogRecord;
use App\Enums\SalesModel;
use App\Models\Product;
use App\Services\CatalogCache;
use App\Support\Translations;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Creates or updates a product with its media, editions, relations, feature values and sales terms in one transaction.
 *
 * New files are written inside the transaction and removed again when it fails;
 * replaced or removed files are deleted only after it commits.
 */
class SaveProduct
{
    use FillsCatalogRecord;

    public function __construct(
        private SaveProductEditions $saveEditions,
        private SaveProductMedia $saveMedia,
        private CatalogCache $catalogCache,
    ) {}

    /**
     * @param  array{
     *     product: array<string, mixed>,
     *     industries: list<int>,
     *     integrations: array<int, array<string, string>>,
     *     hardware_types: array<int, array<string, string>>,
     *     features: array<int, array{value: string, note: array<string, string>}>,
     *     editions: list<array<string, mixed>>,
     *     images: list<array{id: ?int, upload: ?UploadedFile, alt: array<string, string>}>,
     *     brochure: ?UploadedFile,
     *     remove_brochure: bool,
     * }  $data  validated, normalized data from ProductForm::savePayload()
     */
    public function handle(?Product $product, array $data): Product
    {
        $product ??= new Product;
        $files = new ProductFiles;

        try {
            DB::transaction(function () use ($product, $data, $files): void {
                $this->fillRecord($product, $this->salesTerms($data['product']))->save();

                $this->saveMedia->handle($product, $data['images'], $data['brochure'], $data['remove_brochure'], $files);
                $this->saveEditions->handle($product, $data['editions']);

                $product->industries()->sync($data['industries']);
                $this->replaceNotedPivot($product->integrations(), $data['integrations']);
                $this->replaceNotedPivot($product->hardwareTypes(), $data['hardware_types']);
                $this->replaceFeatureValues($product, $data['features']);
            });
        } catch (Throwable $exception) {
            $files->discardStored();

            throw $exception;
        }

        $files->deleteObsolete();

        $this->catalogCache->invalidate();

        return $product;
    }

    /**
     * The referral link is kept only for referral products and the revenue share only for
     * revenue-share products; both are cleared otherwise. Commercial notes are kept for every model.
     *
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    private function salesTerms(array $product): array
    {
        if (! array_key_exists('sales_model', $product)) {
            return $product;
        }

        $model = $product['sales_model'] instanceof SalesModel
            ? $product['sales_model']
            : SalesModel::from((string) $product['sales_model']);

        $product['sales_model'] = $model->value;

        if ($model !== SalesModel::Referral) {
            $product['referral_url'] = null;
        }

        if ($model !== SalesModel::RevenueShare) {
            $product['revenue_share_percent'] = null;
        }

        return $product;
    }

    /**
     * Pivot rows with a translatable note are rewritten as plain JSON (null when every locale is blank).
     *
     * @param  BelongsToMany<*, Product, *>  $relation
     * @param  array<int, array<string, string>>  $notesById
     */
    private function replaceNotedPivot(BelongsToMany $relation, array $notesById): void
    {
        $relation->newPivotQuery()->delete();

        $rows = [];

        foreach ($notesById as $relatedId => $note) {
            $rows[] = [
                $relation->getForeignPivotKeyName() => $relation->getParent()->getKey(),
                $relation->getRelatedPivotKeyName() => $relatedId,
                'note' => Translations::toJson($note),
            ];
        }

        if ($rows !== []) {
            $relation->newPivotStatement()->insert($rows);
        }
    }

    /**
     * A feature without a value gets no row: "unknown", never "no".
     *
     * @param  array<int, array{value: string, note: array<string, string>}>  $values
     */
    private function replaceFeatureValues(Product $product, array $values): void
    {
        $relation = $product->features();
        $relation->newPivotQuery()->delete();

        $rows = [];

        foreach ($values as $featureId => $value) {
            $rows[] = [
                'product_id' => $product->getKey(),
                'feature_id' => $featureId,
                'value' => $value['value'],
                'note' => Translations::toJson($value['note']),
            ];
        }

        if ($rows !== []) {
            $relation->newPivotStatement()->insert($rows);
        }
    }
}
