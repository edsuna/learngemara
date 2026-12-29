@extends('layouts.course')

@section('title', __('course.page_title'))

@push('head')
    <meta name="description" content="{{ __('course.meta_description') }}">
    <meta property="og:title" content="{{ __('course.page_title') }}">
    <meta property="og:description" content="{{ __('course.meta_description') }}">
@endpush

@php
    $primaryLink = $enrolled ? route('course.my') : route('course.enroll');
    $primaryLabel = $enrolled ? __('course.go_to_my_course') : __('course.enroll');
    $tones = ['act', 'conditions', 'ruling'];
@endphp

@section('main')
    {{-- With a video (COURSE-24): the headline, set smaller, the two lines, Enroll and
         the example link, some space, then the video at the content's full width. The
         top is kept short so Enroll and the top of the video show in a laptop window.
         No Enroll under the video: the top bar has one, and the slideshow ends on one.
         The badge sits on the video's top outer corner on a computer and follows the
         video on a phone. For a guest, Enroll opens the Enroll pop-up; without a script
         it is the link (ENROLL-40, ENROLL-46). --}}
    @if ($videoUrl)
        <section data-hero class="flex flex-col gap-5 pb-10 pt-6 sm:pb-12 sm:pt-8">
            <h1 class="font-display text-4xl font-extrabold leading-none tracking-tight text-balance sm:text-5xl">
                <x-course.mark :text="__('course.promise')" :phrase="__('course.promise_mark')" tone="act" />
            </h1>
            <div class="flex flex-col gap-3">
                <p class="max-w-3xl text-lg sm:text-xl">{{ __('course.supporting') }}</p>
                <p class="text-lg font-semibold sm:text-xl">{{ __('course.audience') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
                <x-course.button :href="$primaryLink" :data-enroll-open="! $enrolled" arrow>{{ $primaryLabel }}</x-course.button>
                <a href="{{ $exampleLink }}" class="font-medium underline underline-offset-4">{{ __('course.example_case') }}</a>
            </div>

            {{-- The slot for the slideshow, or a video. The page decides only the panel's
                 shape: 16 to 9 from the sm width up, 4 to 5 on a phone (COURSE-11). --}}
            <div class="relative flex flex-col gap-6 pt-4">
                <div data-slot class="rounded-panel bg-ink p-3 sm:p-5">
                    <iframe src="{{ $videoUrl }}" title="{{ __('course.page_title') }}" class="w-full aspect-slot-phone sm:aspect-video rounded-box" loading="lazy" allowfullscreen></iframe>
                </div>
                <x-course.badge class="self-center lg:absolute lg:-end-4 lg:-top-20" />
            </div>
        </section>
    @else
        {{-- With no video the top of the page is as it was, with the badge beside the headline. --}}
        <section data-hero class="flex flex-col gap-8 pb-10 pt-6 sm:pb-12 sm:pt-12 lg:flex-row lg:items-center lg:justify-between lg:gap-10">
            <div class="flex min-w-0 flex-col gap-6 lg:max-w-4xl">
                <h1 class="font-display text-4xl font-extrabold leading-none tracking-tight text-balance sm:text-5xl lg:text-hero">
                    <x-course.mark :text="__('course.promise')" :phrase="__('course.promise_mark')" tone="act" />
                </h1>
                <div class="flex flex-col gap-3">
                    <p class="max-w-xl text-lg sm:text-xl">{{ __('course.supporting') }}</p>
                    <p class="max-w-xl text-lg font-semibold sm:text-xl">{{ __('course.audience') }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-course.button :href="$primaryLink" :data-enroll-open="! $enrolled" arrow>{{ $primaryLabel }}</x-course.button>
                </div>

                <a href="{{ $exampleLink }}" class="self-start font-medium underline underline-offset-4">{{ __('course.example_case') }}</a>
            </div>

            <x-course.badge class="self-center" />
        </section>
    @endif

    <section aria-labelledby="how-it-works" class="flex flex-col gap-6 pt-16">
        <x-course.heading id="how-it-works">{{ __('course.how_heading') }}</x-course.heading>

        <ol data-boxes class="grid gap-5 lg:grid-cols-3">
            <x-course.box number="1" tone="act">
                <x-slot:picture>@include('course.pictures.watch')</x-slot:picture>
                <p class="font-display text-xl font-bold leading-tight">{{ __('course.point_1') }}</p>
            </x-course.box>

            <x-course.box number="2" tone="conditions">
                <x-slot:picture>@include('course.pictures.practice')</x-slot:picture>
                <p class="font-display text-xl font-bold leading-tight">{{ __('course.point_2') }}</p>
            </x-course.box>

            <x-course.box number="3" tone="ruling">
                <x-slot:picture>@include('course.pictures.keep')</x-slot:picture>
                <p class="font-display text-xl font-bold leading-tight">{{ __('course.point_3') }}</p>
                <p class="mt-2">{{ __('course.point_3_more') }}</p>
            </x-course.box>
        </ol>

        {{-- The same button as the one near the top (COURSE-27). --}}
        <div class="flex pt-2">
            <x-course.button :href="$primaryLink" :data-enroll-open="! $enrolled" arrow>{{ $primaryLabel }}</x-course.button>
        </div>
    </section>

    {{-- No highlight marks here: highlighting is not part of what the course teaches (COURSE-20). --}}
    <section id="about-the-method" class="grid scroll-mt-4 gap-6 py-16 lg:grid-cols-3 lg:gap-10">
        <x-course.heading>{{ __('course.about_method_heading') }}</x-course.heading>
        <p class="text-lg leading-relaxed sm:text-xl sm:leading-relaxed lg:col-span-2">{{ __('course.about_method_body') }}</p>
    </section>

    <section aria-labelledby="questions">
        <x-course.panel tone="wash" class="grid gap-8 lg:grid-cols-3 lg:gap-10">
            <x-course.heading id="questions">{{ __('course.faq_heading') }}</x-course.heading>

            <div class="border-t-2 border-ink lg:col-span-2">
                @foreach (array_values(__('course.faq')) as $i => $pair)
                    <x-course.question :question="$pair['q']" :answer="$pair['a']" :tone="$tones[$i % 3]" />
                @endforeach
            </div>
        </x-course.panel>
    </section>

    <section data-closing class="pb-4 pt-16">
        <x-course.panel tone="ink" class="flex flex-col items-center gap-6 text-center">
            <x-course.heading size="closing" class="max-w-4xl">
                <x-course.mark :text="__('course.closing')" :phrase="__('course.closing_mark')" tone="ruling" shape="block" />
            </x-course.heading>
            <x-course.button :href="$primaryLink" :data-enroll-open="! $enrolled" variant="accent" arrow>{{ $primaryLabel }}</x-course.button>
        </x-course.panel>
    </section>
@endsection
