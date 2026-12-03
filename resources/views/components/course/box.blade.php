{{-- One numbered box of How it works: its number, a picture, its point (COURSE-06).
     The box is a list item, so a screen reader already says which of three it is;
     the big number and the picture are for the eye only. --}}
@props(['number', 'tone' => 'act'])

@php
    $look = match ($tone) {
        'conditions' => 'bg-conditions',
        'ruling' => 'bg-ruling',
        default => 'bg-act',
    };
@endphp

<li data-box {{ $attributes->class("flex min-w-0 flex-col gap-4 rounded-box p-6 text-ink $look") }}>
    <span data-number aria-hidden="true" class="font-display text-4xl font-extrabold leading-none tracking-tighter">{{ sprintf('%02d', $number) }}</span>
    <div data-picture aria-hidden="true" class="flex h-64 items-center justify-center">{{ $picture }}</div>
    <div>{{ $slot }}</div>
</li>
