{{-- The course's screen to ask for a reset link (docs/spec/course-reset.md, RESET-01).
     It answers the same for every email (RESET-02). Every word comes from
     lang/en/course.php and every side is start or end (RESET-09). --}}
@extends('layouts.course')

@section('title', __('course.reset_heading'))

@section('main')
    <section class="mx-auto max-w-2xl py-8 sm:py-14">
        <h1 class="font-display text-4xl font-extrabold tracking-tight sm:text-5xl">{{ __('course.reset_heading') }}</h1>
        <p class="mt-4 text-lg">{{ __('course.reset_intro') }}</p>

        @if (session('reset_sent'))
            <p role="status" class="mt-6 rounded-field border-s-4 border-conditions bg-wash px-3 py-2 font-semibold text-ink">{{ __('course.reset_sent') }}</p>
        @endif

        <form method="POST" action="{{ route('course.password.email') }}" class="mt-8 space-y-6">
            @csrf

            <div>
                <label for="email" class="block font-medium">{{ __('course.email_label') }}</label>
                <input id="email" name="email" type="email" required autocomplete="email" dir="ltr" value="{{ old('email') }}" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                <x-course.field-error name="email" />
            </div>

            <x-course.button type="submit" class="w-full sm:w-auto">{{ __('course.reset_send') }}</x-course.button>
        </form>
    </section>
@endsection
