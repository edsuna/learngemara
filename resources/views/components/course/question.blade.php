{{-- One question and its answer (COURSE-17). It opens and closes with no script, so
     it works with a mouse, a finger or a keyboard. --}}
@props([
    'question',
    'answer',
    'tone' => 'act',
    'open' => false,
])

@php
    $sign = match ($tone) {
        'conditions' => 'bg-conditions',
        'ruling' => 'bg-ruling',
        default => 'bg-act',
    };
@endphp

<details data-question @if ($open) open @endif class="group border-b-2 border-ink py-5">
    <summary class="flex min-h-11 cursor-pointer items-center justify-between gap-4 font-display text-xl font-bold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ink sm:text-2xl">{{ $question }}<span aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded-button text-ink {{ $sign }}"><svg class="size-4 group-open:rotate-45 motion-safe:transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14" /></svg></span></summary>
    <p data-answer class="mt-3 max-w-2xl text-lg">{{ $answer }}</p>
</details>
