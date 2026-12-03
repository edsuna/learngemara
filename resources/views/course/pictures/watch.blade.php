{{-- Picture for "Watch": a phone playing a short video. Decoration only: the box
     that holds it hides it from screen readers. One accent color. --}}
<div class="h-64 w-40 rounded-box bg-ink p-2.5 shadow-card">
    <div class="flex h-full flex-col gap-2 rounded-field border border-card/25 px-3 pb-3 pt-4">
        <span class="h-1.5 rounded-mark bg-card/35"></span>
        <span class="h-1.5 w-4/5 self-end rounded-mark bg-act"></span>
        <span class="h-1.5 rounded-mark bg-card/35"></span>
        <span class="h-1.5 w-11/12 self-end rounded-mark bg-card/35"></span>
        <span class="h-1.5 w-3/5 self-end rounded-mark bg-card/35"></span>

        <span class="flex flex-1 items-center justify-center">
            <span class="flex size-12 items-center justify-center rounded-button bg-card text-ink">
                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5l11 7-11 7z" /></svg>
            </span>
        </span>

        <span class="h-1.5 rounded-mark bg-card/25"><span class="block h-1.5 w-2/5 rounded-mark bg-act"></span></span>
        <span class="flex justify-between text-xs font-semibold text-card">
            <span>{{ __('course.picture_video_at') }}</span>
            <span>{{ __('course.picture_video_length') }}</span>
        </span>
    </div>
</div>
