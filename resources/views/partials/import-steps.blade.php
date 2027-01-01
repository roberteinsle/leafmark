{{-- The imports have two steps: choose the file, check the preview --}}
<p class="mt-4 text-sm font-medium text-gray-700">{{ __('app.progress.step', ['current' => $current, 'total' => 2]) }}: {{ __($current === 1 ? 'app.progress.choose_file' : 'app.progress.check_and_import') }}</p>
<div class="mt-2 grid grid-cols-2 gap-2" aria-hidden="true">
    <span class="h-2 rounded-full bg-indigo-600"></span>
    <span class="h-2 rounded-full {{ $current === 2 ? 'bg-indigo-600' : 'bg-gray-200' }}"></span>
</div>
