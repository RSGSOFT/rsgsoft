<?php

namespace App\Livewire\Admin\Forms;

use App\Models\SiteSetting;
use App\Support\Translations;

class SettingsForm extends CatalogForm
{
    public const LINE_MAX = 255;

    public const REQUISITES_MAX = 2000;

    public string $phone = '';

    public string $email = '';

    public string $telegram = '';

    /**
     * @var array<string, string>
     */
    public array $address = [];

    /**
     * @var array<string, string>
     */
    public array $working_hours = [];

    /**
     * @var array<string, string>
     */
    public array $response_time = [];

    /**
     * @var array<string, string>
     */
    public array $requisites = [];

    public function fillFrom(SiteSetting $settings): void
    {
        $this->phone = (string) $settings->phone;
        $this->email = (string) $settings->email;
        $this->telegram = (string) $settings->telegram;

        foreach (SiteSetting::CONTACT_TRANSLATABLE as $key) {
            $this->{$key} = Translations::forForm($settings, $key);
        }
    }

    public function rules(): array
    {
        return [
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9 ()\-]{9,32}$/'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'telegram' => ['nullable', 'string', 'regex:/^(https?:\/\/t\.me\/|@)?[A-Za-z0-9_]{5,32}$/'],
            ...$this->translatableRules('address', false, self::LINE_MAX),
            ...$this->translatableRules('working_hours', false, self::LINE_MAX),
            ...$this->translatableRules('response_time', false, self::LINE_MAX),
            ...$this->translatableRules('requisites', false, self::REQUISITES_MAX),
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'phone.regex' => __('admin.settings.phone_invalid'),
            'telegram.regex' => __('admin.settings.telegram_invalid'),
        ];
    }

    public function validationAttributes(): array
    {
        return [
            ...parent::validationAttributes(),
            'phone' => __('admin.settings.phone'),
            'email' => __('admin.settings.email'),
            'telegram' => __('admin.settings.telegram'),
            ...$this->translatableAttributes('address', __('admin.settings.address')),
            ...$this->translatableAttributes('working_hours', __('admin.settings.working_hours')),
            ...$this->translatableAttributes('response_time', __('admin.settings.response_time')),
            ...$this->translatableAttributes('requisites', __('admin.settings.requisites')),
        ];
    }

    public function payload(): array
    {
        return [
            'phone' => $this->nullIfEmpty($this->phone),
            'email' => $this->nullIfEmpty($this->email),
            'telegram' => $this->nullIfEmpty((string) preg_replace('/^(https?:\/\/t\.me\/|@)/', '', trim($this->telegram))),
            'address' => $this->address,
            'working_hours' => $this->working_hours,
            'response_time' => $this->response_time,
            'requisites' => $this->requisites,
        ];
    }

    private function nullIfEmpty(string $value): ?string
    {
        return trim($value) === '' ? null : trim($value);
    }
}
