{{-- The course's own sign-in page (docs/spec/course-signin.md). Every word comes from
     lang/en/course.php and every side is start or end, so a Hebrew version needs no
     second page (SIGNIN-14). --}}
@extends('layouts.course')

@section('title', __('course.signin_heading'))

@section('main')
    <section class="mx-auto max-w-2xl py-8 sm:py-14">
        <h1 class="font-display text-4xl font-extrabold tracking-tight sm:text-5xl">{{ __('course.signin_heading') }}</h1>
        <p class="mt-4 text-lg">{{ __('course.signin_welcome') }}</p>

        {{-- Google's refusal or failure, sent here from the tool's sign-in route (SIGNIN-10). --}}
        @if (session('error'))
            <p role="alert" class="mt-6 border-s-4 border-ruling ps-3 font-semibold text-ink">{{ session('error') }}</p>
        @endif

        <p class="mt-4">
            {{ __('course.no_account') }}
            <a href="{{ route('course.enroll') }}" class="font-semibold underline underline-offset-4">{{ __('course.enroll') }}</a>
        </p>

        {{-- The tool's Google route has no name, so its address is built from the path. --}}
        <div class="mt-8">
            <x-course.button :href="url('auth/google')" variant="outline" class="w-full sm:w-auto">{{ __('course.google_button') }}</x-course.button>
        </div>
        <p class="mt-8 font-medium">{{ __('course.signin_or_email') }}</p>

        <form method="POST" action="{{ route('course.signin.store') }}" class="mt-6 space-y-6">
            @csrf

            <div>
                <label for="email" class="block font-medium">{{ __('course.email_label') }}</label>
                <input id="email" name="email" type="email" required autocomplete="email" dir="ltr" value="{{ old('email') }}" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                <x-course.field-error name="email" />
            </div>

            <div>
                <label for="password" class="block font-medium">{{ __('course.signin_password_label') }}</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" dir="ltr" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                <x-course.field-error name="password" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <label class="flex items-center gap-3">
                    <input name="remember" type="checkbox" value="1" @checked(old('remember')) class="h-5 w-5 shrink-0">
                    <span>{{ __('course.remember_label') }}</span>
                </label>
                <a href="{{ route('password.request') }}" class="font-medium underline underline-offset-4">{{ __('course.forgot_password') }}</a>
            </div>

            <p class="rounded-field bg-wash p-4 text-sm">
                {{ __('course.register_notice') }}
                <a href="{{ route('course.privacy') }}" class="font-medium text-ink underline">{{ __('course.notice_link') }}</a>
            </p>

            <x-course.button type="submit" class="w-full sm:w-auto">{{ __('course.sign_in') }}</x-course.button>
        </form>
    </section>
@endsection
