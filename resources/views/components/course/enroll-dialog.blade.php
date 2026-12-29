{{-- The Enroll pop-up (docs/spec/enrollment.md, Avigail 2026-12-24). The browser's own
     dialog, a second one beside the sign-in pop-up: each has its own name, form and messages,
     and the layout's script switches between them without leaving the page (ENROLL-42). Every
     data-enroll-open opens it; without a script those stay links to the enroll page
     (ENROLL-46). After a refused sign-up it is drawn marked to open again, with the messages
     in it, "focus" naming the first box with a problem (ENROLL-44). No welcome line
     (ENROLL-41). Every side is start or end (ENROLL-25). --}}
@props(['from', 'focus' => null])

<dialog data-enroll-dialog aria-labelledby="enroll-dialog-heading" @if ($focus !== null) data-open-on-load @endif class="m-auto rounded-panel bg-paper p-6 text-ink shadow-card">
    <div class="sticky top-0 z-10 flex items-start justify-between gap-4 bg-paper">
        {{-- One line on a laptop, a size smaller than the sign-in pop-up's (ENROLL-50). --}}
        <h2 id="enroll-dialog-heading" class="font-display text-2xl font-extrabold tracking-tight">{{ __('course.enroll_heading') }}</h2>
        <button type="button" data-dialog-close aria-label="{{ __('course.close_label') }}" class="inline-flex size-11 shrink-0 cursor-pointer items-center justify-center rounded-button text-ink hover:bg-wash focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </div>

    <x-course.enroll-form :from="$from" :focus="$focus" class="mt-4" />
</dialog>
