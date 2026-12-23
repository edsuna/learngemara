{{-- The two-minute video of a lesson or of the tool. With no address set it shows
     an empty frame of the same shape, so the page keeps its layout (LESSON-01).
     Anything put in the slot is laid over the video, such as layout two's end screen
     (LESSON-10). Nothing detects the end of a real video yet. --}}
@props(['url' => null, 'title' => ''])

<div data-video-slot {{ $attributes->class('relative aspect-video w-full overflow-hidden rounded-box bg-ink') }}>
    @if ($url)
        <iframe src="{{ $url }}" title="{{ $title }}" class="size-full" loading="lazy" allowfullscreen></iframe>
    @else
        <div data-video-empty class="flex size-full items-center justify-center p-6 text-center">
            <p class="text-card">{{ __('course.video_empty') }}</p>
        </div>
    @endif
    @if ($slot->hasActualContent())
        <div data-video-end class="absolute inset-0 flex flex-wrap items-center justify-center gap-4 bg-ink p-6">{{ $slot }}</div>
    @endif
</div>
