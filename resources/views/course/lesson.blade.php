@extends('layouts.course')

{{-- A lesson (LESSON-01). It takes lesson (unit, number, title, text, video),
     exercisesUrl, streak and sample. The text sits beside the video on a
     computer and under it on a phone. Spacing is tight enough that a lesson of
     sample length fits a laptop screen without scrolling (LESSON-08). --}}

@section('title', $lesson['title'])

@section('main')
    <div class="flex flex-col gap-6 py-6 sm:py-8">
        <header class="flex flex-col items-start gap-2">
            @if ($sample)
                <x-course.sample />
            @endif
            <p data-lesson-place class="text-sm font-semibold uppercase tracking-wide">{{ __('course.lesson_place', ['unit' => $lesson['unit'], 'lesson' => $lesson['number']]) }}</p>
            <x-course.heading level="h1" size="page">{{ $lesson['title'] }}</x-course.heading>
            <p data-lesson-intro class="text-lg">{{ __('course.lesson_intro') }}</p>
        </header>

        <div class="grid items-start gap-6 md:grid-cols-2">
            <x-course.video-slot :url="$lesson['video']" :title="$lesson['title']" />

            {{-- The start button follows the text, so the lesson fits a laptop screen. --}}
            <div class="flex flex-col items-start gap-6">
                <section data-lesson-text class="flex flex-col gap-3">
                    <x-course.heading size="minor">{{ __('course.lesson_text_heading') }}</x-course.heading>
                    <p class="text-lg">{{ $lesson['text'] }}</p>
                </section>
                <x-course.button :href="$exercisesUrl" data-main-action arrow>{{ __('course.start_exercises') }}</x-course.button>
            </div>
        </div>
    </div>
@endsection
