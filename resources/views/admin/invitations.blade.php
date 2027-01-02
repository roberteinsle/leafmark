@extends('layouts.app')

@section('title', __('app.invitation.admin_title'))

@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <a href="{{ route('admin.index') }}" class="inline-flex min-h-[44px] items-center text-sm text-indigo-600 hover:underline">← {{ __('app.admin.dashboard') }}</a>
    <h1 class="text-3xl font-bold text-gray-900">{{ __('app.invitation.admin_title') }}</h1>
    <p class="mt-2 mb-6 text-gray-600">{{ __('app.invitation.admin_intro', ['days' => \App\Models\Invitation::LIFETIME_DAYS, 'retention' => \App\Models\Invitation::RETENTION_DAYS]) }}</p>

    @unless(\App\Models\SystemSetting::isInvitationOnly())
        <p class="mb-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800">{{ __('app.invitation.admin_mode_off') }}
            <a href="{{ route('admin.settings') }}" class="underline">{{ __('app.admin.system_settings') }}</a></p>
    @endunless

    @forelse($invitations as $invitation)
        @php
            $state = $invitation->isExpired() ? 'expired' : $invitation->status;
            $hasAccount = (bool) $invitation->account();
            $color = ['pending' => 'bg-yellow-100 text-yellow-800', 'invited' => 'bg-green-100 text-green-800', 'rejected' => 'bg-red-100 text-red-800', 'expired' => 'bg-gray-100 text-gray-800'][$state];
        @endphp
        <article class="mb-4 rounded-lg bg-white p-6 shadow">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h2 class="min-w-0 break-words text-lg font-semibold text-gray-900">{{ $invitation->fullName() }}</h2>
                <span class="rounded px-2 py-0.5 text-xs font-medium {{ $color }}">{{ __('app.invitation.state_'.$state) }}</span>
            </div>
            <p class="mt-1 break-all text-sm text-gray-600">{{ $invitation->email }}@if($invitation->phone) · {{ $invitation->phone }}@endif · {{ $invitation->created_at->isoFormat('L') }}</p>
            <p class="mt-3 whitespace-pre-line break-words text-gray-800">{{ $invitation->message }}</p>
            @if($state === 'invited')
                <p class="mt-3 text-sm text-gray-500">{{ __('app.invitation.valid_until', ['date' => $invitation->expires_at->isoFormat('L')]) }}</p>
            @endif
            @if($hasAccount)
                <p class="mt-3 text-sm text-yellow-800">{{ __('app.invitation.admin_has_account') }}</p>
            @endif
            <div class="mt-4 flex flex-wrap gap-3">
                @unless($hasAccount)
                    <form method="POST" action="{{ route('admin.invitations.invite', $invitation) }}" data-busy="{{ __('app.progress.sending') }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700">{{ in_array($state, ['invited', 'expired']) ? __('app.invitation.send_again') : __('app.invitation.send') }}</button>
                    </form>
                @endunless
                @if($state !== 'rejected')
                    <form method="POST" action="{{ route('admin.invitations.reject', $invitation) }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50">{{ $state === 'pending' ? __('app.invitation.reject') : __('app.invitation.withdraw') }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.invitations.destroy', $invitation) }}" onsubmit="return confirm(@js(__('app.invitation.delete_confirm', ['email' => $invitation->email])))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">{{ __('app.invitation.delete') }}</button>
                </form>
            </div>
        </article>
    @empty
        <p class="rounded-lg bg-white p-6 text-gray-600 shadow">{{ __('app.invitation.admin_empty') }}</p>
    @endforelse

    {{ $invitations->links() }}
</div>
@endsection
