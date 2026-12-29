@extends('layouts.course')

{{-- A lesson (LESSON-01). It takes lesson (number, title, text, video, first),
     exercisesUrl and ended, with streak and sample. video is a YouTube video ID, or
     null. The video is as wide as the content, never taller than the window
     (LESSON-08).
     One layout (Avigail, 2026-12-24): the video, Start the exercises, the text, and
     Start the exercises again (LESSON-12). Nothing is on the video. When it ends, Go to
     the exercises shows directly under it (LESSON-13); the click-through can ask for
     that from the start with ended. The script that learns of the end is the
     layout's. --}}

@section('title', $lesson['title'])

@php
    // On the first lesson both buttons read Get started (LESSON-12).
    $startLabel = ($lesson['first'] ?? false) ? __('course.get_started') : __('course.start_exercises');
@endphp

@section('main')
    <div data-lesson-page class="flex flex-col gap-5 py-6 sm:py-8">
        <header class="flex flex-col items-start gap-2">
            @if ($sample)
                <x-course.sample />
            @endif
            <p data-lesson-place class="text-sm font-semibold uppercase tracking-wide">{{ __('course.lesson_place', ['lesson' => $lesson['number']]) }}</p>
            <x-course.heading level="h1" size="page">{{ $lesson['title'] }}</x-course.heading>
            <p data-lesson-intro class="text-lg">{{ __('course.lesson_intro') }}</p>
        </header>

        <x-course.video-slot :youtube="$lesson['video']" :title="$lesson['title']" class="max-w-video" />

        {{-- Under the player, never on it. Hidden until the video ends; role="status"
             announces it politely, and the cursor is not moved. --}}
        @if ($lesson['video'])
            <div data-video-end role="status" @if (! $ended) hidden @endif class="flex max-w-video flex-wrap items-center gap-4 rounded-box bg-ink p-4">
                <x-course.button :href="$exercisesUrl" variant="accent" data-go-exercises arrow>{{ __('course.go_to_exercises') }}</x-course.button>
            </div>
        @endif

        <x-course.button :href="$exercisesUrl" class="self-start" data-start-exercises data-main-action arrow>{{ $startLabel }}</x-course.button>

        <section data-lesson-text class="flex max-w-prose flex-col gap-3">
            <x-course.heading size="minor">{{ __('course.lesson_text_heading') }}</x-course.heading>
            <p class="text-lg">{{ $lesson['text'] }}</p>
        </section>

        {{-- A student who reads instead of watching also reaches the exercises (2026-12-23).
             The first button stays the page's one main action. --}}
        <x-course.button :href="$exercisesUrl" class="self-start" data-start-exercises arrow>{{ $startLabel }}</x-course.button>
    </div>
@endsection
