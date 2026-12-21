{{-- One written exercise in the feedback: the student's answer and the model answer,
     side by side on a computer and one under the other on a phone (LESSON-05). --}}
@props(['question', 'answer', 'model'])

<section data-feedback-item class="flex flex-col gap-4">
    <x-course.heading level="h2" size="minor">{{ $question }}</x-course.heading>
    <div class="grid gap-4 md:grid-cols-2">
        <div class="flex flex-col gap-2">
            <h3 class="font-semibold">{{ __('course.your_answer') }}</h3>
            <p data-your-answer dir="auto" class="rounded-box border-2 border-ink p-5 text-lg">{{ $answer }}</p>
        </div>
        <div class="flex flex-col gap-2">
            <h3 class="font-semibold">{{ __('course.model_answer') }}</h3>
            <p data-model-answer dir="auto" class="rounded-box bg-wash p-5 text-lg">{{ $model }}</p>
        </div>
    </div>
</section>
