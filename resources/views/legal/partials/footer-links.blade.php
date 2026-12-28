@if(\App\Models\SystemSetting::areLegalPagesPublished())
<nav class="flex flex-wrap justify-center gap-x-6 text-sm" aria-label="{{ __('app.legal.nav') }}">
    <a href="{{ route('legal.imprint') }}" class="inline-flex items-center min-h-[44px] text-gray-600 hover:text-gray-900 hover:underline">{{ __('app.legal.imprint') }}</a>
    <a href="{{ route('legal.privacy') }}" class="inline-flex items-center min-h-[44px] text-gray-600 hover:text-gray-900 hover:underline">{{ __('app.legal.privacy') }}</a>
    <a href="{{ route('legal.terms') }}" class="inline-flex items-center min-h-[44px] text-gray-600 hover:text-gray-900 hover:underline">{{ __('app.legal.terms') }}</a>
</nav>
@endif
