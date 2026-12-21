{{-- A course heading. The closing line is the larger of the two section sizes; a page
     title is the h1 of a page, and minor is a heading inside a plain page or a card. --}}
@props(['size' => 'section', 'level' => 'h2'])

@php
    $scale = match ($size) {
        // Looser lines: the block mark on one line must not cover the line above it.
        'closing' => 'text-4xl leading-tight lg:text-5xl lg:leading-tight',
        'page' => 'text-4xl leading-tight sm:text-5xl sm:leading-tight',
        'minor' => 'text-xl leading-snug sm:text-2xl sm:leading-snug',
        default => 'text-3xl leading-none sm:text-4xl sm:leading-none',
    };
    $tag = in_array($level, ['h1', 'h2', 'h3'], true) ? $level : 'h2';
@endphp

<{{ $tag }} data-heading {{ $attributes->class("font-display font-extrabold tracking-tight $scale") }}>{{ $slot }}</{{ $tag }}>
