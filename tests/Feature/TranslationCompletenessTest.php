<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Keeps lang/en, lang/ru and lang/uz in step: same keys, no empty values,
 * same `:placeholders`, and every static `__('group.key')` used in code exists.
 */
class TranslationCompletenessTest extends TestCase
{
    private const LOCALES = ['en', 'ru', 'uz'];

    /** English for these groups comes from the framework; uz and ru carry only what the app uses. */
    private const FRAMEWORK_GROUPS = ['validation', 'auth', 'pagination', 'passwords'];

    /** Validation rules the admin forms use. uz and ru must translate all of them. */
    private const USED_VALIDATION_RULES = [
        'accepted', 'array', 'boolean', 'date', 'decimal', 'distinct', 'email', 'enum', 'exists', 'file', 'gt',
        'image', 'in', 'integer', 'max', 'mimes', 'min', 'numeric', 'regex', 'required', 'required_without',
        'size', 'string', 'unique', 'uploaded', 'url',
    ];

    /**
     * @return array<string, array<string, mixed>> locale => dotted key => value
     */
    private function dictionary(): array
    {
        $result = [];

        foreach (self::LOCALES as $locale) {
            $result[$locale] = [];

            foreach (File::files(lang_path($locale)) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $group = $file->getBasename('.php');
                $strings = Arr::dot(require $file->getPathname());

                foreach (array_filter($strings, fn (mixed $value): bool => $value !== []) as $key => $value) {
                    $result[$locale]["{$group}.{$key}"] = $value;
                }
            }
        }

        foreach (self::FRAMEWORK_GROUPS as $group) {
            if (is_file(lang_path("en/{$group}.php"))) {
                continue;
            }

            $path = base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$group}.php");

            foreach (array_filter(Arr::dot(require $path), fn (mixed $value): bool => $value !== []) as $key => $value) {
                $result['en']["{$group}.{$key}"] = $value;
            }
        }

        return $result;
    }

    public function test_every_locale_has_the_same_files(): void
    {
        $files = fn (string $locale): array => collect(File::files(lang_path($locale)))
            ->map(fn ($file): string => $file->getBasename('.php'))
            ->reject(fn (string $group): bool => in_array($group, self::FRAMEWORK_GROUPS, true))
            ->sort()
            ->values()
            ->all();

        foreach (['ru', 'uz'] as $locale) {
            $this->assertSame($files('en'), $files($locale), "lang/{$locale} has a different file list than lang/en.");
        }
    }

    public function test_every_locale_has_the_same_keys(): void
    {
        $dictionary = $this->dictionary();
        $isFramework = fn (string $key): bool => in_array(Str::before($key, '.'), self::FRAMEWORK_GROUPS, true);
        $reference = array_values(array_filter(array_keys($dictionary['en']), fn (string $key): bool => ! $isFramework($key)));

        foreach (['ru', 'uz'] as $locale) {
            $keys = array_keys($dictionary[$locale]);
            $own = array_values(array_filter($keys, fn (string $key): bool => ! $isFramework($key)));
            $framework = array_values(array_filter($keys, $isFramework));

            $this->assertSame([], array_values(array_diff($reference, $own)), "Keys missing in {$locale}.");
            $this->assertSame([], array_values(array_diff($own, $reference)), "Keys in {$locale} that en does not have.");
            $this->assertSame([], array_values(array_diff($framework, array_keys($dictionary['en']))), "Framework keys in {$locale} unknown to the framework.");
        }
    }

    public function test_used_validation_rules_are_translated_in_uz_and_ru(): void
    {
        $dictionary = $this->dictionary();

        foreach (['ru', 'uz'] as $locale) {
            foreach (self::USED_VALIDATION_RULES as $rule) {
                $this->assertTrue(
                    isset($dictionary[$locale]["validation.{$rule}"]) || $this->isGroupPrefix($dictionary[$locale], "validation.{$rule}"),
                    "validation.{$rule} is not translated in {$locale}.",
                );
            }
        }
    }

    public function test_no_translation_is_empty(): void
    {
        foreach ($this->dictionary() as $locale => $strings) {
            $empty = array_keys(array_filter(
                $strings,
                fn (mixed $value): bool => ! is_string($value) || trim($value) === '',
            ));

            $this->assertSame([], $empty, "Empty or non-string values in {$locale}.");
        }
    }

    public function test_placeholders_match_across_locales(): void
    {
        $dictionary = $this->dictionary();
        $placeholders = function (string $text): array {
            preg_match_all('/(?<![\w:]):[a-z_]+\b/i', $text, $matches);
            $found = array_unique($matches[0]);
            sort($found);

            return $found;
        };

        foreach ($dictionary['en'] as $key => $text) {
            foreach (['ru', 'uz'] as $locale) {
                if (! isset($dictionary[$locale][$key])) {
                    continue;
                }

                $this->assertSame(
                    $placeholders((string) $text),
                    $placeholders((string) $dictionary[$locale][$key]),
                    "Placeholders of {$key} differ between en and {$locale}.",
                );
            }
        }
    }

    public function test_static_translation_keys_used_in_code_exist_in_every_locale(): void
    {
        $dictionary = $this->dictionary();
        $missing = [];

        $this->assertGreaterThan(100, count($this->staticKeysInCode()));

        foreach ($this->staticKeysInCode() as $key => $where) {
            foreach (self::LOCALES as $locale) {
                $exists = array_key_exists($key, $dictionary[$locale])
                    || $this->isGroupPrefix($dictionary[$locale], $key);

                if (! $exists) {
                    $missing[] = "{$locale}: {$key} ({$where})";
                }
            }
        }

        $this->assertSame([], $missing, "Used but not translated:\n".implode("\n", $missing));
    }

    /**
     * A key such as `catalog.list` that points at a whole array is valid too.
     *
     * @param  array<string, mixed>  $strings
     */
    private function isGroupPrefix(array $strings, string $key): bool
    {
        foreach (array_keys($strings) as $existing) {
            if (str_starts_with($existing, $key.'.')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Static `__('group.key')`, `trans('…')` and `@lang('…')` calls. Dynamic ones are skipped.
     *
     * @return array<string, string> key => first file:line
     */
    private function staticKeysInCode(): array
    {
        $found = [];
        $pattern = '/(?:(?<![\w>$])__|(?<![\w>$])trans|@lang)\(\s*([\'"])([A-Za-z0-9_\-]+(?:\.[A-Za-z0-9_\-]+)+)\1\s*[,)]/';

        foreach ([app_path(), resource_path('views')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                if (! in_array($file->getExtension(), ['php'], true)) {
                    continue;
                }

                $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [];

                foreach ($lines as $number => $line) {
                    if (! preg_match_all($pattern, $line, $matches)) {
                        continue;
                    }

                    foreach ($matches[2] as $key) {
                        $found[$key] ??= str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname()).':'.($number + 1);
                    }
                }
            }
        }

        return $found;
    }
}
