<?php

namespace App\Actions\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutAdmin
{
    /**
     * Sign the user out, drop the session and issue a new CSRF token.
     */
    public function handle(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
