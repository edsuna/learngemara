{{-- A written answer in the review: my answer and an example answer, side by side on
     a computer and one under the other on a phone (LESSON-05). The example answer is
     not in a "correct" color, and my answer is set off by a rule at its start, not
     drawn as a box to type in. The text is smaller than a lesson's. --}}
@props(['answer', 'model'])

<div class="grid gap-3 md:grid-cols-2">
    <div class="flex flex-col gap-1">
        <h3 class="text-sm font-semibold">{{ __('course.your_answer') }}</h3>
        <p data-your-answer dir="auto" class="border-s-4 border-line py-1 ps-3">{{ $answer }}</p>
    </div>
    <div class="flex flex-col gap-1">
        <h3 class="text-sm font-semibold">{{ __('course.model_answer') }}</h3>
        <p data-model-answer dir="auto" class="rounded-e-box border-s-4 border-ink bg-card px-3 py-2">{{ $model }}</p>
    </div>
</div>
