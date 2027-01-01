@extends('layouts.app')

@section('title', __('app.register.title'))

@section('content')
<div class="flex items-center justify-center px-4">
    <div class="max-w-md w-full space-y-8">
        <div>
            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                {{ __('app.register.heading') }}
            </h2>
        </div>
        <form class="mt-8 space-y-6" method="POST" action="{{ route('register') }}">
            @csrf
            @isset($invitation)
                <input type="hidden" name="invitation" value="{{ $token }}">
                <p class="text-center text-sm text-gray-600">{{ __('app.invitation.register_intro') }}</p>
            @endisset
            <div class="rounded-md shadow-sm space-y-4">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">{{ __('app.register.name') }}</label>
                    <input id="name" name="name" type="text" required
                           class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('name') border-red-500 @enderror"
                           placeholder="{{ __('app.register.name_placeholder') }}" value="{{ old('name', isset($invitation) ? $invitation->fullName() : '') }}">
                    @error('name')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">{{ __('app.register.email') }}</label>
                    <input id="email" name="email" type="email" autocomplete="email" required
                           class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('email') border-red-500 @enderror"
                           placeholder="{{ __('app.register.email') }}" @isset($invitation) value="{{ $invitation->email }}" readonly @else value="{{ old('email') }}" @endisset>
                    @error('email')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">{{ __('app.register.password') }}</label>
                    <input id="password" name="password" type="password" required
                           class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('password') border-red-500 @enderror"
                           placeholder="{{ __('app.register.password') }}">
                    @error('password')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700">{{ __('app.register.password_confirmation') }}</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                           class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                           placeholder="{{ __('app.register.password_confirmation') }}">
                </div>

                @php
                    $registrationMode = isset($invitation) ? 'invitation' : \App\Models\SystemSetting::getRegistrationMode();
                @endphp

                @if($registrationMode === 'code')
                <div>
                    <label for="registration_code" class="block text-sm font-medium text-gray-700">{{ __('app.register.code') }}</label>
                    <input id="registration_code" name="registration_code" type="text" required
                           class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm @error('registration_code') border-red-500 @enderror"
                           placeholder="{{ __('app.register.code_placeholder') }}">
                    @error('registration_code')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                @endif

                @if($registrationMode === 'domain')
                @php
                    $allowedDomains = \App\Models\SystemSetting::getAllowedEmailDomains();
                @endphp
                @if(!empty($allowedDomains))
                <div class="bg-yellow-50 border border-yellow-200 rounded-md p-3">
                    <p class="text-sm text-yellow-800">
                        {{ __('app.register.domain_notice', ['domains' => implode(', ', array_map(fn($d) => '@'.$d, $allowedDomains))]) }}
                    </p>
                </div>
                @endif
                @endif
            </div>

            @if(\App\Models\SystemSetting::areLegalPagesPublished())
            <p class="text-center text-sm text-gray-600">
                {{ __('app.legal.register_age') }}
                {{ __('app.legal.register_terms') }}
                <a href="{{ route('legal.terms') }}" class="font-medium text-indigo-600 underline hover:text-indigo-500">{{ __('app.legal.terms') }}</a>.
                {{ __('app.legal.register_notice') }}
                <a href="{{ route('legal.privacy') }}" class="font-medium text-indigo-600 underline hover:text-indigo-500">{{ __('app.legal.privacy') }}</a>
            </p>
            @endif

            <div>
                <button type="submit"
                        class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    {{ __('app.register.submit') }}
                </button>
            </div>

            <div class="text-center">
                <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">
                    {{ __('app.register.have_account') }}
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
