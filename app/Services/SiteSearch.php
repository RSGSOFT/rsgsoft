<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Support\Arr;

/**
 * Search across the public site, in the current locale. Compares in PHP: translated columns are JSON with escaped
 * Unicode, so SQL LIKE can't find Cyrillic text there, and the catalog is small enough to read in full.
 */
class SiteSearch
{
    public const MIN_LENGTH = 2;

    public const MAX_LENGTH = 100;

    /**
     * Static pages: route name => translation files that hold the page text.
     *
     * @var array<string, array{title: string, description: string, files: list<string>}>
     */
    private const PAGES = [
        'services' => ['title' => 'ui.nav.services', 'description' => 'services.meta.description', 'files' => ['services']],
        'auto-id' => ['title' => 'ui.nav.auto_id', 'description' => 'auto_id.meta.description', 'files' => ['auto_id']],
        'startup' => ['title' => 'ui.nav.startup', 'description' => 'startup.meta.description', 'files' => ['startup']],
        'contact' => ['title' => 'ui.nav.contact', 'description' => 'lead_form.page.lead', 'files' => ['lead_form.page']],
    ];

    /**
     * Whitespace collapsed and length capped. Anything but a string (`?q[]=x`) is an empty query.
     */
    public function normalize(mixed $query): string
    {
        if (! is_string($query)) {
            return '';
        }

        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $query)), 0, self::MAX_LENGTH);
    }

    /**
     * @return array<string, list<array{title: string, url: string, text: ?string}>> Results by group, empty groups left out.
     */
    public function search(string $query): array
    {
        if (mb_strlen($query) < self::MIN_LENGTH) {
            return [];
        }

        $terms = explode(' ', $query);

        return array_filter([
            'products' => $this->products($terms),
            'vendors' => $this->vendors($terms),
            'categories' => $this->categories($terms),
            'pages' => $this->pages($terms),
        ]);
    }

    /**
     * @param  list<string>  $terms
     * @return list<array{title: string, url: string, text: ?string}>
     */
    private function products(array $terms): array
    {
        return Product::query()->published()->ordered()->with(['vendor', 'category'])->get()
            ->filter(fn (Product $product): bool => $this->matches($terms, [
                $product->name, $product->vendor->name, $product->category->name, $product->tagline, $product->description,
            ]))
            ->map(fn (Product $product): array => [
                'title' => $product->name,
                'url' => route('products.show', ['slug' => $product->slug]),
                'text' => $product->tagline,
            ])
            ->values()->all();
    }

    /**
     * @param  list<string>  $terms
     * @return list<array{title: string, url: string, text: ?string}>
     */
    private function vendors(array $terms): array
    {
        return Vendor::query()->active()->get()
            ->filter(fn (Vendor $vendor): bool => $this->matches($terms, [$vendor->name, $vendor->description]))
            ->map(fn (Vendor $vendor): array => [
                'title' => $vendor->name,
                'url' => route('vendors.show', ['slug' => $vendor->slug]),
                'text' => null,
            ])
            ->values()->all();
    }

    /**
     * @param  list<string>  $terms
     * @return list<array{title: string, url: string, text: ?string}>
     */
    private function categories(array $terms): array
    {
        $categories = Category::query()->active()->get();
        $activeIds = $categories->modelKeys();

        return $categories
            ->filter(fn (Category $category): bool => $category->parent_id === null || in_array($category->parent_id, $activeIds, true))
            ->filter(fn (Category $category): bool => $this->matches($terms, [$category->name, $category->description]))
            ->map(fn (Category $category): array => [
                'title' => $category->name,
                'url' => route('solutions.category', ['category' => $category->slug]),
                'text' => null,
            ])
            ->values()->all();
    }

    /**
     * @param  list<string>  $terms
     * @return list<array{title: string, url: string, text: ?string}>
     */
    private function pages(array $terms): array
    {
        $results = [];

        foreach (self::PAGES as $route => $page) {
            $texts = [__($page['title'])];

            foreach ($page['files'] as $file) {
                $strings = array_filter(Arr::flatten((array) __($file)), 'is_string');
                $texts = [...$texts, ...array_filter($strings, fn (string $text): bool => ! str_contains($text, '[PLACEHOLDER'))];
            }

            if ($this->matches($terms, $texts)) {
                $results[] = ['title' => __($page['title']), 'url' => route($route), 'text' => __($page['description'])];
            }
        }

        return $results;
    }

    /**
     * Every word has to appear somewhere in the texts, in any letter case.
     *
     * @param  list<string>  $terms
     * @param  array<int, string|null>  $texts
     */
    private function matches(array $terms, array $texts): bool
    {
        $haystack = implode(' ', array_filter($texts, 'is_string'));

        foreach ($terms as $term) {
            if (mb_stripos($haystack, $term) === false) {
                return false;
            }
        }

        return true;
    }
}
