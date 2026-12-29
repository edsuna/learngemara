@extends('layouts.course')

{{-- The course page, real and in the click-through (SCREENS-04). It takes:
     started, startUrl (null until the first lesson exists), lessons (empty until
     real lessons exist), streak (or null) and sample. It shows no goal (MYCOURSE-05).
     The big button reads Start before the first lesson and Continue learning after
     (MYCOURSE-01). --}}

@section('title', $started ? __('course.my_course_started_heading') : __('course.my_course_heading'))

@section('main')
    <div class="grid gap-8 py-6 sm:py-12 lg:grid-cols-2">
        <section class="flex flex-col items-start gap-4">
            @if ($sample)
                <x-course.sample />
            @endif
            <x-course.heading level="h1" size="page">{{ $started ? __('course.my_course_started_heading') : __('course.my_course_heading') }}</x-course.heading>

            <p class="text-lg">{{ __('course.my_course_how') }}</p>

            @if ($startUrl)
                <x-course.button :href="$startUrl" data-start="" data-main-action="" arrow>{{ $started ? __('course.continue_lesson') : __('course.start_course') }}</x-course.button>
            @else
                <p class="text-lg font-semibold">{{ __('course.my_course_body') }}</p>
            @endif
        </section>

        @if (count($lessons))
            <section aria-labelledby="course-path" class="flex flex-col gap-3">
                <x-course.heading id="course-path" size="minor">{{ __('course.path_heading') }}</x-course.heading>
                {{-- Counted from the list: a lesson is completed once it is watched (MYCOURSE-03). --}}
                <p data-lessons-completed class="font-semibold">{{ __('course.lessons_completed', [
                    'done' => collect($lessons)->whereIn('state', ['watched', 'current-watched'])->count(),
                    'total' => count($lessons),
                ]) }}</p>
                <x-course.path :lessons="$lessons" />
            </section>
        @endif
    </div>
@endsection
