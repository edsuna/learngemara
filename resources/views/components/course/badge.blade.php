{{-- The round badge that sums up the course (COURSE-02). It stands still: nothing on
     the page moves without end. The landing page places it: beside the headline, or
     on the video's corner when there is a video (COURSE-24). --}}
<div data-badge {{ $attributes->class('size-40 shrink-0') }}>
    <svg class="size-full" viewBox="0 0 200 200" role="img" aria-label="{{ __('course.badge') }}">
        <defs><path id="badge-circle" d="M100,100 m-76,0 a76,76 0 1,1 152,0 a76,76 0 1,1 -152,0" /></defs>
        <circle cx="100" cy="100" r="99" class="fill-act" />
        <circle cx="100" cy="100" r="50" class="fill-paper" />
        <text class="fill-ink font-display font-extrabold uppercase" font-size="16"><textPath href="#badge-circle" textLength="462" lengthAdjust="spacing">{{ __('course.badge') }} ·</textPath></text>
    </svg>
</div>
