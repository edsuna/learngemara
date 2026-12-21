@extends('layouts.course')

{{-- The course page, real and in the click-through (SCREENS-04). It takes:
     goal (or null), started, startUrl (null until the first lesson exists),
     units (empty until real units exist), streak (or null) and sample. --}}

@section('title', __('course.my_course_heading'))

@section('main')
    <div class="grid gap-10 py-8 sm:py-14 lg:grid-cols-2">
        <section class="flex flex-col items-start gap-5">
            @if ($sample)
                <x-course.sample />
            @endif
            <x-course.heading level="h1" size="page">{{ __('course.my_course_heading') }}</x-course.heading>

            @if ($goal)
                <figure data-goal class="w-full rounded-box bg-wash p-5">
                    <figcaption class="text-sm font-semibold">{{ __('course.my_course_goal_label') }}</figcaption>
                    <blockquote dir="auto" class="mt-2 text-lg">{{ $goal }}</blockquote>
                </figure>
            @endif

            <p class="text-lg">{{ __('course.my_course_how') }}</p>

            @if ($startUrl)
                <x-course.button :href="$startUrl" data-start="" data-main-action="" arrow>{{ $started ? __('course.continue_lesson') : __('course.start_lesson_1') }}</x-course.button>
            @else
                <p class="text-lg font-semibold">{{ __('course.my_course_body') }}</p>
            @endif
        </section>

        @if (count($units))
            <section aria-labelledby="course-path" class="flex flex-col gap-5">
                <x-course.heading id="course-path" size="minor">{{ __('course.path_heading') }}</x-course.heading>
                <x-course.path :units="$units" />
            </section>
        @endif
    </div>
@endsection
