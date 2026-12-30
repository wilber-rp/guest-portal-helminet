<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortugueseLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_portuguese_is_available_and_browser_and_session_choices_are_respected(): void
    {
        $this->onZone('admin')->withHeader('Accept-Language', 'pt-BR')->get('/admin/login')
            ->assertOk()->assertSee('lang="pt"', false);
        $this->onZone('admin')->withSession(['locale' => 'en'])->get('/admin/login')
            ->assertOk()->assertSee('lang="en"', false);
    }

    public function test_language_switcher_shows_english_first_and_portuguese_last(): void
    {
        $this->onZone('admin')->withHeader('Accept-Language', 'pt-BR')->get('/admin/login')
            ->assertOk()->assertSee('lang="pt"', false)
            ->assertSeeInOrder(['admin/lang/en', 'admin/lang/de', 'admin/lang/it', 'admin/lang/fr', 'admin/lang/pt']);
    }

    public function test_portuguese_translations_preserve_all_keys_and_placeholders(): void
    {
        $english = require lang_path('en/portal.php');
        $portuguese = require lang_path('pt/portal.php');
        $check = function (array $source, array $translated, string $prefix = '') use (&$check): void {
            foreach ($source as $key => $value) {
                $path = $prefix.$key;
                $this->assertArrayHasKey($key, $translated, $path);
                if (is_array($value)) {
                    $this->assertIsArray($translated[$key], $path);
                    $check($value, $translated[$key], $path.'.');
                } else {
                    $this->assertIsString($translated[$key], $path);
                    preg_match_all('/:([a-z][a-z0-9_]*)/i', $value, $sourcePlaceholders);
                    preg_match_all('/:([a-z][a-z0-9_]*)/i', $translated[$key], $translatedPlaceholders);
                    $this->assertSame($sourcePlaceholders[0], $translatedPlaceholders[0], $path);
                }
            }
        };
        $check($english, $portuguese);

        $this->assertSame('Bem-vindo ao Wi-Fi para visitantes', $portuguese['guest']['heading']);
        $this->assertStringStartsWith('1. Abrangência', $portuguese['terms']['default']);
        $this->assertMatchesRegularExpression('/\bcode\b.*:code/u', explode("\n", $portuguese['sms']['text'])[0]);
    }
}
