<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Services\VendorDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function __construct(private VendorDirectory $directory) {}

    public function index(): View
    {
        return view('pages.vendors.index', $this->directory->listing());
    }

    /**
     * The vendor is read live, so a deactivated one is 404 at once. The view gets the VendorPage view model.
     */
    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $vendor = Vendor::query()->active()->where('slug', $slug)->firstOrFail();
        $page = $this->directory->page($vendor, $request->query());

        if ($page->isPastTheEnd()) {
            return redirect()->to($page->lastPageUrl);
        }

        return view('pages.vendors.show', ['page' => $page]);
    }
}
