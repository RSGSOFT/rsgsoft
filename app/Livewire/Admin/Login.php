<?php

namespace App\Livewire\Admin;

use App\Actions\Admin\AttemptAdminLogin;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin-guest')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(): void
    {
        if (Auth::user()?->is_admin) {
            $this->redirectRoute('admin.dashboard');
        }
    }

    public function login(AttemptAdminLogin $attemptLogin): void
    {
        $attemptLogin->handle([
            'email' => $this->email,
            'password' => $this->password,
            'remember' => $this->remember,
        ], request());

        $this->reset('password');

        $this->redirectIntended(route('admin.dashboard'));
    }

    public function render(): View
    {
        return view('livewire.admin.login')
            ->title(__('admin.login.title'));
    }
}
