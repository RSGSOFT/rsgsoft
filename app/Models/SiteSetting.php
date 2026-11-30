<?php

namespace App\Models;

use App\Services\SiteContacts;
use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * Company contacts and the privacy policy edited in the admin. One row at most: read it with current(), public pages use SiteContacts.
 */
#[Fillable(['phone', 'email', 'telegram', 'address', 'working_hours', 'response_time', 'requisites', 'privacy_policy', 'privacy_updated_at'])]
class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use HasFactory, HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = ['address', 'working_hours', 'response_time', 'requisites', 'privacy_policy'];

    /**
     * The contact fields edited on the contacts screen; the privacy policy has its own screen.
     */
    public const CONTACT_TRANSLATABLE = ['address', 'working_hours', 'response_time', 'requisites'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'privacy_updated_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SiteContacts::forget());
    }

    public static function current(): self
    {
        return self::query()->first() ?? new self;
    }
}
