@extends('layouts.course')

@section('title', __('course.my_course_heading'))

@section('main')
    <section class="py-8 sm:py-14 text-center">
        <h1 class="text-3xl font-semibold">{{ __('course.my_course_heading') }}</h1>
        <p class="mt-4 text-lg">{{ __('course.my_course_body') }}</p>
    </section>
@endsection
