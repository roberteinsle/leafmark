{{--
    Project landing page, shown at / when PROJECT_REPOSITORY is set (otherwise: welcome.blade.php).
    English only on purpose: it is the public page for the project, not part of the app UI.
--}}
@php
    $site = rtrim(config('app.url'), '/');
    $repoUrl = 'https://github.com/'.config('app.project_repository');
    $registrationOpen = \App\Models\SystemSetting::isRegistrationEnabled();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Leafmark – open-source book tracking for your whole family</title>
  <meta name="description" content="Leafmark is a free, self-hosted open-source web app to track your book collection and reading progress. Search by ISBN or import from Goodreads, set yearly reading challenges, and keep your library on your own server.">
  @if(config('services.google_site_verification'))
  <meta name="google-site-verification" content="{{ config('services.google_site_verification') }}">
  @endif
  <meta name="theme-color" content="#4F46E5">
  <meta name="robots" content="index, follow, max-image-preview:large">
  <link rel="canonical" href="{{ $site }}/">
  <meta property="og:title" content="Leafmark – your book collection. Always know what you've read.">
  <meta property="og:description" content="Free, open-source and self-hosted: track reading progress, set yearly challenges, import from Goodreads and six book APIs. For your whole family, on your own server.">
  <meta property="og:type" content="website">
  <meta property="og:url" content="{{ $site }}/">
  <meta property="og:locale" content="en_GB">
  <meta property="og:site_name" content="Leafmark">
  <meta property="og:image" content="{{ $site }}/landing/og.png">
  <meta property="og:image:width" content="1280">
  <meta property="og:image:height" content="640">
  <meta property="og:image:alt" content="Leafmark: your book collection, with reading progress, yearly challenges and statistics">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="/landing/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/landing/style.css?v={{ config('app.version') }}">
  <script type="application/ld+json">
  {
    "@@context": "https://schema.org",
    "@@graph": [
      {
        "@@type": "SoftwareApplication",
        "@@id": "{{ $site }}/#app",
        "name": "Leafmark",
        "description": "Free, self-hosted open-source web app to track a book collection: reading status and page progress, yearly reading challenges, statistics, tags, series, cover images, import from Goodreads CSV and six external book APIs, multi-user with family accounts.",
        "applicationCategory": "LifestyleApplication",
        "operatingSystem": "Web browser; server: Docker with PostgreSQL",
        "url": "{{ $site }}/",
        "image": "{{ $site }}/landing/og.png",
        "license": "https://www.gnu.org/licenses/agpl-3.0.html",
        "isAccessibleForFree": true,
        "codeRepository": "{{ $repoUrl }}",
        "softwareHelp": "{{ $repoUrl }}/wiki",
        "programmingLanguage": "PHP",
        "inLanguage": ["en", "de", "fr", "it", "es", "pl"],
        "featureList": [
          "Reading status: want to read, currently reading, read",
          "Page progress with history chart",
          "Yearly reading challenges with automatic tracking",
          "Tags with colour support and series with position ordering",
          "Cover images: upload, reorder, set primary",
          "Statistics: books per year, pages, ratings, top authors",
          "Import from Goodreads CSV, library ZIP backup, Amazon, Google Books, Open Library, BookBrainz, Big Book API, Deutsche Nationalbibliothek",
          "Multi-user with individual collections and family accounts",
          "Sign-in without passwords: passkeys, magic links; password always requires TOTP 2FA",
          "English, German, French, Italian, Spanish, Polish"
        ],
        "offers": { "@@type": "Offer", "price": "0", "priceCurrency": "EUR" }
      },
      {
        "@@type": "WebSite",
        "@@id": "{{ $site }}/#website",
        "url": "{{ $site }}/",
        "name": "Leafmark",
        "inLanguage": "en",
        "about": { "@@id": "{{ $site }}/#app" }
      },
      {
        "@@type": "FAQPage",
        "mainEntity": [
          { "@@type": "Question", "name": "What is Leafmark?", "acceptedAnswer": { "@@type": "Answer", "text": "Leafmark is a free, open-source web app to track your personal book collection. You add books by searching across six external sources or by scanning an ISBN, log your reading progress, set yearly challenges and explore your reading statistics. It runs on your own server." } },
          { "@@type": "Question", "name": "What do I need to run Leafmark?", "acceptedAnswer": { "@@type": "Answer", "text": "A small server that runs Docker, a PostgreSQL database, a domain with HTTPS and optionally an SMTP account for passwordless sign-in links. The reference setup is Coolify; any Docker Compose host works." } },
          { "@@type": "Question", "name": "Can the whole family use it?", "acceptedAnswer": { "@@type": "Answer", "text": "Yes. Every user has their own independent book collection. Family members can be grouped with join codes; statistics and challenges are always per user. Admins can see usage statistics but never other users' books." } },
          { "@@type": "Question", "name": "Can I import my Goodreads library?", "acceptedAnswer": { "@@type": "Answer", "text": "Yes. Export your Goodreads library as a CSV file and import it into Leafmark. Shelves become reading status or tags, the series and author are extracted automatically, and a preview step lets you check for duplicates before the import runs." } },
          { "@@type": "Question", "name": "Where does book data come from?", "acceptedAnswer": { "@@type": "Answer", "text": "Leafmark searches across up to six sources in one query: Google Books, Open Library, BookBrainz, Deutsche Nationalbibliothek, Big Book API and Amazon (by URL). Open Library, BookBrainz and the DNB are free and need no API key." } },
          { "@@type": "Question", "name": "Which languages does Leafmark support?", "acceptedAnswer": { "@@type": "Answer", "text": "English, German, French, Italian, Spanish and Polish. Every user picks their own language in the settings; the server default is set with APP_LOCALE." } },
          { "@@type": "Question", "name": "Is Leafmark free?", "acceptedAnswer": { "@@type": "Answer", "text": "Yes. Leafmark is free software under the GNU Affero General Public License v3.0. There are no licence fees, no subscriptions and no telemetry. You only pay for the server you run it on." } }
        ]
      }
    ]
  }
  </script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>

