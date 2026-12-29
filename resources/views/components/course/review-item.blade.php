{{-- One exercise in Review your answers (LESSON-05). A multiple-choice answer has a
     mark and a word first, so the result shows at a glance: Correct, or Not quite. Under
     the question is the option I picked, and for Not quite the right option. A written
     answer is not graded: it has no mark and no word, only my answer and the example
     answer. For a choice, answer is the option picked. --}}
@props([
    'question',
    'kind' => 'written',
    'right' => null,
    'answer' => null,
    'correctOption' => null,
    'model' => null,
])

@php
    $result = $kind === 'choice' ? ($right ? 'right' : 'wrong') : 'answered';
    [$sign, $word, $look] = match ($result) {
        'right' => ['check', __('course.answer_right'), 'bg-act'],
        'wrong' => ['cross', __('course.answer_wrong'), 'bg-ruling'],
        default => [null, null, null],
    };
@endphp

<section data-feedback-item data-result="{{ $result }}" class="flex flex-col gap-3 border-t-2 border-line pt-4">
    <div class="flex flex-col items-start gap-2">
        @if ($sign)
            <p class="inline-flex items-center gap-1.5 rounded-mark px-2 py-0.5 text-sm font-semibold text-ink {{ $look }}">
                <x-course.sign :kind="$sign" class="size-4" />
                <span data-result-word>{{ $word }}</span>
            </p>
        @endif
        <h2 class="font-semibold">{{ $question }}</h2>
    </div>

    @if ($result === 'answered')
        <x-course.compare :answer="$answer" :model="$model" />
    @else
        @if ($answer)
            <p data-picked-answer dir="auto">{{ __('course.picked_option', ['option' => $answer]) }}</p>
        @endif
        @if ($result === 'wrong' && $correctOption)
            <p dir="auto">{{ __('course.right_option', ['option' => $correctOption]) }}</p>
        @endif
    @endif
</section>
