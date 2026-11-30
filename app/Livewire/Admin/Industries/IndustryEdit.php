<?php

namespace App\Livewire\Admin\Industries;

use App\Actions\Admin\Catalog\SaveIndustry;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\SuggestsSlugs;
use App\Livewire\Admin\Forms\IndustryForm;
use App\Models\Industry;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class IndustryEdit extends Component
{
    use AuthorizesAdmin, SuggestsSlugs;

    #[Locked]
    public ?int $industryId = null;

    public IndustryForm $form;

    public function mount(?Industry $industry = null): void
    {
        $industry = $industry?->exists ? $industry : null;
        $this->industryId = $industry?->getKey();
        $this->form->fillFrom($industry);
    }

    public function save(SaveIndustry $saveIndustry): void
    {
        $this->form->validateFor($this->industryId);

        $saveIndustry->handle($this->industry(), $this->form->payload());

        session()->flash('admin.status', __('admin.common.saved'));

        $this->redirectRoute('admin.industries.index');
    }

    public function render(): View
    {
        $industry = $this->industry();

        return view('livewire.admin.industries.edit', ['industry' => $industry])
            ->title($industry === null
                ? __('admin.industries.create_title')
                : __('admin.industries.edit_title', ['name' => $industry->name]));
    }

    protected function industry(): ?Industry
    {
        return $this->industryId === null ? null : Industry::query()->findOrFail($this->industryId);
    }
}
