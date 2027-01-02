@extends('layouts.app')

@section('title', __('app.invitation.confirm_title'))

@section('content')
<div class="flex items-center justify-center px-4">
    <div class="max-w-md w-full space-y-6 text-center">
        <h1 class="text-3xl font-extrabold text-gray-900">{{ __('app.invitation.confirm_title') }}</h1>
        <p class="text-gray-600 break-words">{{ __('app.invitation.confirm_intro', ['email' => $invitation->email]) }}</p>
        {{-- Shown because somebody else may have entered this address --}}
        <div class="rounded-lg bg-white p-4 text-left shadow">
            <p class="break-words font-semibold text-gray-900">{{ $invitation->fullName() }}</p>
            <p class="mt-1 whitespace-pre-line break-words text-gray-700">{{ $invitation->message }}</p>
        </div>
        <form method="POST" action="{{ route('invitations.confirm.submit', $token) }}" data-busy="{{ __('app.progress.sending') }}">
            @csrf
            <button type="submit" class="w-full rounded-md bg-indigo-600 px-4 py-3 text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">{{ __('app.invitation.confirm_button') }}</button>
        </form>
    </div>
</div>
@endsection
