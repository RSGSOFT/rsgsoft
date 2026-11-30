<?php

namespace App\Livewire\Admin\Leads;

use App\Actions\Admin\Leads\UpdateLead;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Forms\LeadForm;
use App\Models\Lead;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One lead: everything the customer submitted (read-only), plus the editable status and manager note.
 */
#[Layout('components.layouts.admin')]
class LeadEdit extends Component
{
    use AuthorizesAdmin;

    #[Locked]
    public int $leadId;

    public LeadForm $form;

    public function mount(Lead $lead): void
    {
        $this->leadId = $lead->getKey();
        $this->form->fillFrom($lead);
    }

    public function save(UpdateLead $updateLead): void
    {
        $this->form->validate();

        $updateLead->handle($this->lead(), $this->form->statusValue(), $this->form->manager_note);

        session()->flash('admin.status', __('admin.common.saved'));

        $this->redirectRoute('admin.leads.index');
    }

    public function render(): View
    {
        $lead = $this->lead();
        $lead->load([
            'product' => fn ($product) => $product->select(['id', 'name', 'slug', 'deleted_at']),
            'edition:id,product_id,name',
            'vendor:id,name',
        ]);

        return view('livewire.admin.leads.edit', ['lead' => $lead])
            ->title(__('admin.leads.edit_title', ['id' => $lead->getKey()]));
    }

    protected function lead(): Lead
    {
        return Lead::query()->findOrFail($this->leadId);
    }
}
