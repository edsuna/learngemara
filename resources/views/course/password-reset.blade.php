{{-- The course's screen to set a new password, opened from the email's link
     (docs/spec/course-reset.md, RESET-03). A link that has expired, was used, or does not
     match the email says so, with a way to ask again (RESET-06). Every word comes from
     lang/en/course.php and every side is start or end (RESET-09). --}}
@extends('layouts.course')

@section('title', __('course.reset_new_heading'))

@section('main')
    <section class="mx-auto max-w-2xl py-8 sm:py-14">
        <h1 class="font-display text-4xl font-extrabold tracking-tight sm:text-5xl">{{ __('course.reset_new_heading') }}</h1>

        @error('token')
            <div role="alert" class="mt-6 rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">
                <p>{{ $message }}</p>
                <a href="{{ route('course.password.request') }}" class="mt-2 inline-block underline underline-offset-4">{{ __('course.reset_ask_again') }}</a>
            </div>
        @enderror

        <form method="POST" action="{{ route('course.password.update', $token) }}" class="mt-8 space-y-6">
            @csrf

            <div>
                <label for="email" class="block font-medium">{{ __('course.email_label') }}</label>
                <input id="email" name="email" type="email" required autocomplete="email" dir="ltr" value="{{ old('email', $email) }}" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                <x-course.field-error name="email" />
            </div>

            <div>
                <label for="password" class="block font-medium">{{ __('course.password_label') }}</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" dir="ltr" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                <x-course.field-error name="password" />
            </div>

            <div>
                <label for="password_confirmation" class="block font-medium">{{ __('course.password_confirmation_label') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" dir="ltr" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
            </div>

            <x-course.button type="submit" class="w-full sm:w-auto">{{ __('course.reset_save') }}</x-course.button>
        </form>
    </section>
@endsection
