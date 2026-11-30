<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\RecordReferralClick;
use App\Models\Product;
use App\Services\ProductPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ProductController extends Controller
{
    /**
     * The view gets the ProductPage view model and never the model, so commercial terms can not reach Blade.
     */
    public function show(string $slug): View
    {
        $product = Product::query()->published()->forPage()->where('slug', $slug)->firstOrFail();

        return view('pages.products.show', ['page' => ProductPage::for($product)]);
    }

    /**
     * Eligible referral products count the click and go to the vendor. Any other published product (coming soon, not
     * referral, no safe link) goes to its own page with nothing counted; unpublished and unknown slugs are 404 (spec §5.11).
     */
    public function go(string $slug, RecordReferralClick $recordClick): RedirectResponse
    {
        $headers = ['X-Robots-Tag' => 'noindex, nofollow'];
        $target = $recordClick->handle($slug);

        if ($target !== null) {
            return redirect()->away($target, 302, $headers);
        }

        abort_unless(Product::query()->published()->where('slug', $slug)->exists(), 404);

        return redirect()->route('products.show', ['slug' => $slug], 302)->withHeaders($headers);
    }
}
