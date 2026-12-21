{{-- The course path: every unit in order, each with its paragraph in plain view.
     Its state is said in words as well as shown, and no unit is locked (MYCOURSE-03). --}}
@props(['units'])

<ol data-path class="flex flex-col gap-3">
    @foreach ($units as $unit)
        @php
            $look = match ($unit['state']) {
                'done' => 'bg-wash',
                'current' => 'bg-act',
                default => 'border-2 border-ink',
            };
        @endphp
        <li data-unit data-unit-state="{{ $unit['state'] }}" class="flex flex-col gap-2 rounded-box p-5 text-ink {{ $look }}">
            <p class="text-sm font-semibold uppercase tracking-wide">{{ __('course.unit_' . $unit['state']) }}</p>
            <h3 class="font-display text-xl font-bold">{{ $unit['title'] }}</h3>
            <p>{{ $unit['about'] }}</p>
            @if (! empty($unit['url']))
                <a href="{{ $unit['url'] }}" class="inline-flex min-h-11 items-center gap-2 self-start font-semibold underline underline-offset-4">{{ __('course.open_unit') }}<x-course.arrow /></a>
            @endif
        </li>
    @endforeach
</ol>
