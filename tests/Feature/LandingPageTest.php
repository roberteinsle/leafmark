<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_welcome_page_is_shown_without_project_repository(): void
    {
        config(['app.project_repository' => null]);

        $this->get('/')->assertOk()->assertViewIs('welcome');
        $this->get('/sitemap.xml')->assertNotFound();
    }

    public function test_landing_page_uses_app_url_and_repository(): void
    {
        config(['app.project_repository' => 'owner/leafmark', 'app.url' => 'https://books.example.com']);

        $response = $this->get('/')->assertOk()->assertViewIs('landing')
            ->assertSee('<link rel="canonical" href="https://books.example.com/">', false)
            ->assertSee('https://github.com/owner/leafmark/wiki', false)
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false);

        // Blade must not swallow the @-keys of the structured data
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $match);
        $data = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $data['@context']);
        $this->assertSame('https://books.example.com/#app', $data['@graph'][0]['@id']);
    }

    public function test_landing_page_hides_registration_when_disabled(): void
    {
        config(['app.project_repository' => 'owner/leafmark']);
        SystemSetting::set('registration_enabled', 'false');

        $this->get('/')->assertOk()->assertDontSee(route('register'), false);
    }

    public function test_landing_assets_exist(): void
    {
        foreach (['style.css', 'og.png', 'favicon.svg'] as $file) {
            $this->assertFileExists(public_path("landing/$file"));
        }
    }

    public function test_signed_in_users_go_to_their_books(): void
    {
        config(['app.project_repository' => 'owner/leafmark']);
        $this->actingAsUser();

        $this->get('/')->assertRedirect(route('books.index'));
    }

    public function test_sitemap_lists_the_landing_page(): void
    {
        config(['app.project_repository' => 'owner/leafmark', 'app.url' => 'https://books.example.com']);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
        $this->assertSame('https://books.example.com/', (string) simplexml_load_string($response->getContent())->url->loc);
    }
}
