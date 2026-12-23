{{-- A mark beside a result, so it shows at a glance (LESSON-03, LESSON-05): a check
     mark for right, a cross for not quite, and a pencil for a written answer, which is
     not graded and so is never drawn as a check mark. Each is its own shape, so none
     relies on color, and a screen reader skips it and reads the word beside it. --}}
@props(['kind' => 'check'])

<svg data-sign="{{ $kind }}" {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($kind)
        @case('cross')
            <path d="M6 6l12 12M18 6L6 18" />
            @break
        @case('answered')
            <path d="M4 20h4L19 9l-4-4L4 16v4z" />
            @break
        @default
            <path d="M4 12.5l5 5L20 6.5" />
    @endswitch
</svg>
