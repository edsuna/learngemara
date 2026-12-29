{{-- One numbered box of How it works: its number, a picture, its point (COURSE-06).
     The box is a list item, so a screen reader already says which of three it is;
     the big number and the picture are for the eye only.
     On a phone the box is compact: the picture, drawn small, beside the number and
     the point (COURSE-25). From the sm width up the two wrappers step aside, so the
     box reads number, picture, point from the top, with the picture at its full size. --}}
@props(['number', 'tone' => 'act'])

@php
    $look = match ($tone) {
        'conditions' => 'bg-conditions',
        'ruling' => 'bg-ruling',
        default => 'bg-act',
    };
@endphp

<li data-box {{ $attributes->class("flex min-w-0 items-center gap-4 rounded-box p-4 text-ink sm:flex-col sm:items-stretch sm:p-6 $look") }}>
    <div data-picture aria-hidden="true" class="flex size-28 shrink-0 items-center justify-center sm:h-64 sm:w-auto">
        <div class="flex w-72 shrink-0 scale-40 items-center justify-center sm:contents">{{ $picture }}</div>
    </div>
    <div class="flex min-w-0 flex-col gap-2 sm:contents">
        <span data-number aria-hidden="true" class="font-display text-2xl font-extrabold leading-none tracking-tighter sm:order-first sm:text-4xl">{{ sprintf('%02d', $number) }}</span>
        <div data-point>{{ $slot }}</div>
    </div>
</li>
