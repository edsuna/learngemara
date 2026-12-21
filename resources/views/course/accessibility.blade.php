@extends('layouts.course')

@section('title', __('course.access_heading'))

@section('main')
    <x-course.plain-page>
        <x-course.heading level="h1" size="page">{{ __('course.access_heading') }}</x-course.heading>
        <p class="mt-4 text-lg">{{ __('course.access_intro') }}</p>
        <p class="mt-4 text-lg">{{ __('course.access_measures') }}</p>
        <p class="mt-4 text-lg">{{ __('course.access_not_reviewed') }}</p>
        <p class="mt-4 text-lg">
            {{ __('course.access_contact') }}
            <a href="{{ route('course.contact') }}" class="font-medium text-ink underline">{{ __('course.contact') }}</a>
        </p>
        <p class="mt-4 text-sm">{{ __('course.access_updated') }}</p>
    </x-course.plain-page>
@endsection
