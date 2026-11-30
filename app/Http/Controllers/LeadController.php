<?php

namespace App\Http\Controllers;

use App\Actions\CreateLead;
use App\Http\Requests\StoreLeadRequest;
use App\Jobs\SendLeadToTelegram;
use App\Services\LeadRateLimiter;
use App\Support\LeadPageUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class LeadController extends Controller
{
    public function store(StoreLeadRequest $request, CreateLead $createLead, LeadRateLimiter $limiter): JsonResponse|RedirectResponse
    {
        if (! $request->isSpam()) {
            $lead = $createLead->handle($request->validated(), $request);
            $limiter->recordSavedLead($request);

            // The lead is saved, so the visitor has succeeded whatever happens to the notification.
            // With QUEUE_CONNECTION=sync the job runs right here, and its failure lands here too.
            try {
                SendLeadToTelegram::dispatch($lead);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        // Autofill can fill the honeypot for a real visitor, so each discard leaves a trace. No visitor data.
        if ($request->isSpam()) {
            Log::info('Lead discarded by the honeypot.');
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->to(LeadPageUrl::backToForm())->with('lead_sent', true);
    }
}
