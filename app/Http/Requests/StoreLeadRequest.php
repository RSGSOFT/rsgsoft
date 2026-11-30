<?php

namespace App\Http\Requests;

use App\Enums\LeadInterest;
use App\Enums\LeadType;
use App\Enums\StoresCount;
use App\Models\Edition;
use App\Models\Product;
use App\Models\Vendor;
use App\Support\LeadContext;
use App\Support\LeadPageUrl;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Every lead form of the site posts here. Messages come from lang/{locale}/leads.php: the framework validation files
 * stay English.
 */
class StoreLeadRequest extends FormRequest
{
    private const PHONE_PATTERN = '/^[\d\s()+.\-]+$/';

    private const PHONE_MIN_DIGITS = 9;

    private const PHONE_MAX_DIGITS = 15;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * The honeypot was filled in, so a bot sent this: it gets the normal success answer and nothing is saved.
     */
    public function isSpam(): bool
    {
        return $this->filled('website');
    }

    /**
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        if ($this->isSpam()) {
            return [];
        }

        return [
            'type' => ['required', Rule::enum(LeadType::class)],
            'interest' => ['nullable', Rule::enum(LeadInterest::class)],
            'name' => ['bail', 'required', 'string', 'min:2', 'max:100'],
            'phone' => ['bail', 'required', 'string', 'max:32', 'regex:'.self::PHONE_PATTERN, $this->validatePhoneDigits(...)],
            'company' => ['bail', 'nullable', 'string', 'max:120'],
            'email' => ['bail', 'nullable', 'string', 'email', 'max:255'],
            'stores_count' => ['nullable', Rule::enum(StoresCount::class)],
            'message' => ['bail', 'nullable', 'string', 'max:1500'],
            'product_id' => ['bail', 'nullable', 'integer', $this->validateProduct(...)],
            'edition_id' => ['bail', 'nullable', 'integer', $this->validateEdition(...)],
            'vendor_id' => ['bail', 'nullable', 'integer', $this->validateVendor(...)],
            'source' => ['nullable', 'string'],
            'consent' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => __('leads.validation.required'),
            'string' => __('leads.validation.string'),
            'min' => __('leads.validation.min'),
            'max' => __('leads.validation.max'),
            'email' => __('leads.validation.email'),
            'phone.regex' => __('leads.validation.phone_format'),
            'type.required' => __('leads.validation.type'),
            'type.enum' => __('leads.validation.type'),
            'interest.enum' => __('leads.validation.interest'),
            'stores_count.enum' => __('leads.validation.stores_count'),
            'product_id.integer' => __('leads.validation.product_unavailable'),
            'edition_id.integer' => __('leads.validation.edition_unavailable'),
            'vendor_id.integer' => __('leads.validation.vendor_unavailable'),
            'consent.accepted' => __('leads.validation.consent'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return __('leads.attributes');
    }

    protected function prepareForValidation(): void
    {
        $cleaned = ['source' => LeadContext::source($this->input('source'))];

        foreach (['name', 'company'] as $field) {
            if ($this->has($field)) {
                $cleaned[$field] = $this->cleanText($this->input($field), '/\p{Cc}/u');
            }
        }

        if ($this->has('message')) {
            // Every control character except newline and tab.
            $cleaned['message'] = $this->cleanText($this->input('message'), '/[^\P{Cc}\n\t]/u');
        }

        $this->merge($cleaned);
    }

    protected function getRedirectUrl(): string
    {
        return LeadPageUrl::backToForm();
    }

    /**
     * Non-strings pass through for the `string` rule to refuse. Invalid UTF-8 is repaired first, because preg_replace()
     * with the u flag returns null on it.
     */
    private function cleanText(mixed $value, string $controlCharacters): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $cleaned = trim((string) preg_replace($controlCharacters, '', mb_scrub($value, 'UTF-8')));

        return $cleaned === '' ? null : $cleaned;
    }

    private function validatePhoneDigits(string $attribute, string $value, Closure $fail): void
    {
        $digits = strlen(PhoneNumber::digits($value));

        if ($digits < self::PHONE_MIN_DIGITS || $digits > self::PHONE_MAX_DIGITS) {
            $fail(__('leads.validation.phone_digits', ['min' => self::PHONE_MIN_DIGITS, 'max' => self::PHONE_MAX_DIGITS]));
        }
    }

    private function validateProduct(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Product::query()->published()->whereKey($value)->exists()) {
            $fail(__('leads.validation.product_unavailable'));
        }
    }

    private function validateEdition(string $attribute, mixed $value, Closure $fail): void
    {
        $edition = Edition::query()->find($value);

        if ($edition === null || ! Product::query()->published()->whereKey($edition->product_id)->exists()) {
            $fail(__('leads.validation.edition_unavailable'));

            return;
        }

        if ($this->filled('product_id') && (string) $this->input('product_id') !== (string) $edition->product_id) {
            $fail(__('leads.validation.edition_mismatch'));
        }
    }

    private function validateVendor(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Vendor::query()->active()->whereKey($value)->exists()) {
            $fail(__('leads.validation.vendor_unavailable'));
        }
    }
}
