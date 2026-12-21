{{-- A written answer: one line for a short answer, a larger box for one in the
     student's own words. Either can be Hebrew or English, so the direction follows
     what is typed (LESSON-04). --}}
@props(['kind' => 'short', 'id' => 'answer', 'name' => 'answer'])

@php
    $field = 'w-full rounded-field border-2 border-ink bg-card px-4 py-3 text-lg text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink';
@endphp

<div class="flex flex-col gap-2">
    <label for="{{ $id }}" class="font-semibold">{{ __('course.your_answer') }}</label>
    @if ($kind === 'long')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="6" dir="auto" class="{{ $field }}"></textarea>
    @else
        <input type="text" id="{{ $id }}" name="{{ $name }}" dir="auto" class="{{ $field }}">
    @endif
</div>
