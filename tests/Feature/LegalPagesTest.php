<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'legal_published' => '1',
            'legal_name' => 'Erika Mustermann',
            'legal_address' => "Musterweg 1\n12345 Musterstadt",
            'legal_email' => 'operator@example.com',
            'legal_phone' => '+49 (30) 123-456',
            'legal_additional' => '',
            'legal_hosting' => 'Example Hosting GmbH',
            'legal_mail_provider' => 'Example Mail GmbH',
        ], $overrides);
    }

    private function publish(array $overrides = []): void
    {
        foreach ($this->payload($overrides) as $key => $value) {
            SystemSetting::set($key, $key === 'legal_published' ? 'true' : $value);
        }
    }

    public function test_pages_and_links_are_hidden_until_published(): void
    {
        $this->get('/impressum')->assertNotFound();
        $this->get('/datenschutz')->assertNotFound();
        $this->get('/nutzungsbedingungen')->assertNotFound();
        $this->get('/login')->assertDontSee(route('legal.imprint'));
        $this->get('/register')->assertDontSee(route('legal.privacy'));

        $this->actingAsUser();
        $this->get('/impressum')->assertNotFound();
    }

    public function test_admin_sees_a_preview_with_marked_gaps(): void
    {
        $this->actingAsAdmin();

        foreach (['/impressum', '/datenschutz', '/nutzungsbedingungen'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee(__('app.legal.preview'))
                ->assertSee('<mark>', false);
        }
    }

    public function test_admin_saves_and_publishes_the_details(): void
    {
        $this->actingAsAdmin();
        $this->patch(route('admin.settings.legal'), $this->payload())->assertSessionHasNoErrors();
        $this->get(route('admin.settings'))->assertOk()->assertSee('Erika Mustermann');
        auth()->logout();

        $this->get('/impressum?lang=de')->assertOk()
            ->assertSee('Erika Mustermann')
            ->assertSee("Musterweg 1<br />\n12345 Musterstadt", false)
            ->assertSee('tel:+4930123456', false)
            ->assertSee('noindex')
            ->assertDontSee('<mark>', false)
            ->assertDontSee(__('app.legal.preview'));
    }

    public function test_publishing_requires_the_mandatory_details(): void
    {
        $this->actingAsAdmin();

        $this->patch(route('admin.settings.legal'), ['legal_published' => '1'])
            ->assertSessionHasErrors(['legal_name', 'legal_address', 'legal_email', 'legal_hosting']);
        $this->assertFalse(SystemSetting::areLegalPagesPublished());

        // Drafts may be incomplete
        $this->patch(route('admin.settings.legal'), ['legal_published' => '0', 'legal_name' => 'Erika'])->assertSessionHasNoErrors();
        $this->assertSame('Erika', SystemSetting::getLegalDetails()['legal_name']);
    }

    public function test_only_admins_can_change_the_details(): void
    {
        $this->actingAsUser();

        $this->patch(route('admin.settings.legal'), $this->payload())->assertForbidden();
    }

    public function test_operator_details_are_escaped(): void
    {
        $this->publish(['legal_address' => '<script>alert(1)</script>']);

        $this->get('/impressum')->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_published_pages_are_linked_everywhere(): void
    {
        $this->publish();

        config(['app.project_repository' => null]);
        $this->get('/')->assertViewIs('welcome')->assertSee(route('legal.imprint'))->assertSee(route('legal.privacy'));
        config(['app.project_repository' => 'owner/leafmark']);
        $this->get('/')->assertViewIs('landing')->assertSee(route('legal.imprint'))->assertSee(route('legal.privacy'));
        $this->get('/login')->assertSee(route('legal.imprint'))->assertSee(route('legal.privacy'));
        $this->get('/register')->assertSee(__('app.legal.register_notice'))
            ->assertSee(__('app.legal.register_age'))->assertSee(route('legal.terms'));
        $this->get('/login')->assertSee(route('legal.terms'));
        $this->get('/')->assertSee(route('legal.terms'));
    }

    public function test_terms_state_the_provider_the_minimum_age_and_how_to_leave(): void
    {
        $this->publish();

        $this->get('/nutzungsbedingungen?lang=de')->assertOk()
            ->assertSee('Erika Mustermann')->assertSee('mindestens 13 Jahre')->assertSee('Konto löschen')->assertDontSee('<mark>', false);
        $this->get('/nutzungsbedingungen?lang=en')->assertOk()
            ->assertSee('Erika Mustermann')->assertSee('at least 13 years old')->assertSee('Delete account');
    }

    public function test_language_follows_query_then_locale_and_falls_back_to_english(): void
    {
        $this->publish();

        $this->get('/datenschutz?lang=de')->assertSee('Verantwortlicher');
        $this->get('/datenschutz?lang=xx')->assertSee('Controller');
        $this->actingAsUser(['preferred_language' => 'de']);
        $this->get('/datenschutz')->assertSee('Verantwortlicher');
        $this->actingAsUser(['preferred_language' => 'fr']);
        $this->get('/datenschutz')->assertSee('Controller');
    }

    public function test_privacy_policy_only_lists_configured_services(): void
    {
        $this->publish();
        config(['services.google_books.api_key' => null]);

        foreach (['de', 'en'] as $language) {
            SystemSetting::setSecret('google_books_api_key', null);
            SystemSetting::setSecret('bigbook_api_key', null);
            SystemSetting::set('smtp_enabled', 'false');
            $this->get("/datenschutz?lang=$language")->assertOk()
                ->assertDontSee('Google')->assertDontSee('Big Book')->assertDontSee('Example Mail GmbH')
                ->assertSee('<h2>7. Cookies</h2>', false);

            SystemSetting::setSecret('google_books_api_key', 'key');
            SystemSetting::setSecret('bigbook_api_key', 'key');
            SystemSetting::set('smtp_enabled', 'true');
            $this->get("/datenschutz?lang=$language")->assertOk()
                ->assertSee('Google LLC')->assertSee('Big Book')->assertSee('Example Mail GmbH')
                ->assertSee('<h2>8. Cookies</h2>', false);
        }
    }

    public function test_cloudflare_analytics_is_only_mentioned_when_the_operator_says_so(): void
    {
        $this->publish();

        $this->get('/datenschutz?lang=de')->assertSee('keine Analyse-Dienste')->assertDontSee('Cloudflare');
        $this->get('/datenschutz?lang=en')->assertSee('no analytics service')->assertDontSee('Cloudflare');

        $this->actingAsAdmin();
        $this->patch(route('admin.settings.legal'), $this->payload(['legal_cloudflare_analytics' => '1']))->assertSessionHasNoErrors();

        $this->get('/datenschutz?lang=de')->assertDontSee('keine Analyse-Dienste')->assertSee('Cloudflare Web Analytics');
        $this->get('/datenschutz?lang=en')->assertDontSee('no analytics service')->assertSee('Cloudflare Web Analytics');

        $this->patch(route('admin.settings.legal'), $this->payload(['legal_cloudflare_analytics' => '0']));
        $this->assertFalse(SystemSetting::usesCloudflareAnalytics());
    }

    public function test_all_languages_have_the_same_legal_keys(): void
    {
        $keys = fn ($locale, $group) => collect(array_keys(trans("app.$group", [], $locale)))
            ->filter(fn ($key) => $group === 'legal' || str_starts_with($key, 'legal_'))->sort()->values()->all();

        foreach (['de', 'fr', 'it', 'pl', 'es'] as $locale) {
            $this->assertSame($keys('en', 'legal'), $keys($locale, 'legal'));
            $this->assertSame($keys('en', 'admin'), $keys($locale, 'admin'));
        }
    }
}
