<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use Illuminate\Support\Arr;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_welcome_page_is_shown_without_project_repository(): void
    {
        config(['app.project_repository' => null]);

        $this->get('/')->assertOk()->assertViewIs('welcome');
        $this->get('/sitemap.xml')->assertNotFound();
        $this->get('/robots.txt')->assertNotFound();
        $this->get('/llms.txt')->assertNotFound();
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

    public function test_robots_txt_points_to_the_sitemap(): void
    {
        config(['app.project_repository' => 'owner/leafmark', 'app.url' => 'https://books.example.com']);

        $response = $this->get('/robots.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertSame("User-agent: *\nAllow: /\n\nSitemap: https://books.example.com/sitemap.xml\n", $response->getContent());
    }

    public function test_llms_txt_describes_the_project_in_english(): void
    {
        config(['app.project_repository' => 'owner/leafmark', 'app.url' => 'https://books.example.com']);

        $response = $this->withHeader('Accept-Language', 'de')->get('/llms.txt')->assertOk()
            ->assertSee('https://github.com/owner/leafmark/wiki', false)
            ->assertSee('https://books.example.com/register', false)
            ->assertSee('https://books.example.com/?lang=de', false)
            ->assertSee(trans('app.landing.faq.items.what.answer', [], 'en'), false)
            ->assertDontSee('app.landing')
            ->assertDontSee('&#0', false)
            ->assertDontSee('/impressum', false);
        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith("# Leafmark\n\n> ", $response->getContent());

        SystemSetting::set('registration_enabled', 'false');
        $this->get('/llms.txt')->assertDontSee('/register', false)
            ->assertDontSee(trans('app.landing.faq.items.server.question', [], 'en'), false);
    }

    public function test_faq_only_offers_an_account_when_registration_is_open_to_everyone(): void
    {
        config(['app.project_repository' => 'owner/leafmark']);
        $question = trans('app.landing.faq.items.server.question', [], 'en');

        $this->get('/')->assertSee($question);
        SystemSetting::set('registration_mode', 'code');
        $this->get('/')->assertDontSee($question);
    }

    public function test_faq_mentions_visitor_statistics_when_the_operator_uses_them(): void
    {
        config(['app.project_repository' => 'owner/leafmark']);
        $note = trans('app.landing.faq.analytics', [], 'en');

        $this->get('/')->assertDontSee($note);
        SystemSetting::set('legal_published', 'true');
        SystemSetting::set('legal_cloudflare_analytics', 'true');
        $this->get('/')->assertSee($note);
    }

    public function test_landing_page_follows_the_browser_language(): void
    {
        config(['app.project_repository' => 'owner/leafmark']);

        foreach (['de-DE,de;q=0.9,en;q=0.8' => 'de', 'pl' => 'pl', 'ja' => 'en'] as $header => $locale) {
            config(['app.locale' => 'en']); // setLocale() of the previous request overwrites it
            $this->withHeader('Accept-Language', $header)->get('/')->assertOk()
                ->assertSee("<html lang=\"$locale\">", false)
                ->assertSee(trans('app.landing.hero.title_accent', [], $locale));
        }
    }

    public function test_default_locale_applies_when_the_browser_language_is_not_available(): void
    {
        config(['app.locale' => 'de', 'app.project_repository' => 'owner/leafmark']);

        $this->withHeader('Accept-Language', 'ja')->get('/')->assertSee('<html lang="de">', false);
    }

    public function test_chosen_language_wins_over_the_browser_and_is_kept(): void
    {
        config(['app.project_repository' => 'owner/leafmark']);
        $this->withHeader('Accept-Language', 'de');

        $this->get('/?lang=fr')->assertSee('<html lang="fr">', false);
        $this->get('/')->assertSee('<html lang="fr">', false);
        $this->get('/login')->assertSee('<html lang="fr">', false);
        $this->get('/?lang=xx')->assertSee('<html lang="fr">', false);
        $this->get('/?lang[]=it')->assertOk()->assertSee('<html lang="fr">', false);

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'preferred_language' => 'fr']);
    }

    public function test_lang_parameter_only_counts_on_the_start_page(): void
    {
        $this->get('/login?lang=de')->assertSee('<html lang="en">', false);
        $this->get('/login')->assertSee('<html lang="en">', false);
    }

    public function test_every_language_renders_completely_and_has_its_own_address(): void
    {
        config(['app.project_repository' => 'owner/leafmark', 'app.url' => 'https://books.example.com']);

        foreach (['en', 'de', 'fr', 'it', 'es', 'pl'] as $locale) {
            $response = $this->get("/?lang=$locale")->assertOk()
                ->assertDontSee('app.landing')
                ->assertDontSee(':file')
                ->assertSee('<code>deploy/docker-compose.coolify.yml</code>', false)
                ->assertSee("<link rel=\"canonical\" href=\"https://books.example.com/?lang=$locale\">", false)
                ->assertSee("<link rel=\"alternate\" hreflang=\"$locale\" href=\"https://books.example.com/?lang=$locale\">", false)
                ->assertSee("href=\"/?lang=$locale\"", false);
            preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $match);
            $this->assertCount(8, json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'][2]['mainEntity']);
        }
    }

    public function test_all_languages_have_the_same_landing_keys(): void
    {
        $keys = fn ($locale) => array_keys(Arr::dot(trans('app.landing', [], $locale)));

        foreach (['de', 'fr', 'it', 'pl', 'es'] as $locale) {
            $this->assertSame($keys('en'), $keys($locale));
        }
    }
}
