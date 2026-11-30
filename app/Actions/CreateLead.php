<?php

namespace App\Actions;

use App\Enums\LeadInterest;
use App\Enums\LeadType;
use App\Models\Edition;
use App\Models\Lead;
use App\Models\Product;
use App\Support\LeadPageUrl;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;

/**
 * Saves a lead from the public site. The catalog relations are derived from the most specific id, so a tampered form
 * can't tie a lead to a vendor or product it doesn't belong to.
 */
class CreateLead
{
    /**
     * @param  array<string, mixed>  $data  validated input of StoreLeadRequest
     */
    public function handle(array $data, Request $request): Lead
    {
        $interest = LeadInterest::tryFrom((string) ($data['interest'] ?? ''));
        $edition = isset($data['edition_id']) ? Edition::query()->find($data['edition_id']) : null;
        $productId = $edition?->product_id ?? $data['product_id'] ?? null;
        $product = $productId === null ? null : Product::query()->find($productId);

        return Lead::create([
            'type' => $interest?->leadType() ?? LeadType::from($data['type']),
            'product_id' => $product?->getKey(),
            'edition_id' => $edition?->getKey(),
            'vendor_id' => $product === null ? ($data['vendor_id'] ?? null) : $product->vendor_id,
            'name' => $data['name'],
            'phone' => PhoneNumber::normalize($data['phone']),
            'company' => $data['company'] ?? null,
            'email' => $data['email'] ?? null,
            'stores_count' => $data['stores_count'] ?? null,
            'message' => $this->message($interest, $data['message'] ?? null),
            'locale' => app()->getLocale(),
            'source_url' => LeadPageUrl::previous(),
            'utm' => $this->utm($request, $data['source'] ?? null),
            'ip_hash' => hash('sha256', $request->ip().config('app.key')),
        ]);
    }

    private function message(?LeadInterest $interest, ?string $message): ?string
    {
        if ($interest === null) {
            return $message;
        }

        return trim('Interest: '.$interest->label('en')."\n\n".$message);
    }

    /**
     * @return array<string, string>|null
     */
    private function utm(Request $request, ?string $source): ?array
    {
        $utm = $request->session()->get('lead_utm', []);
        $utm = is_array($utm) ? $utm : [];

        if ($source !== null) {
            $utm['cta_source'] = $source;
        }

        return $utm === [] ? null : $utm;
    }
}