<header class="top">
  <div class="wrap">
    <a class="brand" href="/" aria-label="Leafmark home">
      <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="36" height="36" rx="9" fill="#4F46E5"/>
        <path d="M18 10v16M11 10a2 2 0 00-2 2v9a2 2 0 002 2h7V10h-7zM25 10a2 2 0 012 2v9a2 2 0 01-2 2h-7V10h7z" stroke="white" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
      leafmark
    </a>
    <nav class="nav" aria-label="Main">
      <a href="#features">Features</a>
      <a href="#import">Import</a>
      <a href="#modules">What's included</a>
      <a href="#install">Installation</a>
      <a href="#faq">FAQ</a>
      <a href="{{ $repoUrl }}">GitHub</a>
      <a class="gh" href="{{ route('login') }}">Sign in</a>
    </nav>
  </div>
</header>

<main id="main">

<!-- Hero -->
<div class="hero">
  <div class="wrap bento">
    <div class="tile tile-main">
      <div class="tile-copy">
        <p class="eyebrow">Open source · free · self-hosted</p>
        <h1>Your book collection. <span>Always know what you've read.</span></h1>
        <p class="lead">Leafmark tracks your library, reading progress and yearly goals. For your whole family, on your own server.</p>
        <div class="ctas">
          @if($registrationOpen)
          <a class="btn btn-primary" href="{{ route('register') }}">Create account</a>
          @else
          <a class="btn btn-primary" href="{{ route('login') }}">Sign in</a>
          @endif
          <a class="btn btn-ghost" href="#install">Install on your own server</a>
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

    <div class="tile tile-reading" role="img" aria-label="Example: The Left Hand of Darkness, page 214 of 352, 61 % read">
      <p class="tile-label">Currently reading</p>
      <div class="reading">
        <div class="cover"><span>The Left Hand of Darkness</span></div>
        <div class="reading-info">
          <p class="tile-title">The Left Hand of Darkness</p>
          <p class="tile-text">Ursula K. Le Guin</p>
          <div class="tags"><span class="tag tag-blue">Sci-Fi</span><span class="tag tag-amber">Hainish Cycle</span></div>
          <div class="progress-row"><span>Page 214 of 352</span><strong>61 %</strong></div>
          <div class="progress-bar"><i></i></div>
        </div>
      </div>
    </div>

    <div class="tile tile-challenge" role="img" aria-label="Example: reading challenge with 18 of 24 books read">
      <p class="tile-label">Reading challenge</p>
      <p class="challenge-num">18 <span>/ 24</span></p>
      <p class="tile-text">books read this year</p>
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
      <span class="tile-label">Search and import</span>
      <span class="tile-title">Bring your library with you</span>
      <span class="sources">
        <span>Goodreads</span><span>Amazon</span><span>Google Books</span><span>Open Library</span><span>BookBrainz</span><span>Big Book API</span><span>DNB</span><span>ZIP backup</span>
      </span>
    </a>

    <ul class="tile facts">
      <li><strong>0 €</strong><span>licence fees</span></li>
      <li><strong>6</strong><span>languages</span></li>
      <li><strong>AGPL-3.0</strong><span>open source</span></li>
      <li><strong>8</strong><span>import sources</span></li>
    </ul>
  </div>
