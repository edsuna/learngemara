{{-- One page for every person who presses Enroll (docs/spec/enrollment.md). The two
     account modes switch in place through two radio buttons and the stylesheet, with no
     script (ENROLL-27). Every word comes from lang/en/course.php and every side is start
     or end, so a Hebrew version needs no second page (ENROLL-25). --}}
@extends('layouts.course')

@section('title', $guest ? __('course.enroll_heading') : __('course.complete_heading'))

@section('main')
    <section class="mx-auto max-w-2xl py-4 sm:py-14">
        @if ($guest)
            <h1 class="font-display text-3xl font-extrabold tracking-tight sm:text-5xl">{{ __('course.enroll_heading') }}</h1>
            <p class="mt-3 text-lg">{{ __('course.enroll_welcome') }}</p>
        @else
            <p class="font-semibold">{{ __('course.signed_in_line') }}</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight sm:text-5xl">{{ __('course.complete_heading') }}</h1>
            <p class="mt-3 text-lg">{{ __('course.complete_optional') }}</p>
        @endif

        {{-- novalidate: a box in the mode the person left stays in the form, hidden, and the
             browser would refuse to send the form for it with no message anyone can see.
             The server checks every box and focuses the first problem (ENROLL-20, ENROLL-27). --}}
        <form method="POST" action="{{ route('course.enroll.store') }}" novalidate class="mt-6 space-y-6">
            @csrf

            @if ($guest)
                {{-- A submit button of the same form, so Google carries what is chosen (ENROLL-17).
                     The pledge is not needed to press it. --}}
                <x-course.button type="submit" :formaction="route('course.enroll.google')" formnovalidate variant="outline" class="w-full sm:w-auto">{{ __('course.google_button') }}</x-course.button>

                <p class="font-medium">{{ __('course.or_email') }}</p>

                {{-- Google's refusal or failure, sent back to this page (ENROLL-26). --}}
                @if (session('error'))
                    <p role="alert" class="rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">{{ session('error') }}</p>
                @endif

                <fieldset data-account class="space-y-5">
                    <legend class="sr-only">{{ __('course.mode_legend') }}</legend>

                    <div class="flex flex-wrap gap-x-8 gap-y-3">
                        <label class="flex min-h-11 items-center gap-3 font-semibold">
                            <input type="radio" name="account_mode" value="new" @checked($mode === 'new') class="h-5 w-5">
                            <span>{{ __('course.mode_new') }}</span>
                        </label>
                        <label class="flex min-h-11 items-center gap-3 font-semibold">
                            <input type="radio" name="account_mode" value="existing" data-mode-existing @checked($mode === 'existing') class="h-5 w-5">
                            <span>{{ __('course.mode_existing') }}</span>
                        </label>
                    </div>

                    {{-- No "required" here: the browser will not send a form while a hidden box is
                         required. aria-required tells a screen reader which boxes are needed. --}}
                    <div data-when-new class="space-y-5">
                        <div>
                            <label for="name" class="block font-medium">{{ __('course.name_label') }}</label>
                            <input id="name" name="name" type="text" aria-required="true" maxlength="255" autocomplete="name" dir="auto" value="{{ old('name') }}" {{ $focus === 'name' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                            <x-course.field-error name="name" />
                        </div>

                        <div>
                            <label for="email" class="block font-medium">{{ __('course.email_label') }}</label>
                            <input id="email" name="email" type="email" aria-required="true" maxlength="255" autocomplete="email" dir="ltr" value="{{ old('email') }}" {{ $focus === 'email' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                            <x-course.field-error name="email" />
                        </div>

                        <div>
                            <label for="password" class="block font-medium">{{ __('course.password_label') }}</label>
                            <input id="password" name="password" type="password" aria-required="true" minlength="8" autocomplete="new-password" dir="ltr" {{ $focus === 'password' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                            <x-course.field-error name="password" />
                        </div>

                        <div>
                            <label for="password_confirmation" class="block font-medium">{{ __('course.password_confirmation_label') }}</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" aria-required="true" autocomplete="new-password" dir="ltr" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                        </div>
                    </div>

                    <div data-when-existing class="space-y-5">
                        {{-- About the pair, so it stands above both boxes (ENROLL-30). --}}
                        <x-course.field-error name="signin" />

                        <div>
                            <label for="signin_email" class="block font-medium">{{ __('course.email_label') }}</label>
                            <input id="signin_email" name="signin_email" type="email" aria-required="true" autocomplete="email" dir="ltr" value="{{ old('signin_email') }}" {{ $focus === 'signin_email' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                            <x-course.field-error name="signin_email" />
                        </div>

                        <div>
                            <label for="signin_password" class="block font-medium">{{ __('course.signin_password_label') }}</label>
                            <input id="signin_password" name="signin_password" type="password" aria-required="true" autocomplete="current-password" dir="ltr" {{ $focus === 'signin_password' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                            <x-course.field-error name="signin_password" />
                        </div>

                        <a href="{{ route('password.request') }}" class="inline-block font-medium underline underline-offset-4">{{ __('course.forgot_password') }}</a>
                    </div>
                </fieldset>
            @endif

            <fieldset data-stage>
                <legend class="font-medium">{{ __('course.stage_label') }}</legend>
                <div class="mt-3 grid grid-cols-2 gap-x-6 gap-y-2 sm:grid-cols-4">
                    @foreach ($stages as $stage)
                        <label class="flex min-h-11 items-center gap-3">
                            <input type="radio" name="life_stage" value="{{ $stage }}" @checked(old('life_stage') === $stage) {{ $focus === 'life_stage' && $loop->first ? 'autofocus' : '' }} class="h-5 w-5">
                            <span>{{ __('course.stage_options.' . $stage) }}</span>
                        </label>
                    @endforeach
                </div>
                <x-course.field-error name="life_stage" />

                <div data-when-other class="mt-3">
                    <label for="life_stage_other" class="block font-medium">{{ __('course.stage_other_label') }}</label>
                    <input id="life_stage_other" name="life_stage_other" type="text" maxlength="100" dir="auto" value="{{ old('life_stage_other') }}" {{ $focus === 'life_stage_other' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
                    <x-course.field-error name="life_stage_other" />
                </div>
            </fieldset>

            <div>
                <label class="flex items-start gap-3">
                    <input name="pledge" type="checkbox" value="1" required @checked(old('pledge')) {{ $focus === 'pledge' ? 'autofocus' : '' }} class="mt-1 h-5 w-5 shrink-0">
                    <span>{{ __('course.pledge_label') }} <strong>{{ __('course.pledge_required_mark') }}</strong></span>
                </label>
                <x-course.field-error name="pledge" />
            </div>

            <x-course.button type="submit" class="w-full sm:w-auto">{{ $guest ? __('course.intake_submit') : __('course.complete_submit') }}</x-course.button>

            <p class="text-sm">
                {{ __('course.data_line') }}
                <a href="{{ route('course.privacy') }}" class="font-medium text-ink underline">{{ __('course.notice_link') }}</a>
            </p>
        </form>
    </section>
@endsection
