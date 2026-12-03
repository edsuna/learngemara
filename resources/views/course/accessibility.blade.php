@extends('layouts.course')

@section('title', __('course.access_heading'))

@section('main')
    <section class="py-8 max-w-2xl mx-auto">
        <h1 class="text-3xl font-semibold">{{ __('course.access_heading') }}</h1>
        <p class="mt-4 text-lg">{{ __('course.access_intro') }}</p>
        <p class="mt-4 text-lg">{{ __('course.access_measures') }}</p>
        <p class="mt-4 text-lg">{{ __('course.access_not_reviewed') }}</p>
        <p class="mt-4 text-lg">
            {{ __('course.access_contact') }}
            <a href="{{ route('course.contact') }}" class="font-medium text-oxblood underline">{{ __('course.contact') }}</a>
        </p>
        <p class="mt-4 text-sm">{{ __('course.access_updated') }}</p>
    </section>
@endsection
