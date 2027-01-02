@extends('layouts.app')

@section('title', __('app.invitation.request'))

@section('content')
@php($input = 'mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-gray-900 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500')
<div class="flex items-center justify-center px-4">
    <div class="max-w-md w-full">
        @if(session('requested'))
            <div class="text-center" role="status">
                <h1 class="text-3xl font-extrabold text-gray-900">{{ __('app.invitation.requested_title') }}</h1>
                <p class="mt-4 text-gray-600">{{ __('app.invitation.requested_text') }}</p>
            </div>
        @elseif(session('confirmed'))
            <div class="text-center" role="status">
                <h1 class="text-3xl font-extrabold text-gray-900">{{ __('app.invitation.confirmed_title') }}</h1>
                <p class="mt-4 text-gray-600">{{ session('confirmed') }}</p>
            </div>
        @else
            <h1 class="text-center text-3xl font-extrabold text-gray-900">{{ __('app.invitation.request') }}</h1>
            <p class="mt-4 text-center text-gray-600">{{ __('app.invitation.intro') }}</p>

            <form class="mt-8 space-y-4" method="POST" action="{{ route('invitations.request.submit') }}" data-busy="{{ __('app.progress.sending') }}">
                @csrf
                {{-- Invisible for people, bots fill it in --}}
                <div class="hidden" aria-hidden="true">
                    <label for="website">Website</label>
                    <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                </div>

                @foreach([
                    'first_name' => ['type' => 'text', 'max' => 100, 'autocomplete' => 'given-name'],
                    'last_name' => ['type' => 'text', 'max' => 100, 'autocomplete' => 'family-name'],
                    'email' => ['type' => 'email', 'max' => 255, 'autocomplete' => 'email'],
                    'phone' => ['type' => 'tel', 'max' => 50, 'autocomplete' => 'tel', 'optional' => true],
                ] as $name => $field)
                    <div>
                        <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">{{ __('app.invitation.'.$name) }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" type="{{ $field['type'] }}" maxlength="{{ $field['max'] }}" autocomplete="{{ $field['autocomplete'] }}"
                               value="{{ old($name) }}" class="{{ $input }}" @unless($field['optional'] ?? false) required @endunless
                               @error($name) aria-invalid="true" aria-describedby="{{ $name }}_error" @enderror>
                        @error($name)
                            <p id="{{ $name }}_error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div>
                    <label for="message" class="block text-sm font-medium text-gray-700">{{ $contactName !== '' ? __('app.invitation.message', ['name' => $contactName]) : __('app.invitation.message_operator') }}</label>
                    <textarea id="message" name="message" rows="4" maxlength="1000" required class="{{ $input }}"
                              @error('message') aria-invalid="true" aria-describedby="message_error" @enderror>{{ old('message') }}</textarea>
                    @error('message')
                        <p id="message_error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @if(\App\Models\SystemSetting::areLegalPagesPublished())
                    <p class="text-sm text-gray-600">{{ __('app.invitation.privacy') }}
                        <a href="{{ route('legal.privacy') }}" class="font-medium text-indigo-600 underline hover:text-indigo-500">{{ __('app.legal.privacy') }}</a></p>
                @endif

                <button type="submit" class="w-full rounded-md bg-indigo-600 px-4 py-3 text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">{{ __('app.invitation.submit') }}</button>

                <p class="text-center"><a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">{{ __('app.register.have_account') }}</a></p>
            </form>
        @endif
    </div>
</div>
@endsection
