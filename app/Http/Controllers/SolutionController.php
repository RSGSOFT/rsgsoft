<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\SolutionSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Filters arrive in the query string and are normalized by SolutionFilters, not a Form Request:
 * an unknown value must be ignored silently, never answered with a validation redirect.
 */
class SolutionController extends Controller
{
    public function __construct(private SolutionSearch $search) {}

    public function index(Request $request): View|RedirectResponse
    {
        $categoryUrl = $this->search->categoryRedirect($request->query());

        if ($categoryUrl !== null) {
            return redirect()->to($categoryUrl, 301);
        }

        return $this->respond($request, null);
    }

    public function category(Request $request, Category $category): View|RedirectResponse
    {
        abort_unless($category->isPublic(), 404);

        return $this->respond($request, $category);
    }

    private function respond(Request $request, ?Category $category): View|RedirectResponse
    {
        $listing = $this->search->listing($request->query(), $category);

        if ($listing->isPastTheEnd()) {
            return redirect()->to($listing->lastPageUrl);
        }

        return view('pages.solutions.index', $listing->viewData());
    }
}
