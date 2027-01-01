@extends('layouts.app')

@section('title', __('app.tags.edit'))

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('tags.index') }}" class="text-indigo-600 hover:text-indigo-700 flex items-center">
            <svg class="h-5 w-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            {{ __('app.tags.back') }}
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-lg p-8">
        <div class="flex justify-between items-start mb-8">
            <h1 class="text-3xl font-bold text-gray-900">{{ __('app.tags.edit') }}</h1>
            @if($tag->is_default)
            <span class="px-3 py-1 text-sm font-medium bg-gray-100 text-gray-600 rounded">{{ __('app.tags.default') }}</span>
            @endif
        </div>

        <form method="POST" action="{{ route('tags.update', $tag) }}" data-warn-unsaved class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700">{{ __('app.tags.name') }} *</label>
                <input type="text" name="name" id="name" required value="{{ old('name', $tag->name) }}"
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('name') border-red-500 @enderror">
                @error('name')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">{{ __('app.tags.description') }}</label>
                <textarea name="description" id="description" rows="3"
                          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('description') border-red-500 @enderror">{{ old('description', $tag->description) }}</textarea>
                @error('description')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('app.tags.color') }}</label>
                <div class="grid grid-cols-5 gap-3">
                    @php
                    $colors = [
                        '#ef4444' => __('app.tags.colors.red'),
                        '#f97316' => __('app.tags.colors.orange'),
                        '#eab308' => __('app.tags.colors.yellow'),
                        '#22c55e' => __('app.tags.colors.green'),
                        '#06b6d4' => __('app.tags.colors.cyan'),
                        '#3b82f6' => __('app.tags.colors.blue'),
                        '#6366f1' => __('app.tags.colors.indigo'),
                        '#a855f7' => __('app.tags.colors.purple'),
                        '#ec4899' => __('app.tags.colors.pink'),
                        '#64748b' => __('app.tags.colors.gray'),
                    ];
                    $selectedColor = old('color', $tag->color ?? '#6366f1');
                    @endphp

                    @foreach($colors as $colorValue => $colorName)
                    <label class="flex flex-col items-center cursor-pointer">
                        <input type="radio" name="color" value="{{ $colorValue }}"
                               {{ $selectedColor === $colorValue ? 'checked' : '' }}
                               class="sr-only peer" required>
                        <div class="w-12 h-12 rounded-lg border-2 border-gray-300 peer-checked:border-gray-900 peer-checked:ring-2 peer-checked:ring-gray-900 transition-all"
                             style="background-color: {{ $colorValue }}"></div>
                        <span class="text-xs text-gray-600 mt-1">{{ $colorName }}</span>
                    </label>
                    @endforeach
                </div>
                @error('color')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end space-x-4 pt-6">
                <a href="{{ route('tags.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-medium py-2 px-6 rounded-lg">
                    {{ __('app.tags.cancel') }}
                </a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-6 rounded-lg">
                    {{ __('app.tags.save') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
