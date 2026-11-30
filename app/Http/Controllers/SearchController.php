<?php

namespace App\Http\Controllers;

use App\Services\SiteSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function show(Request $request, SiteSearch $search): View
    {
        $query = $search->normalize($request->query('q'));

        return view('pages.search', [
            'query' => $query,
            'groups' => $search->search($query),
        ]);
    }
}
