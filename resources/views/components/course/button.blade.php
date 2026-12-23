{{-- The one button of the course pages (COURSE-21). A link when it has an address,
     otherwise a real button. Every class name is written out in full so the style
     build can find it. --}}
@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'large',
    'arrow' => false,
])

@php
    $look = match ($variant) {
        'outline' => 'border-2 border-ink text-ink hover:bg-ink hover:text-card focus-visible:outline-ink',
        // On an ink surface, such as a video's end screen.
        'outline-light' => 'border-2 border-card text-card hover:bg-card hover:text-ink focus-visible:outline-card',
        'accent' => 'bg-ruling text-ink hover:opacity-90 focus-visible:outline-card',
        default => 'bg-ink text-card hover:opacity-90 focus-visible:outline-ink',
    };

    $shape = match ($size) {
        'small' => 'min-h-11 px-5 py-2 text-base',
        default => 'min-h-14 px-7 py-4 text-lg',
    };

    $classes = "inline-flex cursor-pointer items-center justify-center gap-2.5 rounded-button font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 $look $shape";
@endphp

@if ($href)
    <a href="{{ $href }}" data-button {{ $attributes->class($classes) }}>{{ $slot }}@if ($arrow)<x-course.arrow />@endif</a>
@else
    <button data-button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>{{ $slot }}@if ($arrow)<x-course.arrow />@endif</button>
@endif
