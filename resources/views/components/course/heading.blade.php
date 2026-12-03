{{-- A section heading. The closing line is the larger of the two sizes. --}}
@props(['size' => 'section'])

@php
    $scale = match ($size) {
        // Looser lines: the block mark on one line must not cover the line above it.
        'closing' => 'text-4xl leading-tight lg:text-5xl lg:leading-tight',
        default => 'text-3xl leading-none sm:text-4xl sm:leading-none',
    };
@endphp

<h2 {{ $attributes->class("font-display font-extrabold tracking-tight $scale") }}>{{ $slot }}</h2>
