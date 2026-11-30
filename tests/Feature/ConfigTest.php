<?php

namespace Tests\Feature;

use Livewire\Livewire;
use Spatie\Translatable\HasTranslations;
use Tests\TestCase;

class ConfigTest extends TestCase
{
    public function test_timezone_is_tashkent(): void
    {
        $this->assertSame('Asia/Tashkent', config('app.timezone'));
    }

    public function test_livewire_and_translatable_are_installed(): void
    {
        $this->assertTrue(class_exists(Livewire::class));
        $this->assertTrue(trait_exists(HasTranslations::class));
    }
}
