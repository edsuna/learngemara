{{-- One exercise in Review your answers (LESSON-05): a mark and a word first, so the
     result shows at a glance, then as few words as it needs. A multiple-choice answer
     is Correct, or Not quite with the right option. A written answer is not graded: it
     is Answered, with its own mark, then my answer and the example answer. --}}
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
        default => ['answered', __('course.result_answered'), 'border-2 border-ink'],
    };
@endphp

<section data-feedback-item data-result="{{ $result }}" class="flex flex-col gap-3 border-t-2 border-line pt-4">
    <div class="flex flex-col items-start gap-2">
        <p class="inline-flex items-center gap-1.5 rounded-mark px-2 py-0.5 text-sm font-semibold text-ink {{ $look }}">
            <x-course.sign :kind="$sign" class="size-4" />
            <span data-result-word>{{ $word }}</span>
        </p>
        <h2 class="font-semibold">{{ $question }}</h2>
    </div>

    @if ($result === 'wrong' && $correctOption)
        <p dir="auto">{{ __('course.right_option', ['option' => $correctOption]) }}</p>
    @elseif ($result === 'answered')
        <x-course.compare :answer="$answer" :model="$model" />
    @endif
</section>
