{{-- A written answer: one line for a short answer, a larger box for one in the
     student's own words. Either can be Hebrew or English, so the direction follows
     what is typed (LESSON-04). It may show an example inside the empty box, which is
     not an answer (LESSON-11), and a note under it, read out with the box (LESSON-06). --}}
@props(['kind' => 'short', 'id' => 'answer', 'name' => 'answer', 'example' => null, 'note' => null])

@php
    $field = 'w-full rounded-field border-2 border-ink bg-card px-4 py-3 text-lg text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink';
@endphp

<div class="flex flex-col gap-2">
    <label for="{{ $id }}" class="font-semibold">{{ __('course.your_answer') }}</label>
    @if ($kind === 'long')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="6" dir="auto" @if ($example) placeholder="{{ $example }}" @endif @if ($note) aria-describedby="{{ $id }}-note" @endif class="{{ $field }}"></textarea>
    @else
        <input type="text" id="{{ $id }}" name="{{ $name }}" dir="auto" @if ($example) placeholder="{{ $example }}" @endif @if ($note) aria-describedby="{{ $id }}-note" @endif class="{{ $field }}">
    @endif
    @if ($note)
        <p id="{{ $id }}-note" data-goal-note class="text-sm">{{ $note }}</p>
    @endif
</div>
