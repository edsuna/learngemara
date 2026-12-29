@extends('layouts.course')

{{-- Review your answers, after the last exercise (LESSON-05). It takes lesson, items
     (question, kind, right, answer, correctOption, model), courseUrl, streak and
     sample. For a choice, answer is the option picked. Fewer and smaller words than a
     lesson. The sentence under the heading shows only when answers are listed. --}}

@section('title', __('course.feedback_heading'))

@section('main')
    <div class="flex flex-col gap-5 py-6 sm:py-10">
        <header class="flex flex-col items-start gap-2">
            @if ($sample)
                <x-course.sample />
            @endif
            <p class="text-sm font-semibold uppercase tracking-wide">{{ __('course.lesson_place', ['lesson' => $lesson['number']]) }}</p>
            <x-course.heading level="h1" size="minor">{{ __('course.feedback_heading') }}</x-course.heading>
            @if (count($items))
                <p data-feedback-lead>{{ __('course.feedback_lead') }}</p>
            @endif
        </header>

        @foreach ($items as $item)
            <x-course.review-item :question="$item['question']" :kind="$item['kind']" :right="$item['right'] ?? null" :answer="$item['answer'] ?? null" :correct-option="$item['correctOption'] ?? null" :model="$item['model'] ?? null" />
        @endforeach

        <x-course.panel tone="wash" class="flex flex-col items-start gap-4">
            <p data-lesson-done class="inline-flex items-center gap-2 font-display text-2xl font-extrabold"><x-course.sign kind="check" class="size-7" />{{ __('course.lesson_done') }}</p>
            <x-course.button :href="$courseUrl" data-main-action arrow>{{ __('course.back_to_course') }}</x-course.button>
        </x-course.panel>
    </div>
@endsection
