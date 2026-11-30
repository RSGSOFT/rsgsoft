<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Allow only signed-in users with is_admin; guests go to the admin login page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort_if($request->expectsJson(), 401);

            return redirect()->guest(route('admin.login'));
        }

        abort_unless($user->is_admin, 403);

        return $next($request);
    }
}
