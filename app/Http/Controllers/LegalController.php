<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Legal notice, privacy policy and terms of use. The texts exist in German (authoritative) and English;
 * the operator's details come from Admin → System Settings.
 */
class LegalController extends Controller
{
    private const LANGUAGES = ['de', 'en'];

    public function imprint(Request $request): View
    {
        return $this->page($request, 'imprint');
    }

    public function privacy(Request $request): View
    {
        return $this->page($request, 'privacy');
    }

    public function terms(Request $request): View
    {
        return $this->page($request, 'terms');
    }

    private function page(Request $request, string $page): View
    {
        $published = SystemSetting::areLegalPagesPublished();
        abort_unless($published || $request->user()?->is_admin, 404);

        $language = $request->query('lang');
        if (! in_array($language, self::LANGUAGES, true)) {
            $language = app()->getLocale() === 'de' ? 'de' : 'en';
        }

        return view('legal.show', [
            'page' => $page,
            'language' => $language,
            'published' => $published,
            'legal' => SystemSetting::getLegalDetails(),
            'invitationOnly' => SystemSetting::isInvitationOnly(),
            'usesMail' => SystemSetting::isSmtpEnabled(),
            'usesGoogleBooks' => SystemSetting::getSecret('google_books_api_key') || config('services.google_books.api_key'),
            'usesBigBook' => (bool) SystemSetting::getSecret('bigbook_api_key'),
            'usesCloudflareAnalytics' => SystemSetting::usesCloudflareAnalytics(),
            'sessionMinutes' => (int) config('session.lifetime'),
            'sessionCookie' => config('session.cookie'),
        ]);
    }
}
