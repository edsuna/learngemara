{{-- One page for a person signed in or not (docs/spec/enrollment.md). Every word comes
     from lang/en/course.php and every side is start or end, so a Hebrew version needs
     no second page (ENROLL-25). --}}
@extends('layouts.course')

@section('title', __('course.enroll_heading'))

@section('main')
    <section class="mx-auto max-w-2xl py-8 sm:py-14">
        <h1 class="font-display text-4xl font-extrabold tracking-tight sm:text-5xl">{{ __('course.enroll_heading') }}</h1>
        <p class="mt-4 text-lg">{{ __('course.enroll_welcome') }}</p>

        @if ($guest)
            <p class="mt-4">
                {{ __('course.have_account') }}
                <a href="{{ route('course.signin', ['from' => '/enroll']) }}" class="font-semibold underline underline-offset-4">{{ __('course.sign_in_instead') }}</a>
            </p>

            {{-- The tool's Google route has no name, so its address is built from the path. --}}
            <div class="mt-8">
                <x-course.button :href="url('auth/google')" variant="outline" class="w-full sm:w-auto">{{ __('course.google_button') }}</x-course.button>
            </div>
            <p class="mt-8 font-medium">{{ __('course.or_email') }}</p>
        @endif

        <form method="POST" action="{{ route('course.enroll.store') }}" class="mt-6 space-y-6">
            @csrf

            @if ($guest)
                <div>
                    <label for="name" class="block font-medium">{{ __('course.name_label') }}</label>
                    <input id="name" name="name" type="text" required maxlength="255" autocomplete="name" dir="auto" value="{{ old('name') }}" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                    <x-course.field-error name="name" />
                </div>

                <div>
                    <label for="email" class="block font-medium">{{ __('course.email_label') }}</label>
                    <input id="email" name="email" type="email" required maxlength="255" autocomplete="email" dir="ltr" value="{{ old('email') }}" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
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
            @endif

            <div>
                <label for="goal" class="block font-medium">{{ __('course.goal_label') }}</label>
                <textarea id="goal" name="goal" rows="4" maxlength="1000" dir="auto" class="mt-2 w-full rounded-field border border-ink bg-card p-3">{{ old('goal') }}</textarea>
                <x-course.field-error name="goal" />
            </div>

            <div>
                <label for="life_stage" class="block font-medium">{{ __('course.stage_label') }}</label>
                <input id="life_stage" name="life_stage" type="text" maxlength="100" dir="auto" value="{{ old('life_stage') }}" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                <x-course.field-error name="life_stage" />
            </div>

            <div>
                <label class="flex items-start gap-3">
                    <input name="pledge" type="checkbox" value="1" required @checked(old('pledge')) class="mt-1 h-5 w-5 shrink-0">
                    <span>{{ __('course.pledge_label') }}</span>
                </label>
                <x-course.field-error name="pledge" />
            </div>

            <p class="rounded-field bg-wash p-4 text-sm">
                {{ $guest ? __('course.enroll_notice') : __('course.intake_notice') }}
                <a href="{{ route('course.privacy') }}" class="font-medium text-ink underline">{{ __('course.notice_link') }}</a>
            </p>

            <x-course.button type="submit" class="w-full sm:w-auto">{{ __('course.intake_submit') }}</x-course.button>
        </form>
    </section>
@endsection
