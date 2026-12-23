{{-- Stage of life, the first lesson's first question (LESSON-06), moved from the enroll
     page with its wording and options. Optional. The box for Other shows only while
     Other is picked, with no script. It uses its own hooks: the enroll page's are styled
     by app.css for that page alone. --}}
@props(['name' => 'life_stage'])

@php
    $option = 'flex min-h-11 cursor-pointer items-center gap-3 rounded-field border-2 border-ink px-4 py-3 has-checked:bg-card';
@endphp

<fieldset data-life-stage class="flex flex-col gap-3">
    <legend class="sr-only">{{ __('course.stage_label') }}</legend>
    @foreach (__('course.stage_options') as $value => $label)
        @if ($value === 'other')
            <div class="group flex flex-col gap-3">
                <label class="{{ $option }}">
                    <input type="radio" name="{{ $name }}" value="{{ $value }}" class="size-5 shrink-0 accent-ink">
                    <span>{{ $label }}</span>
                </label>
                <div class="hidden flex-col gap-2 group-has-checked:flex">
                    <label for="{{ $name }}_other" class="font-semibold">{{ __('course.stage_other_label') }}</label>
                    <input type="text" id="{{ $name }}_other" name="{{ $name }}_other" maxlength="100" dir="auto" class="w-full rounded-field border-2 border-ink bg-card px-4 py-3 text-lg text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
                </div>
            </div>
        @else
            <label class="{{ $option }}">
                <input type="radio" name="{{ $name }}" value="{{ $value }}" class="size-5 shrink-0 accent-ink">
                <span>{{ $label }}</span>
            </label>
        @endif
    @endforeach
</fieldset>
