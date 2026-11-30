<?php

namespace App\Livewire\Admin\Forms;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Validation\Rule;
use Livewire\Form;

/**
 * The editable part of a lead in the admin: status and manager note. Customer fields are shown read-only
 * by the screen and are not part of this form.
 */
class LeadForm extends Form
{
    public const NOTE_MAX = 5000;

    public string $status = '';

    public string $manager_note = '';

    public function fillFrom(Lead $lead): void
    {
        $this->status = $lead->status->value;
        $this->manager_note = (string) $lead->manager_note;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(LeadStatus::class)],
            'manager_note' => ['nullable', 'string', 'max:'.self::NOTE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationAttributes(): array
    {
        return [
            'status' => __('admin.leads.status'),
            'manager_note' => __('admin.leads.manager_note'),
        ];
    }

    public function statusValue(): LeadStatus
    {
        return LeadStatus::from($this->status);
    }
}
