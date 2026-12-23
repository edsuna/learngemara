{{-- The sign-in pop-up (docs/spec/course-signin.md, Avigail 2026-12-23). The browser's
     own dialog: opened as a modal it keeps the cursor inside, makes the page behind
     unreachable and closes on Escape, with no library. The layout's script opens it from
     every "Sign in" marked data-signin-open; without a script those stay links to the
     sign-in page (SIGNIN-20). After a refusal it is drawn marked to open again, with the
     message in it (SIGNIN-19). Every side is start or end (SIGNIN-14). --}}
@props(['from'])

<dialog data-signin-dialog aria-labelledby="signin-dialog-heading" @if (old('via') === 'dialog' && $errors->getBag('signin')->isNotEmpty()) data-open-on-load @endif class="m-auto rounded-panel bg-paper p-6 text-ink shadow-card sm:p-8">
    <div class="sticky top-0 z-10 flex items-start justify-between gap-4 bg-paper">
        <h2 id="signin-dialog-heading" class="font-display text-3xl font-extrabold tracking-tight">{{ __('course.signin_heading') }}</h2>
        <button type="button" data-dialog-close aria-label="{{ __('course.close_label') }}" class="inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-button text-ink hover:bg-wash focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </div>

    <x-course.signin-form :from="$from" class="mt-6" />
</dialog>
