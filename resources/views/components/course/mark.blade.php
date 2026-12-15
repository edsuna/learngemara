{{-- A sentence with a highlight mark behind some of its words. The sentence and the
     words to mark are both plain wording, so either can be edited on its own: when
     the words are not part of the sentence, the sentence is shown unmarked.
     A band sits behind the lower half of the words; a block fills behind them. --}}
@props([
    'text',
    'phrase' => '',
    'tone' => 'act',
    'shape' => 'band',
])

@php
    $at = $phrase === '' ? false : mb_strpos($text, $phrase);

    $look = match ($shape . ':' . $tone) {
        'block:act' => 'rounded-mark bg-act px-3 text-ink box-decoration-clone sm:whitespace-nowrap',
        'block:conditions' => 'rounded-mark bg-conditions px-3 text-ink box-decoration-clone sm:whitespace-nowrap',
        'block:ruling' => 'rounded-mark bg-ruling px-3 text-ink box-decoration-clone sm:whitespace-nowrap',
        'band:conditions' => 'mark-band mark-conditions motion-safe:animate-mark',
        'band:ruling' => 'mark-band mark-ruling motion-safe:animate-mark',
        default => 'mark-band mark-act motion-safe:animate-mark',
    };
@endphp

@if ($at === false)
{{ $text }}
@else
{{ mb_substr($text, 0, $at) }}<span data-mark class="{{ $look }}">{{ $phrase }}</span>{{ mb_substr($text, $at + mb_strlen($phrase)) }}
@endif
