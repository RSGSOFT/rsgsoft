<?php

namespace App\Actions\Admin;

use App\Models\SiteSetting;
use App\Support\Translations;

/**
 * Saves only the privacy policy columns of the settings row: contacts stay as they are.
 */
class SavePrivacyPolicy
{
    /**
     * @param  array{privacy_policy: array<string, mixed>, privacy_updated_at: ?string}  $data  validated form data
     */
    public function handle(array $data): SiteSetting
    {
        $settings = SiteSetting::current();

        Translations::apply($settings, 'privacy_policy', $data['privacy_policy']);
        $settings->privacy_updated_at = $data['privacy_updated_at'];
        $settings->save();

        return $settings;
    }
}
