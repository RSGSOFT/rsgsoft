<?php

namespace Tests\Feature;

use App\Enums\LeadType;
use App\Models\Edition;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\LeadContext;
use App\Support\LeadLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LeadContextTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $query
     */
    private function context(array $query): LeadContext
    {
        return LeadContext::fromRequest(Request::create('/en/contact', 'GET', $query));
    }

    public function test_empty_query_gives_an_empty_context(): void
    {
        $context = $this->context([]);

        $this->assertNull($context->type);
        $this->assertNull($context->source);
        $this->assertNull($context->product);
        $this->assertNull($context->edition);
        $this->assertNull($context->vendor);
    }

    public function test_it_reads_what_lead_link_builds(): void
    {
        $edition = Edition::factory()->create();
        $product = $edition->product;

        URL::defaults(['locale' => 'en']);

        $url = LeadLink::to(LeadType::Price, 'product_plan', $product, $edition, $product->vendor);
        $context = LeadContext::fromRequest(Request::create($url));

        $this->assertSame(LeadType::Price, $context->type);
        $this->assertSame('product_plan', $context->source);
        $this->assertTrue($context->product->is($product));
        $this->assertTrue($context->edition->is($edition));
        $this->assertTrue($context->vendor->is($product->vendor));
    }

    public function test_unpublished_product_is_dropped_with_its_edition(): void
    {
        $edition = Edition::factory()->for(Product::factory()->draft())->create();

        $context = $this->context(['product' => $edition->product->slug, 'edition' => $edition->slug]);

        $this->assertNull($context->product);
        $this->assertNull($context->edition);
    }

    public function test_edition_of_another_product_is_dropped(): void
    {
        $product = Product::factory()->create();
        $foreign = Edition::factory()->create();

        $context = $this->context(['product' => $product->slug, 'edition' => $foreign->slug]);

        $this->assertTrue($context->product->is($product));
        $this->assertNull($context->edition);
    }

    public function test_edition_without_a_product_is_dropped(): void
    {
        $this->assertNull($this->context(['edition' => Edition::factory()->create()->slug])->edition);
    }

    public function test_vendor_of_the_product_wins_over_the_query(): void
    {
        $product = Product::factory()->create();
        $other = Vendor::factory()->create();

        $context = $this->context(['product' => $product->slug, 'vendor' => $other->slug]);

        $this->assertTrue($context->vendor->is($product->vendor));
    }

    public function test_vendor_alone_must_be_active(): void
    {
        $active = Vendor::factory()->create();
        $inactive = Vendor::factory()->inactive()->create();

        $this->assertTrue($this->context(['vendor' => $active->slug])->vendor->is($active));
        $this->assertNull($this->context(['vendor' => $inactive->slug])->vendor);
    }

    /**
     * @return array<string, array{mixed, ?string}>
     */
    public static function sources(): array
    {
        return [
            'valid' => ['card_price', 'card_price'],
            'digits' => ['cta_2', 'cta_2'],
            'fifty chars' => [str_repeat('a', 50), str_repeat('a', 50)],
            'fifty one chars' => [str_repeat('a', 51), null],
            'capitals' => ['Card', null],
            'dash' => ['card-price', null],
            'empty' => ['', null],
            'trailing newline' => ["card\n", null],
            'array' => [['card'], null],
        ];
    }

    #[DataProvider('sources')]
    public function test_source_is_checked(mixed $value, ?string $expected): void
    {
        $this->assertSame($expected, LeadContext::source($value));
    }

    public function test_array_values_are_ignored(): void
    {
        $context = $this->context(['type' => ['demo'], 'source' => ['a'], 'product' => ['b'], 'edition' => ['c'], 'vendor' => ['d']]);

        $this->assertNull($context->type);
        $this->assertNull($context->source);
        $this->assertNull($context->product);
        $this->assertNull($context->edition);
        $this->assertNull($context->vendor);
    }

    public function test_unknown_type_is_ignored(): void
    {
        $this->assertNull($this->context(['type' => 'vip'])->type);
    }

    public function test_oversized_and_broken_slugs_never_reach_the_database(): void
    {
        $this->assertNull($this->context(['product' => str_repeat('a', 300), 'vendor' => "\xFF"])->product);
        $this->assertNull($this->context(['vendor' => "\xFF"])->vendor);
    }
}
