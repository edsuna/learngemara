@extends('layouts.course')

{{-- Feedback after the last exercise (LESSON-05). It takes lesson, items
     (question, answer, model), courseUrl, streak and sample: "Review your answers". --}}

@section('title', __('course.feedback_heading'))

@section('main')
    <div class="flex flex-col gap-6 py-6 sm:py-12">
        <header class="flex flex-col items-start gap-3">
            @if ($sample)
                <x-course.sample />
            @endif
            <p class="text-sm font-semibold uppercase tracking-wide">{{ __('course.lesson_place', ['unit' => $lesson['unit'], 'lesson' => $lesson['number']]) }}</p>
            <x-course.heading level="h1" size="page">{{ __('course.feedback_heading') }}</x-course.heading>
        </header>

        @foreach ($items as $item)
            <x-course.compare :question="$item['question']" :answer="$item['answer']" :model="$item['model']" />
        @endforeach

        <x-course.panel tone="wash" class="flex flex-col items-start gap-4">
            <p data-lesson-done class="font-display text-2xl font-extrabold">{{ __('course.lesson_done') }}</p>
            <x-course.button :href="$courseUrl" data-main-action arrow>{{ __('course.back_to_course') }}</x-course.button>
        </x-course.panel>
    </div>
@endsection
