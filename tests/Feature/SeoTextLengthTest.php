<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Meta title and description of the static pages, in every locale.
 * The layout adds " | RSG SOFT" to the title, so the rendered title must stay within 60 characters.
 */
class SeoTextLengthTest extends TestCase
{
    private const TITLE_MAX = 60;

    private const TITLE_SUFFIX = ' | RSG SOFT';

    private const DESCRIPTION_MAX = 155;

    /**
     * @return array<string, array{0: string, 1: string}> page => [title key, description key]
     */
    private function pages(): array
    {
        return [
            'home' => ['home.meta.title', 'home.meta.description'],
            'services' => ['services.meta.title', 'services.meta.description'],
            'auto-id' => ['auto_id.meta.title', 'auto_id.meta.description'],
            'startup' => ['startup.meta.title', 'startup.meta.description'],
            'contact' => ['lead_form.page.title', 'lead_form.page.lead'],
            'solutions' => ['catalog.list.title', 'catalog.list.lead'],
            'vendors' => ['catalog.vendor.title', 'catalog.vendor.lead'],
            'privacy' => ['ui.privacy.title', 'ui.privacy.description'],
        ];
    }

    public function test_titles_and_descriptions_fit_search_result_limits_in_every_locale(): void
    {
        foreach (['uz', 'ru', 'en'] as $locale) {
            foreach ($this->pages() as $page => [$titleKey, $descriptionKey]) {
                $title = __($titleKey, [], $locale);
                $description = __($descriptionKey, [], $locale);

                $this->assertNotSame($titleKey, $title, "{$page} {$locale}: missing {$titleKey}.");
                $this->assertNotSame($descriptionKey, $description, "{$page} {$locale}: missing {$descriptionKey}.");
                $this->assertLessThanOrEqual(
                    self::TITLE_MAX,
                    mb_strlen($title.self::TITLE_SUFFIX),
                    "{$page} {$locale}: title is too long ({$title}).",
                );
                $this->assertLessThanOrEqual(
                    self::DESCRIPTION_MAX,
                    mb_strlen($description),
                    "{$page} {$locale}: description is too long (".mb_strlen($description).').',
                );
            }
        }
    }
}