</div>

<!-- Features -->
<section id="features">
  <div class="wrap">
    <p class="kicker">Made for readers</p>
    <h2>Everything your library needs</h2>
    <p class="intro">Most reading apps are locked to a cloud service or stop at a simple list. Leafmark gives you a complete library — with progress, history and statistics — that runs on your own server and belongs to you.</p>
    <div class="grid">
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg></div>
        <h3>Search across six sources</h3>
        <p>Search by title, author or ISBN and Leafmark queries Google Books, Open Library, BookBrainz, the German National Library, Big Book API and Amazon at once. Results are merged and deduplicated by ISBN.</p>
      </article>
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg></div>
        <h3>Reading progress</h3>
        <p>Log the page you are on, see how far you have come as a percentage and explore a history chart of every session. Leafmark also tracks when you started and finished each book.</p>
      </article>
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/></svg></div>
        <h3>Yearly reading challenges</h3>
        <p>Set a goal for the year and watch the progress bar grow as you finish books. The stats page shows how the year compares to previous ones, with a month-by-month breakdown.</p>
      </article>
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg></div>
        <h3>Tags, series and covers</h3>
        <p>Organise books with colour-coded tags and group them into series with position ordering. Each book can have multiple cover images — upload your own, reorder them and pick the primary.</p>
      </article>
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg></div>
        <h3>Family accounts</h3>
        <p>Every user has their own independent collection. Group family members with join codes so they can find each other; statistics and challenges are always personal and never shared.</p>
      </article>
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
        <h3>Your data, your server</h3>
        <p>Leafmark runs on your own server. No telemetry, no cloud account, no subscription. Sign in with a passkey, a single-use email link or a password with mandatory two-factor authentication.</p>
      </article>
    </div>
  </div>
</section>

<!-- How it works -->
<section class="alt" id="how">
  <div class="wrap">
    <p class="kicker">How it works</p>
    <h2>From empty shelf to full library in minutes</h2>
    <p class="intro">Search for a book, add it, start reading. Leafmark keeps up with you.</p>
    <ol class="steps">
      <li><h3>Search or import</h3><p>Search by title, author or ISBN across six sources, paste an Amazon URL, or import your entire Goodreads library in one go.</p></li>
      <li><h3>Set your status</h3><p>Mark a book as Want to Read, Currently Reading or Read. Leafmark records when you started and finished.</p></li>
      <li><h3>Log your progress</h3><p>Update your current page whenever you read. The history chart shows how your reading pace changed over time.</p></li>
      <li><h3>Explore your stats</h3><p>See which year you read the most, your top authors, your average rating and how close you are to this year's challenge.</p></li>
    </ol>
  </div>
