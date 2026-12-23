{{-- A multiple-choice exercise. Picking an option shows at once, with no script,
     whether it is correct: a mark and a word in a colored tag, so color is never the
     only sign (LESSON-03). A self-check has no right answer, so it shows no verdict. The
     click-through can show an option already picked. --}}
@props(['options', 'correct' => null, 'picked' => null, 'name' => 'choice', 'labelledby' => null])

<div role="radiogroup" @if ($labelledby) aria-labelledby="{{ $labelledby }}" @endif class="flex flex-col gap-3">
    @foreach ($options as $i => $option)
        <label class="flex min-h-11 cursor-pointer flex-wrap items-center gap-3 rounded-field border-2 border-ink px-4 py-3 has-checked:bg-card">
            <input type="radio" name="{{ $name }}" value="{{ $i }}" @checked($picked === $i) class="peer size-5 shrink-0 accent-ink">
            <span class="flex-1">{{ $option }}</span>
            @if ($correct !== null)
                @php
                    $right = $i === $correct;
                    $look = $right ? 'bg-act' : 'bg-ruling';
                @endphp
                <span data-verdict="{{ $right ? 'right' : 'wrong' }}" class="hidden items-center gap-1.5 rounded-mark px-2 py-0.5 text-sm font-semibold text-ink peer-checked:inline-flex {{ $look }}"><x-course.sign :kind="$right ? 'check' : 'cross'" class="size-4" />{{ $right ? __('course.answer_right') : __('course.answer_wrong') }}</span>
            @endif
        </label>
    @endforeach
</div>
