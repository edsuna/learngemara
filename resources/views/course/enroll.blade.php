{{-- The enroll page (docs/spec/enrollment.md), for a browser with no script and for anyone sent
     here: every Enroll button elsewhere opens the Enroll pop-up. It holds the pop-up's form, from
     one shared part, in Avigail's order: "Already have an account? Sign in" on top. Only someone
     not signed in sees it: signed in on the course means enrolled. Sign in opens the layout's
     pop-up; without a script it is the link to the sign-in page, which comes back here and on to
     My course (ENROLL-35). Every word comes from lang/en/course.php and every side is start or
     end (ENROLL-25). --}}
@extends('layouts.course')

@section('title', __('course.enroll_heading'))

@section('main')
    <section class="mx-auto max-w-2xl py-4 sm:py-14">
        <h1 class="font-display text-3xl font-extrabold tracking-tight sm:text-5xl">{{ __('course.enroll_heading') }}</h1>
        <p class="mt-3 text-lg">{{ __('course.enroll_welcome') }}</p>

        <x-course.enroll-form :focus="$focus" class="mt-6" />
    </section>
@endsection
