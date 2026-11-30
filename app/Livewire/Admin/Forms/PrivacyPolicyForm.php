<?php

namespace App\Livewire\Admin\Forms;

use App\Models\SiteSetting;
use App\Support\Translations;

class PrivacyPolicyForm extends CatalogForm
{
    public const TEXT_MAX = 30000;

    /**
     * @var array<string, string>
     */
    public array $privacy_policy = [];

    /** Y-m-d from the date input, '' when not set. */
    public string $privacy_updated_at = '';

    public function fillFrom(SiteSetting $settings): void
    {
        $this->privacy_policy = Translations::forForm($settings, 'privacy_policy');
        $this->privacy_updated_at = (string) $settings->privacy_updated_at?->toDateString();
    }

    public function rules(): array
    {
        return [
            ...$this->translatableRules('privacy_policy', false, self::TEXT_MAX),
            'privacy_updated_at' => ['nullable', 'date'],
        ];
    }

    public function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            ...$this->translatableAttributes('privacy_policy', __('admin.privacy.text')),
            'privacy_updated_at' => __('admin.privacy.updated_at'),
        ];
    }

    public function payload(): array
    {
        return [
            'privacy_policy' => $this->privacy_policy,
            'privacy_updated_at' => trim($this->privacy_updated_at) === '' ? null : trim($this->privacy_updated_at),
        ];
    }
}
