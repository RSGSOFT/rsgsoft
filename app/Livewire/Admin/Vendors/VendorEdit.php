<?php

namespace App\Livewire\Admin\Vendors;

use App\Actions\Admin\Catalog\SaveVendor;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\SuggestsSlugs;
use App\Livewire\Admin\Forms\VendorForm;
use App\Models\Vendor;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
class VendorEdit extends Component
{
    use AuthorizesAdmin, SuggestsSlugs, WithFileUploads;

    #[Locked]
    public ?int $vendorId = null;

    public VendorForm $form;

    public function mount(?Vendor $vendor = null): void
    {
        $vendor = $vendor?->exists ? $vendor : null;
        $this->vendorId = $vendor?->getKey();
        $this->form->fillFrom($vendor);
    }

    public function removeLogo(): void
    {
        $this->form->logoUpload = null;
        $this->form->removeLogo = true;
    }

    public function save(SaveVendor $saveVendor): void
    {
        $this->form->validateFor($this->vendorId);

        $saveVendor->handle($this->vendor(), $this->form->payload(), $this->form->logoUpload, $this->form->removeLogo);

        session()->flash('admin.status', __('admin.common.saved'));

        $this->redirectRoute('admin.vendors.index');
    }

    public function render(): View
    {
        $vendor = $this->vendor();

        return view('livewire.admin.vendors.edit', ['vendor' => $vendor])
            ->title($vendor === null ? __('admin.vendors.create_title') : __('admin.vendors.edit_title', ['name' => $vendor->name]));
    }

    protected function vendor(): ?Vendor
    {
        return $this->vendorId === null ? null : Vendor::query()->findOrFail($this->vendorId);
    }
}
