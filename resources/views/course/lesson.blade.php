@extends('layouts.course')

{{-- A lesson (LESSON-01). It takes lesson (number, title, text, video),
     exercisesUrl, layout ('one' or 'two'), and for layout two ended and rewatchUrl,
     with streak and sample. The video is as wide as the content, never taller than
     the window (LESSON-08), and the text sits under it.
     Two layouts for David to compare (2026-12-22):
     one  the video, Start the exercises, then the text (LESSON-09)
     two  the video, then the text and the button after it; at the end of the video,
          Go to the exercises and Rewatch on the video (LESSON-10). Nothing detects
          the end of a real video yet, so the end is shown only when asked. --}}

@section('title', $lesson['title'])

@section('main')
    <div data-layout="{{ $layout }}" class="flex flex-col gap-5 py-6 sm:py-8">
        <header class="flex flex-col items-start gap-2">
            @if ($sample)
                <x-course.sample />
            @endif
            <p data-lesson-place class="text-sm font-semibold uppercase tracking-wide">{{ __('course.lesson_place', ['lesson' => $lesson['number']]) }}</p>
            <x-course.heading level="h1" size="page">{{ $lesson['title'] }}</x-course.heading>
            <p data-lesson-intro class="text-lg">{{ __('course.lesson_intro') }}</p>
        </header>

        <x-course.video-slot :url="$lesson['video']" :title="$lesson['title']" class="max-w-video">
            @if ($layout === 'two' && $ended)
                <x-course.button :href="$exercisesUrl" variant="accent" data-go-exercises arrow>{{ __('course.go_to_exercises') }}</x-course.button>
                <x-course.button :href="$rewatchUrl" variant="outline-light" data-rewatch>{{ __('course.rewatch') }}</x-course.button>
            @endif
        </x-course.video-slot>

        @if ($layout === 'one')
            <x-course.button :href="$exercisesUrl" class="self-start" data-start-exercises data-main-action arrow>{{ __('course.start_exercises') }}</x-course.button>
        @endif

        <section data-lesson-text class="flex max-w-prose flex-col gap-3">
            <x-course.heading size="minor">{{ __('course.lesson_text_heading') }}</x-course.heading>
            <p class="text-lg">{{ $lesson['text'] }}</p>
        </section>

        {{-- A student who reads instead of watching also reaches the exercises (2026-12-23). --}}
        @if ($layout === 'two')
            <x-course.button :href="$exercisesUrl" class="self-start" data-start-exercises data-main-action arrow>{{ __('course.start_exercises') }}</x-course.button>
        @endif
    </div>
@endsection
