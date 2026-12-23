{{-- The enroll page holds only Continue with Google, sign up and sign in (docs/spec/enrollment.md;
     meeting of 2026-12-22 [01:01:48]). Only someone not signed in sees it: signed in on the
     course means enrolled. Sign in opens the layout's pop-up; without a script it is the link
     to the sign-in page, which comes back here and on to My course (ENROLL-35). Every word
     comes from lang/en/course.php and every side is start or end (ENROLL-25). The sign-up
     boxes show only their own old answers, never the pop-up's. --}}
@extends('layouts.course')

@section('title', __('course.enroll_heading'))

@section('main')
    <section class="mx-auto max-w-2xl py-4 sm:py-14">
        <h1 class="font-display text-3xl font-extrabold tracking-tight sm:text-5xl">{{ __('course.enroll_heading') }}</h1>
        <p class="mt-3 text-lg">{{ __('course.enroll_welcome') }}</p>

        <div class="mt-6 space-y-4">
            {{-- Google comes back here, and on to My course (ENROLL-36). --}}
            <x-course.button href="{{ route('course.signin.google', ['from' => '/enroll']) }}" variant="outline" class="w-full sm:w-auto">{{ __('course.google_button') }}</x-course.button>

            <p class="font-medium">{{ __('course.or_email') }}</p>
        </div>

        {{-- The server checks every box and focuses the first problem (ENROLL-20). --}}
        <form method="POST" action="{{ route('course.enroll.store') }}" novalidate class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="name" class="block font-medium">{{ __('course.name_label') }}</label>
                <input id="name" name="name" type="text" required maxlength="255" autocomplete="name" dir="auto" value="{{ old('via') !== 'dialog' ? old('name') : '' }}" {{ $focus === 'name' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                <x-course.field-error name="name" />
            </div>

            <div>
                <label for="email" class="block font-medium">{{ __('course.email_label') }}</label>
                <input id="email" name="email" type="email" required maxlength="255" autocomplete="email" dir="ltr" value="{{ old('via') !== 'dialog' ? old('email') : '' }}" {{ $focus === 'email' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                <x-course.field-error name="email" />
            </div>

            <div>
                <label for="password" class="block font-medium">{{ __('course.password_label') }}</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" dir="ltr" {{ $focus === 'password' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                <x-course.field-error name="password" />
            </div>

            <div>
                <label for="password_confirmation" class="block font-medium">{{ __('course.password_confirmation_label') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" dir="ltr" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
            </div>

            <x-course.button type="submit" class="w-full sm:w-auto">{{ __('course.intake_submit') }}</x-course.button>

            {{-- Google's refusal or failure, sent back to this page beside Sign in (ENROLL-26). --}}
            @if (session('error'))
                <p role="alert" class="rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">{{ session('error') }}</p>
            @endif

            <p class="font-medium">
                {{ __('course.have_account') }}
                <a href="{{ route('course.signin', ['from' => '/enroll']) }}" data-signin-open class="font-semibold underline underline-offset-4">{{ __('course.sign_in') }}</a>
            </p>

            <p class="text-sm">
                {{ __('course.data_line') }}
                <a href="{{ route('course.privacy') }}" class="font-medium text-ink underline">{{ __('course.notice_link') }}</a>
            </p>
        </form>
    </section>
@endsection
