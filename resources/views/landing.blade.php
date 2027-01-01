{{--
    Project landing page, shown at / when PROJECT_REPOSITORY is set (otherwise: welcome.blade.php).
    Texts: lang/<locale>/app.php → landing. The language comes from SetUserLocale (?lang=, session, browser).
--}}
@php
    $site = rtrim(config('app.url'), '/');
    $repoUrl = 'https://github.com/'.config('app.project_repository');
    $registrationOpen = \App\Models\SystemSetting::isRegistrationEnabled();
    $invitationOnly = \App\Models\SystemSetting::isInvitationOnly();

    $locale = app()->getLocale();
    $languageNames = app(\App\Services\LanguageService::class)->getLanguageNames();
    $languageUrl = fn (string $code) => "$site/?lang=$code";
    // "/" depends on the browser, so every language also has a fixed address for search engines
    $pageUrl = request()->query('lang') === $locale ? $languageUrl($locale) : "$site/";
    $ogLocale = ['en' => 'en_GB', 'de' => 'de_DE', 'fr' => 'fr_FR', 'it' => 'it_IT', 'es' => 'es_ES', 'pl' => 'pl_PL'][$locale] ?? $locale;

    $icons = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/>',
        'progress' => '<path d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/>',
        'challenge' => '<path d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/>',
        'organise' => '<path d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>',
        'family' => '<path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>',
        'privacy' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'goodreads' => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'zip' => '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'sources' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/>',
    ];
    $wiki = [
        'books' => 'B%C3%BCcher-und-Import',
        'progress' => 'Lesen-und-Statistik',
        'stats' => 'Lesen-und-Statistik',
        'challenge' => 'Lesen-und-Statistik',
        'tags' => 'B%C3%BCcher-und-Import',
        'import' => 'B%C3%BCcher-und-Import',
        'family' => 'Lesen-und-Statistik',
        'security' => 'Anmeldung-und-Sicherheit',
        'admin' => 'Administration',
    ];

    // Questions that depend on how this instance is configured
    $faq = __('app.landing.faq.items');
    if (! $registrationOpen || \App\Models\SystemSetting::getRegistrationMode() !== 'open') {
        unset($faq['server']);
    }
    if (! $invitationOnly) {
        unset($faq['invitation']);
    }
    if (\App\Models\SystemSetting::usesCloudflareAnalytics() && \App\Models\SystemSetting::areLegalPagesPublished()) {
        $faq['price']['answer'] .= ' '.__('app.landing.faq.analytics');
    }

    $structuredData = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'SoftwareApplication',
                '@id' => "$site/#app",
                'name' => 'Leafmark',
                'description' => __('app.landing.schema.description'),
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => __('app.landing.schema.system'),
                'url' => "$site/",
                'image' => "$site/landing/og.png",
                'license' => 'https://www.gnu.org/licenses/agpl-3.0.html',
                'isAccessibleForFree' => true,
                'softwareHelp' => ['@type' => 'CreativeWork', 'url' => "$repoUrl/wiki"],
                'inLanguage' => array_keys($languageNames),
                'featureList' => array_values(array_map(fn ($item) => $item['title'].': '.$item['text'], __('app.landing.modules.items'))),
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            ],
            [
                '@type' => 'WebSite',
                '@id' => "$site/#website",
                'url' => "$site/",
                'name' => 'Leafmark',
                'inLanguage' => $locale,
                'about' => ['@id' => "$site/#app"],
            ],
            [
                '@type' => 'FAQPage',
                'inLanguage' => $locale,
                'mainEntity' => array_values(array_map(fn ($item) => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                ], $faq)),
            ],
            [
                '@type' => 'SoftwareSourceCode',
                '@id' => "$site/#source",
                'name' => 'Leafmark',
                'codeRepository' => $repoUrl,
                'programmingLanguage' => 'PHP',
                'license' => 'https://www.gnu.org/licenses/agpl-3.0.html',
                'targetProduct' => ['@id' => "$site/#app"],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ __('app.landing.meta_title') }}</title>
  <meta name="description" content="{{ __('app.landing.meta_description') }}">
  @if(config('services.google_site_verification'))
  <meta name="google-site-verification" content="{{ config('services.google_site_verification') }}">
  @endif
  <meta name="theme-color" content="#4F46E5">
  <meta name="robots" content="index, follow, max-image-preview:large">
  <link rel="canonical" href="{{ $pageUrl }}">
  @foreach($languageNames as $code => $name)
  <link rel="alternate" hreflang="{{ $code }}" href="{{ $languageUrl($code) }}">
  @endforeach
  <link rel="alternate" hreflang="x-default" href="{{ $site }}/">
  <meta property="og:title" content="{{ __('app.landing.og_title') }}">
  <meta property="og:description" content="{{ __('app.landing.og_description') }}">
  <meta property="og:type" content="website">
  <meta property="og:url" content="{{ $pageUrl }}">
  <meta property="og:locale" content="{{ $ogLocale }}">
  <meta property="og:site_name" content="Leafmark">
  <meta property="og:image" content="{{ $site }}/landing/og.png">
  <meta property="og:image:width" content="1280">
  <meta property="og:image:height" content="640">
  <meta property="og:image:alt" content="{{ __('app.landing.og_image_alt') }}">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="/landing/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/landing/style.css?v={{ filemtime(public_path('landing/style.css')) }}">
  <script type="application/ld+json">{!! json_encode($structuredData, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
</head>
<body>
<a class="skip" href="#main">{{ __('app.landing.skip') }}</a>

<header class="top">
  <div class="wrap">
    <a class="brand" href="/" aria-label="{{ __('app.landing.home') }}">
      <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="36" height="36" rx="9" fill="#4F46E5"/>
        <path d="M18 10v16M11 10a2 2 0 00-2 2v9a2 2 0 002 2h7V10h-7zM25 10a2 2 0 012 2v9a2 2 0 01-2 2h-7V10h7z" stroke="white" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      leafmark
    </a>
    <nav class="nav" aria-label="{{ __('app.landing.nav.main') }}">
      <a href="#features">{{ __('app.landing.nav.features') }}</a>
      <a href="#import">{{ __('app.landing.nav.import') }}</a>
      <a href="#modules">{{ __('app.landing.nav.modules') }}</a>
      <a href="#install">{{ __('app.landing.nav.install') }}</a>
      <a href="#faq">{{ __('app.landing.nav.faq') }}</a>
      <a href="{{ $repoUrl }}">GitHub</a>
      <button class="lang" type="button" popovertarget="languages" aria-label="{{ __('app.landing.nav.language') }}: {{ $languageNames[$locale] ?? $locale }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg>
        {{ strtoupper($locale) }}
      </button>
      <a class="gh" href="{{ route('login') }}">{{ __('app.landing.hero.login') }}</a>
    </nav>
  </div>
  <ul class="languages" id="languages" popover aria-label="{{ __('app.landing.nav.language') }}">
    @foreach($languageNames as $code => $name)
    <li><a href="/?lang={{ $code }}" lang="{{ $code }}" hreflang="{{ $code }}" @if($code === $locale) aria-current="true" @endif>{{ $name }}</a></li>
    @endforeach
  </ul>
</header>

<main id="main">

<!-- Hero -->
<div class="hero">
  <div class="wrap bento">
    <div class="tile tile-main">
      <div class="tile-copy">
        <p class="eyebrow">{{ __('app.landing.hero.eyebrow') }}</p>
        <h1>{{ __('app.landing.hero.title') }} <span>{{ __('app.landing.hero.title_accent') }}</span></h1>
        <p class="lead">{{ __('app.landing.hero.lead') }}</p>
        <div class="ctas">
          @if($invitationOnly)
          <a class="btn btn-primary" href="{{ route('invitations.request') }}">{{ __('app.landing.ways.invite.button') }}</a>
          @elseif($registrationOpen)
          <a class="btn btn-primary" href="{{ route('register') }}">{{ __('app.landing.hero.register') }}</a>
          @else
          <a class="btn btn-primary" href="{{ route('login') }}">{{ __('app.landing.hero.login') }}</a>
          @endif
          <a class="btn btn-ghost" href="#install">{{ __('app.landing.hero.install') }}</a>
        </div>
      </div>
      <div class="shelf" aria-hidden="true">
        <span class="book book-amber" style="--h:74%;--w:1;--i:0">Momo</span>
        <span class="book book-light" style="--h:92%;--w:1.5;--i:1">Middlemarch</span>
        <span class="book book-green" style="--h:80%;--w:1.1;--i:2">Dune</span>
        <span class="book book-indigo" style="--h:66%;--w:0.9;--i:3">Emma</span>
        <span class="book book-pink" style="--h:86%;--w:1.2;--i:4">Beloved</span>
        <span class="book book-deep" style="--h:98%;--w:1.6;--i:5">Ulysses</span>
        <span class="book book-light" style="--h:78%;--w:1;--i:6">Persuasion</span>
        <span class="book book-amber" style="--h:88%;--w:1.2;--i:7">Kindred</span>
        <span class="book book-indigo" style="--h:95%;--w:1.3;--i:8">Frankenstein</span>
        <span class="book book-green" style="--h:64%;--w:0.9;--i:9">Heidi</span>
        <span class="book book-pink" style="--h:82%;--w:1.3;--i:10">Jane Eyre</span>
        <span class="book book-deep" style="--h:90%;--w:1.1;--i:11">Dracula</span>
        <span class="book book-light" style="--h:70%;--w:1;--i:12">Walden</span>
      </div>
    </div>

    <div class="tile tile-reading" role="img" aria-label="{{ __('app.landing.hero.reading_aria', ['title' => __('app.landing.hero.book_title')]) }}">
      <p class="tile-label">{{ __('app.landing.hero.reading_label') }}</p>
      <div class="reading">
        <div class="cover"><span>{{ __('app.landing.hero.book_title') }}</span></div>
        <div class="reading-info">
          <p class="tile-title">{{ __('app.landing.hero.book_title') }}</p>
          <p class="tile-text">Ursula K. Le Guin</p>
          <div class="tags"><span class="tag tag-blue">{{ __('app.landing.hero.book_genre') }}</span><span class="tag tag-amber">{{ __('app.landing.hero.book_series') }}</span></div>
          <div class="progress-row"><span>{{ __('app.landing.hero.page') }}</span><strong>61 %</strong></div>
          <div class="progress-bar"><i></i></div>
        </div>
      </div>
    </div>

    <div class="tile tile-challenge" role="img" aria-label="{{ __('app.landing.hero.challenge_aria') }}">
      <p class="tile-label">{{ __('app.landing.hero.challenge_label') }}</p>
      <p class="challenge-num">18 <span>/ 24</span></p>
      <p class="tile-text">{{ __('app.landing.hero.challenge_text') }}</p>
      <div class="bars">
          <span style="height:35%"></span>
          <span style="height:50%"></span>
          <span style="height:40%"></span>
          <span style="height:65%"></span>
          <span style="height:55%"></span>
          <span style="height:80%"></span>
          <span style="height:70%"></span>
          <span class="hi" style="height:100%"></span>
          <span class="hi" style="height:90%"></span>
          <span style="height:30%"></span>
          <span style="height:20%"></span>
          <span style="height:15%"></span>
      </div>
    </div>

    <a class="tile tile-import" href="#import">
      <span class="tile-label">{{ __('app.landing.hero.import_label') }}</span>
      <span class="tile-title">{{ __('app.landing.hero.import_title') }}</span>
      <span class="sources">
        <span>Goodreads</span><span>Amazon</span><span>Google Books</span><span>Open Library</span><span>BookBrainz</span><span>Big Book API</span><span>DNB</span><span>{{ __('app.landing.hero.zip_backup') }}</span>
      </span>
    </a>

    <ul class="tile facts">
      <li><strong>0 €</strong><span>{{ __('app.landing.hero.fact_fees') }}</span></li>
      <li><strong>{{ count($languageNames) }}</strong><span>{{ __('app.landing.hero.fact_languages') }}</span></li>
      <li><strong>AGPL-3.0</strong><span>{{ __('app.landing.hero.fact_license') }}</span></li>
      <li><strong>8</strong><span>{{ __('app.landing.hero.fact_sources') }}</span></li>
    </ul>
  </div>
</div>

<!-- Features -->
<section id="features">
  <div class="wrap">
    <p class="kicker">{{ __('app.landing.features.kicker') }}</p>
    <h2>{{ __('app.landing.features.title') }}</h2>
    <p class="intro">{{ __('app.landing.features.intro') }}</p>
    <div class="grid">
      @foreach(__('app.landing.features.items') as $key => $item)
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">{!! $icons[$key] !!}</svg></div>
        <h3>{{ $item['title'] }}</h3>
        <p>{{ $item['text'] }}</p>
      </article>
      @endforeach
    </div>
  </div>
</section>

<!-- How it works -->
<section class="alt" id="how">
  <div class="wrap">
    <p class="kicker">{{ __('app.landing.how.kicker') }}</p>
    <h2>{{ __('app.landing.how.title') }}</h2>
    <p class="intro">{{ __('app.landing.how.intro') }}</p>
    <ol class="steps">
      @foreach(__('app.landing.how.steps') as $step)
      <li><h3>{{ $step['title'] }}</h3><p>{{ $step['text'] }}</p></li>
      @endforeach
    </ol>
  </div>
</section>

<!-- Import -->
<section class="import-band" id="import">
  <div class="wrap">
    <p class="kicker">{{ __('app.landing.import.kicker') }}</p>
    <h2>{{ __('app.landing.import.title') }}</h2>
    <p class="intro">{{ __('app.landing.import.intro') }}</p>
    <div class="grid">
      @foreach(__('app.landing.import.items') as $key => $item)
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">{!! $icons[$key] !!}</svg></div>
        <h3>{{ $item['title'] }}</h3>
        <p>{{ $item['text'] }}</p>
        @if($key === 'sources')
        <a class="more" href="{{ $repoUrl }}/wiki/{{ $wiki['import'] }}">{{ __('app.landing.import.more') }} →</a>
        @endif
      </article>
      @endforeach
    </div>
  </div>
</section>

<!-- Modules -->
<section id="modules">
  <div class="wrap">
    <p class="kicker">{{ __('app.landing.modules.kicker') }}</p>
    <h2>{{ __('app.landing.modules.title') }}</h2>
    <p class="intro">{{ __('app.landing.modules.intro') }}</p>
    <div class="grid">
      @foreach(__('app.landing.modules.items') as $key => $item)
      <article class="card"><h3>{{ $item['title'] }}</h3><p>{{ $item['text'] }}</p><a class="more" href="{{ $repoUrl }}/wiki/{{ $wiki[$key] }}">{{ __('app.landing.modules.more') }} →</a></article>
      @endforeach
    </div>
  </div>
</section>

@if($invitationOnly)
<!-- Two ways: self-hosting or an invitation -->
<section id="start">
  <div class="wrap">
    <p class="kicker">{{ __('app.landing.ways.kicker') }}</p>
    <h2>{{ __('app.landing.ways.title') }}</h2>
    <p class="intro">{{ __('app.landing.ways.intro') }}</p>
    <div class="grid two">
      <article class="card">
        <h3>{{ __('app.landing.ways.host.title') }}</h3>
        <p>{{ __('app.landing.ways.host.text') }}</p>
        <div class="ctas">
          <a class="btn btn-ghost" href="{{ $repoUrl }}/wiki/Installation-und-Betrieb">{{ __('app.landing.ways.host.guide') }}</a>
          <a class="btn btn-ghost" href="{{ $repoUrl }}">{{ __('app.landing.ways.host.source') }}</a>
        </div>
        <a class="more" href="{{ config('app.server_guide_url') }}">{{ __('app.landing.install.server_guide') }} →</a>
      </article>
      <article class="card">
        <h3>{{ __('app.landing.ways.invite.title') }}</h3>
        <p>{{ __('app.landing.ways.invite.text') }}</p>
        <div class="ctas">
          <a class="btn btn-primary" href="{{ route('invitations.request') }}">{{ __('app.landing.ways.invite.button') }}</a>
        </div>
      </article>
    </div>
  </div>
</section>
@endif

<!-- Installation -->
<section class="alt" id="install">
  <div class="wrap">
    <p class="kicker">{{ __('app.landing.install.kicker') }}</p>
    <h2>{{ __('app.landing.install.title') }}</h2>
    <p class="intro">{{ __('app.landing.install.intro') }}</p>
    <ol class="steps three">
      @foreach(__('app.landing.install.steps') as $step)
      <li><h3>{{ $step['title'] }}</h3><p>{!! str_replace(':file', '<code>deploy/docker-compose.coolify.yml</code>', e($step['text'])) !!}</p></li>
      @endforeach
    </ol>
    <p style="margin-top: 28px;"><a class="btn btn-primary" href="{{ $repoUrl }}/wiki/Installation-und-Betrieb">{{ __('app.landing.install.guide') }}</a></p>
    <p><a href="{{ config('app.server_guide_url') }}">{{ __('app.landing.install.server_guide') }} →</a></p>
  </div>
</section>

<!-- FAQ -->
<section class="faq" id="faq">
  <div class="wrap">
    <p class="kicker">{{ __('app.landing.faq.kicker') }}</p>
    <h2>{{ __('app.landing.faq.title') }}</h2>
    @foreach($faq as $item)
    <details @if($loop->first) open @endif><summary>{{ $item['question'] }}</summary><p>{{ $item['answer'] }}</p></details>
    @endforeach
  </div>
</section>

</main>

<footer>
  <div class="wrap">
    <span>{{ __('app.landing.footer') }}</span>
    <nav aria-label="{{ __('app.landing.nav.footer') }}">
      <a href="{{ $repoUrl }}">GitHub</a>
      <a href="{{ $repoUrl }}/wiki">Wiki</a>
      <a href="{{ $repoUrl }}/issues">Issues</a>
      <a href="{{ $repoUrl }}/blob/main/LICENSE">{{ __('app.landing.nav.license') }}</a>
      @if(\App\Models\SystemSetting::areLegalPagesPublished())
      <a href="{{ route('legal.imprint') }}">{{ __('app.legal.imprint') }}</a>
      <a href="{{ route('legal.privacy') }}">{{ __('app.legal.privacy') }}</a>
      <a href="{{ route('legal.terms') }}">{{ __('app.legal.terms') }}</a>
      @endif
    </nav>
  </div>
</footer>

</body>
</html>
