<?php

namespace App\Actions\Admin\Catalog;

use App\Models\Category;
use App\Models\Feature;
use App\Models\FeatureGroup;
use App\Models\HardwareType;
use App\Models\Industry;
use App\Models\Integration;
use App\Models\Product;
use App\Models\Vendor;
use App\Services\CatalogCache;
use App\Support\Thumbnail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Deletes a catalog reference record unless related rows still point to it.
 * Products use soft deletes and are never blocked.
 *
 * Soft-deleted products count too: their foreign keys still exist (restrict), and pivot rows would be lost on cascade.
 */
class DeleteCatalogRecord
{
    public function __construct(private CatalogCache $catalogCache) {}

    /**
     * @throws DeletionBlocked
     */
    public function handle(Model $record): void
    {
        DB::transaction(function () use ($record): void {
            $record->newQuery()->whereKey($record->getKey())->lockForUpdate()->first();

            $reason = $this->blockedReason($record);

            if ($reason !== null) {
                throw new DeletionBlocked($reason);
            }

            $record->delete();
        });

        if ($record instanceof Vendor && $record->logo !== null) {
            Storage::disk('public')->delete([$record->logo, ...Thumbnail::variantPaths($record->logo)]);
        }

        $this->catalogCache->invalidate();
    }

    /**
     * A translated message explaining why the record can't be deleted, or null when it can.
     */
    public function blockedReason(Model $record): ?string
    {
        return match (true) {
            $record instanceof Vendor => $this->reasonFor($record->products()->withTrashed()->count(), 'admin.vendors.delete_blocked'),
            $record instanceof Category => $this->reasonFor($record->children()->count(), 'admin.categories.delete_blocked_children')
                ?? $this->reasonFor($record->products()->withTrashed()->count(), 'admin.categories.delete_blocked_products'),
            $record instanceof Industry => $this->reasonFor($record->products()->withTrashed()->count(), 'admin.industries.delete_blocked'),
            $record instanceof Integration => $this->reasonFor($record->products()->withTrashed()->count(), 'admin.integrations.delete_blocked'),
            $record instanceof HardwareType => $this->reasonFor($record->products()->withTrashed()->count(), 'admin.hardware_types.delete_blocked'),
            $record instanceof FeatureGroup => $this->reasonFor($record->features()->count(), 'admin.feature_groups.delete_blocked'),
            $record instanceof Feature => $this->reasonFor($record->products()->withTrashed()->count(), 'admin.feature_groups.feature_delete_blocked'),
            // Products are soft-deleted: leads, editions, pivots and files stay, and the product can be restored.
            $record instanceof Product => null,
            default => throw new InvalidArgumentException('Unsupported catalog record: '.$record::class),
        };
    }

    private function reasonFor(int $count, string $key): ?string
    {
        return $count > 0 ? __($key, ['count' => $count]) : null;
    }
}
