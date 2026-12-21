@extends('layouts.course')

@section('title', __('course.contact_heading'))

@section('main')
    <x-course.plain-page>
        <x-course.heading level="h1" size="page">{{ __('course.contact_heading') }}</x-course.heading>
        <p class="mt-4 text-lg">{{ __('course.contact_who') }}</p>

        @if (config('course.contact_email'))
            <p class="mt-2 text-lg"><a href="mailto:{{ config('course.contact_email') }}" class="font-medium text-ink underline">{{ config('course.contact_email') }}</a></p>
        @else
            <p class="mt-2 text-lg">{{ __('course.contact_no_address') }}</p>
        @endif

        <p class="mt-4 text-lg">{{ __('course.contact_purposes') }}</p>
    </x-course.plain-page>
@endsection
