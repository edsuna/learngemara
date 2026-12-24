{{-- The course's sign-in form, shared by the sign-in page and the pop-up
     (docs/spec/course-signin.md). In the pop-up it carries the page it sits on, so
     signing in, Google and a refusal all come back there (SIGNIN-02, SIGNIN-16,
     SIGNIN-19). Its messages are kept in their own bag, so the enroll page's sign-up
     boxes never show them. On the page, Google needs no "from": the page to return to
     is saved already. A box's old answer belongs to the form that was sent, the
     pop-up's or the page's. After the pop-up's refusal the cursor goes to its email box
     (SIGNIN-19). Every word comes from lang/en/course.php and every side is
     start or end (SIGNIN-14). --}}
@props(['from' => null])

<div {{ $attributes->class('space-y-5') }}>
    <x-course.button href="{{ route('course.signin.google', $from === null ? [] : ['from' => $from]) }}" variant="outline" class="w-full sm:w-auto">{{ __('course.google_button') }}</x-course.button>
    <p class="font-medium">{{ __('course.signin_or_email') }}</p>

    <form method="POST" action="{{ route('course.signin.store') }}" class="space-y-5">
        @csrf
        @if ($from !== null)
            {{-- "from" is where signing in leads; switching from Enroll makes it My course.
                 "page" is the page itself, where a refusal comes back. --}}
            <input type="hidden" name="from" value="{{ $from }}">
            <input type="hidden" name="page" value="{{ $from }}">
            <input type="hidden" name="via" value="dialog">
        @endif

        {{-- About the pair, so it stands above both boxes (SIGNIN-07). --}}
        <x-course.field-error name="signin" bag="signin" />

        <div>
            <label for="{{ $from !== null ? 'signin-dialog-email' : 'email' }}" class="block font-medium">{{ __('course.email_label') }}</label>
            <input id="{{ $from !== null ? 'signin-dialog-email' : 'email' }}" name="email" type="email" required autocomplete="email" dir="ltr" value="{{ ($from !== null) === (old('via') === 'dialog') ? old('email') : '' }}" {{ $from !== null && old('via') === 'dialog' && $errors->getBag('signin')->isNotEmpty() ? 'autofocus' : '' }} data-signin-first class="mt-2 w-full rounded-field border border-ink bg-card p-3">
            <x-course.field-error name="email" bag="signin" />
        </div>

        <div>
            <label for="{{ $from !== null ? 'signin-dialog-password' : 'password' }}" class="block font-medium">{{ __('course.signin_password_label') }}</label>
            <input id="{{ $from !== null ? 'signin-dialog-password' : 'password' }}" name="password" type="password" required autocomplete="current-password" dir="ltr" class="mt-2 w-full rounded-field border border-ink bg-card p-3">
            <x-course.field-error name="password" bag="signin" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4">
            <label class="flex items-center gap-3">
                <input name="remember" type="checkbox" value="1" @checked(($from !== null) === (old('via') === 'dialog') && old('remember')) class="h-5 w-5 shrink-0">
                <span>{{ __('course.remember_label') }}</span>
            </label>
            <a href="{{ route('course.password.request') }}" class="font-medium underline underline-offset-4">{{ __('course.forgot_password') }}</a>
        </div>

        <x-course.button type="submit" class="w-full sm:w-auto">{{ __('course.sign_in') }}</x-course.button>
    </form>

    <p>
        {{ __('course.no_account') }}
        {{-- In the pop-up it switches to the Enroll pop-up, or on the enroll page closes this one
             (ENROLL-42, ENROLL-47); on the sign-in page it is the link. --}}
        <a href="{{ route('course.enroll') }}" @if ($from !== null) data-enroll-open @endif class="font-semibold underline underline-offset-4">{{ __('course.enroll_for_free') }}</a>
    </p>
</div>
