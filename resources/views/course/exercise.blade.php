@extends('layouts.course')

{{-- One exercise at a time (LESSON-02). It takes lesson, exercise (type, question;
     options and correct for a choice; example and note for a written answer), number,
     total, backUrl, nextUrl (null on the last), submitUrl, streak and sample. The last
     exercise submits. The first lesson adds two kinds: stage of life and the pledge
     (LESSON-06). --}}

@section('title', $lesson['title'])

@section('main')
    <div class="mx-auto flex max-w-prose flex-col gap-5 py-6 sm:py-12">
        <header class="flex flex-col items-start gap-3">
            @if ($sample)
                <x-course.sample />
            @endif
            <x-course.step :current="$number" :total="$total" />
            <x-course.heading level="h1" size="minor">{{ $lesson['title'] }}</x-course.heading>
            {{-- The sentence that introduces the first lesson's questions, above the first (LESSON-06). --}}
            @if (($lesson['first'] ?? false) && $number === 1)
                <p data-intro-lead class="text-lg">{{ __('course.intro_lead') }}</p>
            @endif
        </header>

        @php
            $last = $nextUrl === null;
        @endphp

        @if ($last)
            <form method="POST" action="{{ $submitUrl }}" class="flex flex-col gap-6">
                @csrf
        @endif

        <section data-exercise class="flex flex-col gap-4">
            <x-course.heading id="exercise-question" size="section">{{ $exercise['question'] }}</x-course.heading>

            @switch($exercise['type'])
                @case('choice')
                    <x-course.choice :options="$exercise['options']" :correct="$exercise['correct'] ?? null" :picked="$exercise['picked'] ?? null" labelledby="exercise-question" />
                    @break
                @case('stage')
                    <x-course.life-stage />
                    @break
                @case('pledge')
                    <x-course.pledge />
                    @break
                @default
                    <x-course.answer-box :kind="$exercise['type']" :example="$exercise['example'] ?? null" :note="$exercise['note'] ?? null" />
            @endswitch
        </section>

        <div class="flex flex-wrap items-center gap-4">
            <x-course.button :href="$backUrl" rel="prev" variant="outline" size="small">{{ __('course.back') }}</x-course.button>
            @if ($last)
                <x-course.button type="submit" data-main-action arrow>{{ __('course.submit_answers') }}</x-course.button>
            @else
                <x-course.button :href="$nextUrl" rel="next" data-main-action arrow>{{ __('course.next') }}</x-course.button>
            @endif
        </div>

        @if ($last)
            </form>
        @endif
    </div>
@endsection
