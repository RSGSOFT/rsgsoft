<?php

namespace App\Livewire\Admin\Settings;

use App\Actions\Admin\SaveSiteSettings;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Forms\SettingsForm;
use App\Models\SiteSetting;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class SettingsEdit extends Component
{
    use AuthorizesAdmin;

    public SettingsForm $form;

    public bool $saved = false;

    public function mount(): void
    {
        $this->form->fillFrom(SiteSetting::current());
    }

    public function save(SaveSiteSettings $saveSiteSettings): void
    {
        $this->saved = false;
        $this->form->validateFor(null);

        $saveSiteSettings->handle($this->form->payload());

        $this->saved = true;
    }

    public function render(): View
    {
        return view('livewire.admin.settings.edit')->title(__('admin.settings.title'));
    }
}
