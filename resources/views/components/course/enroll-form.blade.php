{{-- The sign-up form, shared by the enroll page and the Enroll pop-up (docs/spec/enrollment.md).
     The order is Avigail's (2026-12-24): "Already have an account? Sign in" on top, then
     Google, then the sign-up boxes and Enroll, then the one line about data. In the pop-up it
     carries the page it sits on, so a refusal comes back there with the pop-up open; its
     messages and old answers are the pop-up's own (its "enroll" bag), the page's are the
     page's. "focus" names the first box with a problem (ENROLL-20, ENROLL-44). Every word
     comes from lang/en/course.php and every side is start or end (ENROLL-25). --}}
@props(['from' => null, 'focus' => null])

<div {{ $attributes->class('space-y-4') }}>
    <p class="font-medium">
        {{ __('course.have_account') }}
        <a href="{{ route('course.signin', ['from' => '/enroll']) }}" data-signin-open class="font-semibold underline underline-offset-4">{{ __('course.sign_in') }}</a>
    </p>

    {{-- Google's refusal or failure, sent back to the enroll page beside Sign in (ENROLL-26). --}}
    @if ($from === null && session('error'))
        <p role="alert" class="rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">{{ session('error') }}</p>
    @endif

    {{-- Google comes back by way of the enroll page, and on to My course (ENROLL-36, ENROLL-45). --}}
    <x-course.button href="{{ route('course.signin.google', ['from' => '/enroll']) }}" variant="outline" size="small" class="w-full sm:w-auto">{{ __('course.google_button') }}</x-course.button>

    {{-- A divider line between Google and the email form (2026-12-29, ENROLL-50). --}}
    <p class="flex items-center gap-3 font-medium">
        <span aria-hidden="true" class="h-px flex-1 bg-line"></span>
        {{ __('course.or_email') }}
        <span aria-hidden="true" class="h-px flex-1 bg-line"></span>
    </p>

    {{-- The server checks every box and focuses the first problem (ENROLL-20). --}}
    {{-- Two boxes to a row on screens wider than a phone, so the pop-up fits a laptop
         window (ENROLL-50); one to a row on a phone. --}}
    <form method="POST" action="{{ route('course.enroll.store') }}" novalidate class="space-y-4">
        @csrf
        @if ($from !== null)
            <input type="hidden" name="from" value="{{ $from }}">
            <input type="hidden" name="via" value="dialog">
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
        <div data-field="name">
            <label for="{{ $from === null ? 'name' : 'enroll-dialog-name' }}" class="block font-medium">{{ __('course.name_label') }}</label>
            <input id="{{ $from === null ? 'name' : 'enroll-dialog-name' }}" name="name" type="text" required maxlength="255" autocomplete="name" dir="auto" value="{{ ($from === null ? old('via') === null : $errors->getBag('enroll')->isNotEmpty()) ? old('name') : '' }}" {{ $focus === 'name' ? 'autofocus' : '' }} data-enroll-first class="mt-2 w-full rounded-field border border-ink bg-card p-3">
            <x-course.field-error name="name" :bag="$from === null ? 'default' : 'enroll'" />
            <p data-client-error="name" role="alert" hidden class="mt-2 rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">{{ __('course.name_required') }}</p>
        </div>

        <div data-field="email">
            <label for="{{ $from === null ? 'email' : 'enroll-dialog-email' }}" class="block font-medium">{{ __('course.email_label') }}</label>
            <input id="{{ $from === null ? 'email' : 'enroll-dialog-email' }}" name="email" type="email" required maxlength="255" autocomplete="email" dir="ltr" value="{{ ($from === null ? old('via') === null : $errors->getBag('enroll')->isNotEmpty()) ? old('email') : '' }}" {{ $focus === 'email' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
            <x-course.field-error name="email" :bag="$from === null ? 'default' : 'enroll'" />
            <p data-client-error="email" role="alert" hidden class="mt-2 rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">{{ __('course.email_invalid') }}</p>
        </div>
        </div>

        {{-- The password message is about the pair, so it spans both boxes, under them. --}}
        <div data-field="password">
        <div class="grid gap-4 sm:grid-cols-2">
        <div>
            {{-- The Show switch (ENROLL-51): hidden until the layout's script shows it, so
                 without a script there is no switch that does nothing. --}}
            <div class="flex items-baseline justify-between gap-2">
                <label for="{{ $from === null ? 'password' : 'enroll-dialog-password' }}" class="block font-medium">{{ __('course.password_label_short') }}</label>
                <button type="button" data-password-toggle hidden aria-pressed="false" aria-label="{{ __('course.password_show_label') }}" aria-controls="{{ $from === null ? 'password password_confirmation' : 'enroll-dialog-password enroll-dialog-password-confirmation' }}" data-show="{{ __('course.password_show') }}" data-hide="{{ __('course.password_hide') }}" class="cursor-pointer text-sm font-semibold underline underline-offset-4">{{ __('course.password_show') }}</button>
            </div>
            <input id="{{ $from === null ? 'password' : 'enroll-dialog-password' }}" name="password" type="password" required minlength="8" autocomplete="new-password" dir="ltr" {{ $focus === 'password' ? 'autofocus' : '' }} class="mt-2 w-full rounded-field border border-ink bg-card p-3">
        </div>

        <div>
            <label for="{{ $from === null ? 'password_confirmation' : 'enroll-dialog-password-confirmation' }}" class="block font-medium">{{ __('course.password_confirmation_label') }}</label>
            <input id="{{ $from === null ? 'password_confirmation' : 'enroll-dialog-password-confirmation' }}" name="password_confirmation" type="password" required autocomplete="new-password" dir="ltr" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
        </div>
        </div>
        <x-course.field-error name="password" :bag="$from === null ? 'default' : 'enroll'" />
        <p data-client-error="password" role="alert" hidden class="mt-2 rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">{{ __('course.password_too_short') }}</p>
        <p data-client-error="confirm" role="alert" hidden class="mt-2 rounded-field border-s-4 border-ruling bg-wash px-3 py-2 font-semibold text-ink">{{ __('course.passwords_differ') }}</p>
        </div>

        {{-- Dimmed by the layout's script until every box is right, and still pressable: pressed
             early it sends nothing and shows the first box that needs something, with the hidden
             messages above (ENROLL-52). Without a script it looks and works as before. --}}
        <x-course.button type="submit" data-enroll-submit class="w-full sm:w-auto">{{ __('course.intake_submit') }}</x-course.button>

        <p class="text-sm">
            {{ __('course.data_line') }}
            <a href="{{ route('course.privacy') }}" class="font-medium text-ink underline">{{ __('course.notice_link') }}</a>
        </p>
    </form>
</div>
