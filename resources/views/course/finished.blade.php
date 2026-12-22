@extends('layouts.course')

{{-- The finished page (FINISHED-01). It takes goal (or null), video (or null),
     toolUrl and sample. It shows back the goal written in the first lesson
     (Avigail, 2026-12-22), claims no mastery, and names no program head. --}}

@section('title', __('course.finished_heading'))

@section('main')
    <div class="flex flex-col gap-8 py-6 sm:py-12">
        <section class="flex flex-col items-start gap-4">
            @if ($sample)
                <x-course.sample />
            @endif
            <x-course.heading level="h1" size="page">{{ __('course.finished_heading') }}</x-course.heading>
            <p class="text-lg">{{ __('course.finished_line') }}</p>

            @if ($goal)
                <figure data-goal class="flex w-full flex-col gap-2 rounded-box bg-wash p-5">
                    <figcaption class="text-sm font-semibold">{{ __('course.finished_goal_label') }}</figcaption>
                    <blockquote dir="auto" class="text-lg">{{ $goal }}</blockquote>
                </figure>
                <p class="text-lg font-semibold">{{ __('course.finished_closer') }}</p>
            @endif
        </section>

        <x-course.panel class="grid items-center gap-8 md:grid-cols-2">
            <div class="flex flex-col items-start gap-5">
                <x-course.heading>{{ __('course.finished_tool_heading') }}</x-course.heading>
                <x-course.button :href="$toolUrl" variant="accent" data-main-action arrow>{{ __('course.open_tool') }}</x-course.button>
            </div>
            {{-- An edge, so the frame shows on the dark panel. --}}
            <x-course.video-slot :url="$video" :title="__('course.finished_tool_heading')" class="border-2 border-card" />
        </x-course.panel>
    </div>
@endsection
