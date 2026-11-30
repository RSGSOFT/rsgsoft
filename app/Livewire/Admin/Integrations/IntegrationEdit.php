<?php

namespace App\Livewire\Admin\Integrations;

use App\Actions\Admin\Catalog\SaveIntegration;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\SuggestsSlugs;
use App\Livewire\Admin\Forms\IntegrationForm;
use App\Models\Integration;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class IntegrationEdit extends Component
{
    use AuthorizesAdmin, SuggestsSlugs;

    #[Locked]
    public ?int $integrationId = null;

    public IntegrationForm $form;

    public function mount(?Integration $integration = null): void
    {
        $integration = $integration?->exists ? $integration : null;
        $this->integrationId = $integration?->getKey();
        $this->form->fillFrom($integration);
    }

    public function save(SaveIntegration $saveIntegration): void
    {
        $this->form->validateFor($this->integrationId);

        $saveIntegration->handle($this->integration(), $this->form->payload());

        session()->flash('admin.status', __('admin.common.saved'));

        $this->redirectRoute('admin.integrations.index');
    }

    public function render(): View
    {
        $integration = $this->integration();

        return view('livewire.admin.integrations.edit', ['integration' => $integration])
            ->title($integration === null
                ? __('admin.integrations.create_title')
                : __('admin.integrations.edit_title', ['name' => $integration->name]));
    }

    protected function integration(): ?Integration
    {
        return $this->integrationId === null ? null : Integration::query()->findOrFail($this->integrationId);
    }
}
