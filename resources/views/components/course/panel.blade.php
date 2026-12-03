{{-- A large rounded panel: the dark one (ink) or the gentle one (wash). --}}
@props(['tone' => 'ink'])

@php
    $look = match ($tone) {
        'wash' => 'bg-wash text-ink',
        default => 'bg-ink text-card',
    };
@endphp

<div data-panel {{ $attributes->class("rounded-panel px-6 py-10 sm:px-12 sm:py-14 $look") }}>{{ $slot }}</div>
