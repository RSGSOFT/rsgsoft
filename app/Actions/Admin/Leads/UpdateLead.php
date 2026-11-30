<?php

namespace App\Actions\Admin\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;

/**
 * The only change an admin can make to a lead: its status and the manager note.
 * Both are set explicitly (they are not mass assignable); every field the customer submitted stays as it was.
 */
class UpdateLead
{
    public function handle(Lead $lead, LeadStatus $status, ?string $managerNote): Lead
    {
        $managerNote = $managerNote === null ? null : trim($managerNote);

        $lead->status = $status;
        $lead->manager_note = $managerNote === '' ? null : $managerNote;
        $lead->save();

        return $lead;
    }
}
