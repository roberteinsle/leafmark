@extends('layouts.app')

@section('title', __('app.family.join_family_button'))

@section('content')
<div class="flex items-center justify-center px-4">
    <div class="max-w-md w-full space-y-6 text-center">
        <h1 class="text-3xl font-extrabold text-gray-900 break-words">{{ $club->name }}</h1>
        <p class="text-gray-600">{{ __('app.invitation.join_with_code') }}</p>
        <code class="block rounded-lg border border-gray-300 bg-white px-4 py-3 text-2xl font-mono tracking-widest text-gray-900">{{ $club->join_code }}</code>
        <a href="{{ route('family.join') }}" class="block w-full rounded-md bg-indigo-600 px-4 py-3 text-sm font-medium text-white hover:bg-indigo-700">{{ __('app.family.join_family_button') }}</a>
    </div>
</div>
@endsection
