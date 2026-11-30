<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Support\Facades\Auth;

/**
 * Re-checks admin access on every request to the component (initial render and each update).
 */
trait AuthorizesAdmin
{
    public function bootAuthorizesAdmin(): void
    {
        abort_unless(Auth::user()?->is_admin, 403);
    }
}
