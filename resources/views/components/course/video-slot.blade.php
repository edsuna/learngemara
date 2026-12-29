{{-- The two-minute video of a lesson or of the tool. With no video set it shows an
     empty frame of the same shape, so the page keeps its layout (LESSON-01).

     youtube  a YouTube video ID. It plays in YouTube's privacy-enhanced player, in a
              frame that is part of the page, so it plays with no script. The address
              lets the page's script be told when the video ended (LESSON-13).
     url      any other embeddable address, shown as it is.

     Nothing is ever drawn over the video: YouTube forbids anything in front of its
     player, so what a page puts inside this part is not shown. --}}
@props(['url' => null, 'youtube' => null, 'title' => ''])

@php
    $player = is_string($youtube) && preg_match('/^[\w-]{11}$/', $youtube)
        ? 'https://www.youtube-nocookie.com/embed/' . $youtube . '?' . http_build_query([
            'enablejsapi' => 1,
            'origin' => request()->getSchemeAndHttpHost(),
            'rel' => 0,
            'playsinline' => 1,
        ])
        : null;
@endphp

<div data-video-slot {{ $attributes->class('relative aspect-video w-full overflow-hidden rounded-box bg-ink') }}>
    @if ($player)
        <iframe data-youtube-player src="{{ $player }}" title="{{ $title }}" class="size-full" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    @elseif ($url)
        <iframe src="{{ $url }}" title="{{ $title }}" class="size-full" loading="lazy" allowfullscreen></iframe>
    @else
        <div data-video-empty class="flex size-full items-center justify-center p-6 text-center">
            <p class="text-card">{{ __('course.video_empty') }}</p>
        </div>
    @endif
</div>
