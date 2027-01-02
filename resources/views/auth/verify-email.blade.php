@extends('layouts.app')

@section('title', __('app.verify_email.title'))

@section('content')
<div class="flex items-center justify-center px-4">
    <div class="max-w-md w-full space-y-6 text-center">
        <h2 class="mt-6 text-3xl font-extrabold text-gray-900">{{ __('app.verify_email.title') }}</h2>
        <p class="text-gray-600 break-words">{{ __('app.verify_email.intro', ['email' => $email]) }}</p>
        <p class="text-sm text-gray-600">{{ __('app.verify_email.hint') }}</p>

        <form method="POST" action="{{ route('verification.resend') }}" data-busy="{{ __('app.progress.sending') }}">
            @csrf
            <button type="submit"
                    class="w-full flex justify-center py-3 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                {{ __('app.verify_email.resend_button') }}
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="py-3 text-sm font-medium text-indigo-600 hover:text-indigo-500">{{ __('app.nav.logout') }}</button>
        </form>
    </div>
</div>
@endsection
