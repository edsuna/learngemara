{{-- The course's sign-in page (docs/spec/course-signin.md): where every "please sign in"
     lands, and where Sign in leads without a script. Its form is the pop-up's, from one
     shared part. Every word comes from lang/en/course.php and every side is start or end,
     so a Hebrew version needs no second page (SIGNIN-14). --}}
@extends('layouts.course')

@section('title', __('course.signin_heading'))

@section('main')
    <section class="mx-auto max-w-2xl py-8 sm:py-14">
        <h1 class="font-display text-4xl font-extrabold tracking-tight sm:text-5xl">{{ __('course.signin_heading') }}</h1>
        <p class="mt-4 text-lg">{{ __('course.signin_welcome') }}</p>

        {{-- Google's refusal or failure, sent here from the tool's sign-in route (SIGNIN-10). --}}
        @if (session('error'))
            <p role="alert" class="mt-6 rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">{{ session('error') }}</p>
        @endif

        <x-course.signin-form class="mt-8" />
    </section>
@endsection
