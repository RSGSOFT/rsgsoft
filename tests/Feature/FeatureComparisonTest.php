<?php

namespace Tests\Feature;

use App\Enums\FeatureValue;
use App\Models\Feature;
use App\Models\Product;
use App\Services\FeatureComparison;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FeatureComparisonTest extends TestCase
{
    use RefreshDatabase;

    private FeatureComparison $comparison;

    protected function setUp(): void
    {
        parent::setUp();

        $this->comparison = new FeatureComparison;
    }

    public function test_missing_row_is_unknown_not_no(): void
    {
        $product = Product::factory()->create();
        $feature = Feature::factory()->create();

        $cell = $this->comparison->cell($product, $feature);

        $this->assertTrue($cell->isUnknown());
        $this->assertNull($cell->value);
        $this->assertFalse($cell->is(FeatureValue::No));
        $this->assertSame('—', $cell->label());
        $this->assertNull($cell->note());
    }

    public function test_explicit_no_is_no(): void
    {
        $product = Product::factory()->create();
        $feature = Feature::factory()->create();
        $product->features()->attach($feature, ['value' => FeatureValue::No]);

        $cell = $this->comparison->cell($product, $feature->id);

        $this->assertFalse($cell->isUnknown());
        $this->assertTrue($cell->is(FeatureValue::No));
        app()->setLocale('en');
        $this->assertSame('No', $cell->label());
    }

    public function test_cell_returns_value_and_translated_note(): void
    {
        $product = Product::factory()->create();
        $feature = Feature::factory()->create();
        $product->features()->attach($feature, [
            'value' => FeatureValue::Partial,
            'note' => ['ru' => 'Только в Business', 'en' => 'Business plan only'],
        ]);

        $cell = $this->comparison->cell($product->load('features'), $feature);

        $this->assertTrue($cell->is(FeatureValue::Partial));
        $this->assertSame('Business plan only', $cell->note('en'));
        $this->assertSame('Только в Business', $cell->note('ru'));
    }

    public function test_matrix_marks_unknown_cells_and_avoids_n_plus_one(): void
    {
        [$a, $b, $c] = Product::factory()->count(3)->create()->all();
        [$offline, $loyalty] = Feature::factory()->count(2)->create()->all();
        $a->features()->attach($offline, ['value' => FeatureValue::Yes]);
        $b->features()->attach($offline, ['value' => FeatureValue::No]);
        $a->features()->attach($loyalty, ['value' => FeatureValue::Addon]);

        $products = Product::query()->whereKey([$a->id, $b->id, $c->id])->get();

        DB::enableQueryLog();
        $matrix = $this->comparison->matrix($products, collect([$offline, $loyalty]));
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(1, $queries);
        $this->assertTrue($matrix[$offline->id][$a->id]->is(FeatureValue::Yes));
        $this->assertTrue($matrix[$offline->id][$b->id]->is(FeatureValue::No));
        $this->assertTrue($matrix[$offline->id][$c->id]->isUnknown());
        $this->assertTrue($matrix[$loyalty->id][$a->id]->is(FeatureValue::Addon));
        $this->assertTrue($matrix[$loyalty->id][$b->id]->isUnknown());
        $this->assertTrue($matrix[$loyalty->id][$c->id]->isUnknown());
    }
}