</section>

<!-- Import -->
<section class="import-band" id="import">
  <div class="wrap">
    <p class="kicker">Import from anywhere</p>
    <h2>Bring your library with you</h2>
    <p class="intro">Leafmark searches multiple sources in one query and imports from wherever your books already are.</p>
    <div class="grid">
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg></div>
        <h3>Goodreads CSV</h3>
        <p>Export your Goodreads library as a CSV file and import it. Shelves become reading status or tags, series are extracted from the title, and a preview step shows duplicates before the import runs.</p>
      </article>
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg></div>
        <h3>Library backup (ZIP)</h3>
        <p>Export your entire library — books, covers, tags, progress and challenges — as a ZIP archive. Import it on another instance with duplicate handling: skip, overwrite or keep both.</p>
      </article>
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg></div>
        <h3>Six book sources</h3>
        <p>Google Books, Open Library, BookBrainz and the Deutsche Nationalbibliothek need no API key. Big Book API and Google Books gain richer data with an optional key set in the admin settings.</p>
        <a class="more" href="{{ $repoUrl }}/wiki/B%C3%BCcher-und-Import">About import sources →</a>
      </article>
    </div>
  </div>
</section>

<!-- Modules -->
<section id="modules">
  <div class="wrap">
    <p class="kicker">Everything in one place</p>
    <h2>What Leafmark covers</h2>
    <p class="intro">Every feature is described in detail in the wiki.</p>
    <div class="grid">
      <article class="card"><h3>Books & shelves</h3><p>Add, edit, rate and review books. Grid and table views with configurable columns per shelf.</p><a class="more" href="{{ $repoUrl }}/wiki/B%C3%BCcher-und-Import">Read more →</a></article>
      <article class="card"><h3>Reading progress</h3><p>Current page, percentage done, history chart and purchase details (date, price, format).</p><a class="more" href="{{ $repoUrl }}/wiki/Lesen-und-Statistik">Read more →</a></article>
      <article class="card"><h3>Statistics</h3><p>Books and pages per year, year-over-year chart, top authors, language and format breakdown.</p><a class="more" href="{{ $repoUrl }}/wiki/Lesen-und-Statistik">Read more →</a></article>
      <article class="card"><h3>Reading challenges</h3><p>Yearly goals with automatic tracking; integrated into the stats page.</p><a class="more" href="{{ $repoUrl }}/wiki/Lesen-und-Statistik">Read more →</a></article>
      <article class="card"><h3>Tags & series</h3><p>Colour-coded tags, bulk operations and series with position ordering and a series view.</p><a class="more" href="{{ $repoUrl }}/wiki/B%C3%BCcher-und-Import">Read more →</a></article>
      <article class="card"><h3>Import & export</h3><p>Goodreads CSV, library ZIP backup, Amazon URLs and six external book APIs.</p><a class="more" href="{{ $repoUrl }}/wiki/B%C3%BCcher-und-Import">Read more →</a></article>
      <article class="card"><h3>Family accounts</h3><p>Individual collections, join codes, family group view.</p><a class="more" href="{{ $repoUrl }}/wiki/Anmeldung-und-Sicherheit">Read more →</a></article>
      <article class="card"><h3>Sign-in & security</h3><p>Passkeys, single-use email links, password with mandatory TOTP 2FA and recovery codes.</p><a class="more" href="{{ $repoUrl }}/wiki/Anmeldung-und-Sicherheit">Read more →</a></article>
      <article class="card"><h3>Administration</h3><p>User management, registration modes, SMTP and API key settings — all from the browser.</p><a class="more" href="{{ $repoUrl }}/wiki/Administration">Read more →</a></article>
    </div>
  </div>
</section>

