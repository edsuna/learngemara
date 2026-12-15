{{-- Picture for "Practice": an exercise on a real case, with the right answer picked.
     Decoration only: the box that holds it hides it from screen readers. One accent
     color. The last choice in the wording file is the answer. --}}
@php
    $choices = __('course.picture_practice_choices');
    $answer = array_key_last($choices);
@endphp

<div class="flex w-full max-w-xs flex-col gap-3.5 rounded-field bg-card p-3 text-ink shadow-card">
    <span dir="rtl" lang="he" class="font-hebrew text-lg font-bold leading-relaxed">{{ __('course.picture_practice_case') }}</span>

    <span class="flex flex-col gap-2 border-t border-line pt-3">
        <span class="text-sm font-semibold">{{ __('course.picture_practice_question') }}</span>
        <span dir="rtl" class="flex flex-wrap gap-1.5 text-sm">
            @foreach ($choices as $i => $choice)
                @if ($i === $answer)
                    <span lang="he" class="inline-flex items-center gap-1.5 rounded-field border-2 border-ink bg-ruling px-1.5 font-hebrew font-bold">{{ $choice }}<svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l5 5 9-10" /></svg></span>
                @else
                    <span lang="he" class="rounded-field border-2 border-line px-1.5 font-hebrew font-bold">{{ $choice }}</span>
                @endif
            @endforeach
        </span>
    </span>
</div>
