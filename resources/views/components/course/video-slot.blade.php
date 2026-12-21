{{-- The two-minute video of a lesson or of the tool. With no address set it shows
     an empty frame of the same shape, so the page keeps its layout (LESSON-01). --}}
@props(['url' => null, 'title' => ''])

<div data-video-slot {{ $attributes->class('aspect-video w-full overflow-hidden rounded-box bg-ink') }}>
    @if ($url)
        <iframe src="{{ $url }}" title="{{ $title }}" class="size-full" loading="lazy" allowfullscreen></iframe>
    @else
        <div data-video-empty class="flex size-full items-center justify-center p-6 text-center">
            <p class="text-card">{{ __('course.video_empty') }}</p>
        </div>
    @endif
</div>
