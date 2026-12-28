<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>{{ rtrim(config('app.url'), '/') }}/</loc>
  </url>
@foreach(app(\App\Services\LanguageService::class)->getAvailableLanguages() as $code)
  <url>
    <loc>{{ rtrim(config('app.url'), '/') }}/?lang={{ $code }}</loc>
  </url>
@endforeach
</urlset>
