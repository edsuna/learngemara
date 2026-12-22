{{-- The course path: every unit in order, each with its paragraph in plain view, in
     compact boxes (MYCOURSE-06). Done and You are here are said in words as well as
     color; a unit not yet started has no label. No unit is locked (MYCOURSE-03). --}}
@props(['units'])

<ol data-path class="flex flex-col gap-2">
    @foreach ($units as $unit)
        @php
            $look = match ($unit['state']) {
                'done' => 'bg-wash',
                'current' => 'bg-act',
                default => 'border-2 border-ink',
            };
        @endphp
        <li data-unit data-unit-state="{{ $unit['state'] }}" class="flex flex-col gap-1 rounded-box px-4 py-3 text-ink {{ $look }}">
            @if ($unit['state'] !== 'ahead')
                <p data-unit-label class="text-sm font-semibold uppercase tracking-wide">{{ __('course.unit_' . $unit['state']) }}</p>
            @endif
            {{-- Open sits on the title's line, so it adds no row of its own. --}}
            <div class="flex items-start justify-between gap-3">
                <h3 class="font-display text-xl font-bold">{{ $unit['title'] }}</h3>
                @if (! empty($unit['url']))
                    <a href="{{ $unit['url'] }}" class="-my-2 inline-flex min-h-11 shrink-0 items-center gap-2 font-semibold underline underline-offset-4">{{ __('course.open_unit') }}<x-course.arrow /></a>
                @endif
            </div>
            <p>{{ $unit['about'] }}</p>
        </li>
    @endforeach
</ol>
