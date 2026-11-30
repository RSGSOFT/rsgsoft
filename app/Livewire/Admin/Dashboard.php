<?php

namespace App\Livewire\Admin;

use App\Enums\LeadStatus;
use App\Services\LeadStats;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Dashboard extends Component
{
    /**
     * Re-check admin access inside the component (the route middleware covers the page load).
     */
    public function mount(): void
    {
        abort_unless(Auth::user()?->is_admin, 403);
    }

    public function render(LeadStats $leadStats): View
    {
        return view('livewire.admin.dashboard', [
            'leadSummary' => $leadStats->summary(),
            'latestLeads' => $leadStats->latest(5),
            'leadStatuses' => LeadStatus::cases(),
        ])->title(__('admin.dashboard.title'));
    }
}
