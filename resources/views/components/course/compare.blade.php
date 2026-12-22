{{-- One written exercise in the review: the student's answer and an example answer,
     side by side on a computer and one under the other on a phone (LESSON-05). The
     example answer is not in a "correct" color, and the student's answer is set off
     by a rule at its start, not drawn as a box to type in. --}}
@props(['question', 'answer', 'model'])

<section data-feedback-item class="flex flex-col gap-3">
    <x-course.heading level="h2" size="minor">{{ $question }}</x-course.heading>
    <div class="grid gap-4 md:grid-cols-2">
        <div class="flex flex-col gap-2">
            <h3 class="font-semibold">{{ __('course.your_answer') }}</h3>
            <p data-your-answer dir="auto" class="border-s-4 border-line py-1 ps-4 text-lg">{{ $answer }}</p>
        </div>
        <div class="flex flex-col gap-2">
            <h3 class="font-semibold">{{ __('course.model_answer') }}</h3>
            <p data-model-answer dir="auto" class="rounded-e-box border-s-4 border-ink bg-card p-4 text-lg">{{ $model }}</p>
        </div>
    </div>
</section>
