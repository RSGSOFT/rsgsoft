<?php

namespace App\Http\Controllers;

use App\Support\LeadContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function show(Request $request): View
    {
        return view('pages.contact', ['context' => LeadContext::fromRequest($request)]);
    }
}
