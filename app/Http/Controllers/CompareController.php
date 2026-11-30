<?php

namespace App\Http\Controllers;

use App\Services\ComparePage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CompareController extends Controller
{
    /**
     * The URL is the source of truth for what is shown. The view gets the ComparePage view model and never a model.
     */
    public function show(Request $request): View
    {
        return view('pages.compare', ['page' => ComparePage::for($request->query('p'))]);
    }
}
