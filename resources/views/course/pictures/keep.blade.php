{{-- Picture for "Keep using it": pages of learning, each with a line that stands out.
     Decoration only: the box that holds it hides it from screen readers. One accent
     color. Each number is which line of that page carries the accent. --}}
@php
    $pages = [
        ['place' => 'left-0 top-8 -rotate-6', 'accent' => 2],
        ['place' => 'left-16 top-3 rotate-1', 'accent' => 4],
        ['place' => 'left-32 top-9 rotate-6', 'accent' => 6],
    ];
    $widths = ['w-full', 'w-11/12', 'w-full', 'w-5/6', 'w-full', 'w-11/12', 'w-3/4', 'w-full', 'w-2/3'];
@endphp

<div class="relative h-56 w-64">
    @foreach ($pages as $page)
        <span class="absolute flex h-44 w-32 flex-col gap-2 rounded-field bg-card px-3.5 py-4 shadow-card {{ $page['place'] }}">
            @foreach ($widths as $i => $width)
                <span class="h-1.5 rounded-mark {{ $width }} {{ $i + 1 === $page['accent'] ? 'bg-act' : 'bg-line' }}"></span>
            @endforeach
        </span>
    @endforeach
</div>
