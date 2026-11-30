<?php

namespace App\Livewire\Admin\Settings;

use App\Actions\Admin\SavePrivacyPolicy;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Forms\PrivacyPolicyForm;
use App\Models\SiteSetting;
use App\Services\PrivacyPolicy;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class PrivacyPolicyEdit extends Component
{
    use AuthorizesAdmin;

    public PrivacyPolicyForm $form;

    public bool $saved = false;

    public function mount(): void
    {
        $this->form->fillFrom(SiteSetting::current());
    }

    public function save(SavePrivacyPolicy $savePrivacyPolicy): void
    {
        $this->saved = false;
        $this->form->validateFor(null);

        $savePrivacyPolicy->handle($this->form->payload());

        $this->saved = true;
    }

    public function render(): View
    {
        return view('livewire.admin.settings.privacy', [
            'published' => PrivacyPolicy::hasText(SiteSetting::current()),
        ])->title(__('admin.privacy.title'));
    }
}
