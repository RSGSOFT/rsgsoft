<?php

namespace App\Livewire\Admin\HardwareTypes;

use App\Actions\Admin\Catalog\SaveHardwareType;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\SuggestsSlugs;
use App\Livewire\Admin\Forms\HardwareTypeForm;
use App\Models\HardwareType;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class HardwareTypeEdit extends Component
{
    use AuthorizesAdmin, SuggestsSlugs;

    #[Locked]
    public ?int $hardwareTypeId = null;

    public HardwareTypeForm $form;

    public function mount(?HardwareType $hardwareType = null): void
    {
        $hardwareType = $hardwareType?->exists ? $hardwareType : null;
        $this->hardwareTypeId = $hardwareType?->getKey();
        $this->form->fillFrom($hardwareType);
    }

    public function save(SaveHardwareType $saveHardwareType): void
    {
        $this->form->validateFor($this->hardwareTypeId);

        $saveHardwareType->handle($this->hardwareType(), $this->form->payload());

        session()->flash('admin.status', __('admin.common.saved'));

        $this->redirectRoute('admin.hardware-types.index');
    }

    public function render(): View
    {
        $hardwareType = $this->hardwareType();

        return view('livewire.admin.hardware-types.edit', ['hardwareType' => $hardwareType])
            ->title($hardwareType === null
                ? __('admin.hardware_types.create_title')
                : __('admin.hardware_types.edit_title', ['name' => $hardwareType->name]));
    }

    protected function hardwareType(): ?HardwareType
    {
        return $this->hardwareTypeId === null ? null : HardwareType::query()->findOrFail($this->hardwareTypeId);
    }
}
