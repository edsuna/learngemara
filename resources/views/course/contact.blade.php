@extends('layouts.course')

@section('title', __('course.contact_heading'))

@section('main')
    <section class="py-8 max-w-2xl mx-auto">
        <h1 class="text-3xl font-semibold">{{ __('course.contact_heading') }}</h1>
        <p class="mt-4 text-lg">{{ __('course.contact_who') }}</p>

        @if (config('course.contact_email'))
            <p class="mt-2 text-lg"><a href="mailto:{{ config('course.contact_email') }}" class="font-medium text-oxblood underline">{{ config('course.contact_email') }}</a></p>
        @else
            <p class="mt-2 text-lg">{{ __('course.contact_no_address') }}</p>
        @endif

        <p class="mt-4 text-lg">{{ __('course.contact_purposes') }}</p>
    </section>
@endsection
