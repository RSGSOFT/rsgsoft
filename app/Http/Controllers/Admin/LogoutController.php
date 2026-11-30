<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\LogoutAdmin;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function __invoke(Request $request, LogoutAdmin $logout): RedirectResponse
    {
        $logout->handle($request);

        return redirect()->route('admin.login');
    }
}
