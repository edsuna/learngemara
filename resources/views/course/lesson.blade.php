@extends('layouts.course')

{{-- A lesson (LESSON-01). It takes lesson (unit, number, title, text, video),
     exercisesUrl, streak and sample. The text sits beside the video on a
     computer and under it on a phone. --}}

@section('title', $lesson['title'])

@section('main')
    <div class="flex flex-col gap-8 py-8 sm:py-14">
        <header class="flex flex-col items-start gap-3">
            @if ($sample)
                <x-course.sample />
            @endif
            <p data-lesson-place class="text-sm font-semibold uppercase tracking-wide">{{ __('course.lesson_place', ['unit' => $lesson['unit'], 'lesson' => $lesson['number']]) }}</p>
            <x-course.heading level="h1" size="page">{{ $lesson['title'] }}</x-course.heading>
        </header>

        <div class="grid items-start gap-8 md:grid-cols-2">
            <x-course.video-slot :url="$lesson['video']" :title="$lesson['title']" />

            <section data-lesson-text class="flex flex-col gap-3">
                <x-course.heading size="minor">{{ __('course.lesson_text_heading') }}</x-course.heading>
                <p class="text-lg">{{ $lesson['text'] }}</p>
            </section>
        </div>

        <div>
            <x-course.button :href="$exercisesUrl" data-main-action arrow>{{ __('course.start_exercises') }}</x-course.button>
        </div>
    </div>
@endsection
