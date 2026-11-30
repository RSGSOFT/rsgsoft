<?php

namespace Tests\Unit;

use App\Enums\Locale;
use PHPUnit\Framework\TestCase;

class LocaleEnumTest extends TestCase
{
    public function test_locale_enum_lists_supported_locales(): void
    {
        $this->assertSame(['uz', 'ru', 'en'], Locale::values());
        $this->assertSame('uz|ru|en', Locale::routePattern());
    }
}
