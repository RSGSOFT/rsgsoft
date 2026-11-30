<?php

namespace App\Http\Controllers;

use App\Services\PrivacyPolicy;
use Illuminate\Contracts\View\View;

class PrivacyController extends Controller
{
    /**
     * 404 until the owner fills the policy in at /admin/privacy.
     */
    public function show(PrivacyPolicy $privacyPolicy): View
    {
        $policy = $privacyPolicy->forCurrentLocale();

        abort_if($policy === null, 404);

        return view('pages.privacy', ['policy' => $policy]);
    }
}
