<?php

namespace Tests\Feature;

use Tests\TestCase;

class LanguageTest extends TestCase
{
    public function test_default_language_is_arabic_rtl(): void
    {
        $this->get('/')->assertOk()->assertSee('dir="rtl"', false);
    }

    public function test_english_session_is_ltr(): void
    {
        $this->withSession(['locale' => 'en'])->get('/')->assertOk()->assertSee('dir="ltr"', false);
    }

    public function test_unknown_language_is_404(): void
    {
        $this->get('/lang/fr')->assertNotFound();
    }
}