<!-- Installation -->
<section class="alt" id="install">
  <div class="wrap">
    <p class="kicker">Installation</p>
    <h2>Up and running in an afternoon</h2>
    <p class="intro">Leafmark ships as a ready-made Docker image from the GitHub Container Registry. You need a small server, a domain with HTTPS and optionally an SMTP account for passwordless sign-in. No programming required.</p>
    <ol class="steps three">
      <li><h3>Server &amp; database</h3><p>A small virtual machine or home server with Docker, for example managed with Coolify, and a PostgreSQL database. The database is set up automatically on first start.</p></li>
      <li><h3>Deploy the image</h3><p>Start the Leafmark image with its environment variables using <code>deploy/docker-compose.coolify.yml</code>. Set the domain, the app key and the database credentials.</p></li>
      <li><h3>Register &amp; start reading</h3><p>Open your domain. The first registered account becomes the admin. Search for a book, add it and start tracking.</p></li>
    </ol>
    <p style="margin-top: 28px;"><a class="btn btn-primary" href="{{ $repoUrl }}/wiki/Installation-und-Betrieb">Step-by-step installation guide</a></p>
  </div>
</section>

<!-- FAQ -->
<section class="faq" id="faq">
  <div class="wrap">
    <p class="kicker">FAQ</p>
    <h2>Frequently asked questions</h2>
    <details open><summary>What is Leafmark?</summary><p>Leafmark is a free, open-source web app to track your personal book collection. You add books by searching across six external sources or by scanning an ISBN, log your reading progress, set yearly challenges and explore your reading statistics. It runs on your own server.</p></details>
    <details><summary>What do I need to run Leafmark?</summary><p>A small server that runs Docker, a PostgreSQL database, a domain with HTTPS and optionally an SMTP account for passwordless sign-in links. The reference setup is Coolify; any Docker Compose host works.</p></details>
    <details><summary>Can the whole family use it?</summary><p>Yes. Every user has their own independent book collection. Family members can be grouped with join codes; statistics and challenges are always personal and never shared. Admins can see usage statistics but never other users' books.</p></details>
    <details><summary>Can I import my Goodreads library?</summary><p>Yes. Export your Goodreads library as a CSV file and import it into Leafmark. Shelves become reading status or tags, the series and main author are extracted automatically, and a preview step lets you check for duplicates before the import runs.</p></details>
    <details><summary>Where does book data come from?</summary><p>Leafmark searches across up to six sources in one query: Google Books, Open Library, BookBrainz, Deutsche Nationalbibliothek, Big Book API and Amazon (by URL). Open Library, BookBrainz and the DNB are free and need no API key.</p></details>
    <details><summary>Which languages does Leafmark support?</summary><p>English, German, French, Italian, Spanish and Polish. Every user picks their own language in the settings; the server default is set with <code>APP_LOCALE</code>.</p></details>
    <details><summary>Is Leafmark free?</summary><p>Yes. Leafmark is free software under the GNU Affero General Public License v3.0. There are no licence fees, no subscriptions and no telemetry. You only pay for the server you run it on.</p></details>
  </div>
</section>

</main>

<footer>
  <div class="wrap">
    <span>Leafmark · open source under AGPL-3.0</span>
    <nav aria-label="Footer">
      <a href="{{ $repoUrl }}">GitHub</a>
      <a href="{{ $repoUrl }}/wiki">Wiki</a>
      <a href="{{ $repoUrl }}/issues">Issues</a>
      <a href="{{ $repoUrl }}/blob/main/LICENSE">License</a>
      @if(\App\Models\SystemSetting::areLegalPagesPublished())
      <a href="{{ route('legal.imprint', ['lang' => 'en']) }}">Legal notice (Impressum)</a>
      <a href="{{ route('legal.privacy', ['lang' => 'en']) }}">Privacy policy</a>
      <a href="{{ route('legal.terms', ['lang' => 'en']) }}">Terms of use</a>
      @endif
    </nav>
  </div>
</footer>

</body>
</html>
