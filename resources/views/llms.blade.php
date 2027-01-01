@php
    use App\Models\SystemSetting;

    $site = rtrim(config('app.url'), '/');
    $repoUrl = 'https://github.com/'.config('app.project_repository');
    $text = fn (string $key) => trans("app.landing.$key", [], 'en');
    $openToAll = SystemSetting::isRegistrationEnabled() && SystemSetting::getRegistrationMode() === 'open';
    $invitationOnly = SystemSetting::isInvitationOnly();
    $legal = SystemSetting::areLegalPagesPublished();

    $lines = ['# Leafmark', '', '> '.$text('schema.description'), '', $text('faq.items.what.answer'), '', '## Features', ''];
    foreach ($text('modules.items') as $item) {
        $lines[] = "- {$item['title']}: {$item['text']}";
    }

    array_push($lines, '', '## Questions and answers', '');
    foreach ($text('faq.items') as $key => $item) {
        if ($key === 'what' || ($key === 'server' && ! $openToAll) || ($key === 'invitation' && ! $invitationOnly)) {
            continue;
        }
        array_push($lines, "### {$item['question']}", '', $item['answer'], '');
    }

    array_push($lines, '## Links', '', "- [Website]($site/): project page and sign-in");
    if ($openToAll) {
        $lines[] = "- [Create a free account]($site/register)";
    }
    if ($invitationOnly) {
        $lines[] = "- [Request an invitation]($site/invitation)";
    }
    array_push($lines,
        "- [Source code]($repoUrl): AGPL-3.0",
        "- [Documentation]($repoUrl/wiki): user and operator manual (in German)",
        "- [Installation guide]($repoUrl/wiki/Installation-und-Betrieb): self-hosting with Docker (in German)",
        '- [Server setup]('.config('app.server_guide_url').'): virtual machine and Coolify (in German)',
        "- [Issues]($repoUrl/issues): bug reports and requests",
    );
    if ($legal) {
        array_push($lines, "- [Legal notice]($site/impressum?lang=en)", "- [Privacy policy]($site/datenschutz?lang=en)", "- [Terms of use]($site/nutzungsbedingungen?lang=en)");
    }

    array_push($lines, '', '## Languages', '');
    foreach (app(\App\Services\LanguageService::class)->getLanguageNames() as $code => $name) {
        $lines[] = "- [$name]($site/?lang=$code)";
    }
@endphp
{!! implode("\n", $lines) !!}
