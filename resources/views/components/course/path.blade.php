{{-- The course page's list of lessons, in order (MYCOURSE-03, 06, 08, 09, 10). It
     scrolls in its own box, which takes focus so a keyboard can scroll it; the course
     layout's script opens it at the lesson marked here. Each lesson takes: number,
     title, about, state, and the addresses it offers.

     watched          title only, Review, and Do the exercises or Practice
     current          You are here, title and paragraph, Open
     current-watched  You are here, title, Review and Do the exercises
     next             title and paragraph, Open (the lesson after a watched current one)
     later            title and paragraph, nothing to open

     You are here is said in words as well as color. Every button sits on the title's
     line. --}}
@props(['lessons'])

@php
    $link = '-my-2 inline-flex min-h-11 shrink-0 items-center gap-2 font-semibold underline underline-offset-4';
@endphp

<div data-lessons tabindex="0" role="region" aria-label="{{ __('course.lessons_label') }}" class="relative max-h-lessons overflow-y-auto rounded-box p-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ink">
    <ol class="flex flex-col gap-2">
        @foreach ($lessons as $lesson)
            @php
                $state = $lesson['state'];
                $here = in_array($state, ['current', 'current-watched'], true);
                $look = match ($state) {
                    'watched' => 'bg-wash py-2',
                    'current', 'current-watched' => 'bg-act py-3',
                    default => 'border-2 border-ink py-3',
                };
                $about = in_array($state, ['current', 'next', 'later'], true);
            @endphp
            <li data-lesson="{{ $lesson['number'] }}" data-lesson-state="{{ $state }}"
                @if (isset($lesson['exercisesDone'])) data-exercises-done="{{ $lesson['exercisesDone'] ? 'yes' : 'no' }}" @endif
                @if ($here) data-here @endif
                class="flex flex-col gap-1 rounded-box px-4 text-ink {{ $look }}">
                @if ($here)
                    <p data-lesson-label class="text-sm font-semibold uppercase tracking-wide">{{ __('course.lesson_current') }}</p>
                @endif
                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                    <h3 class="font-display text-lg font-bold">{{ $lesson['title'] }}</h3>
                    <div class="flex flex-wrap items-center gap-x-4">
                        @if (! empty($lesson['reviewUrl']))
                            <a href="{{ $lesson['reviewUrl'] }}" data-review class="{{ $link }}">{{ __('course.review_lesson') }}</a>
                        @endif
                        @if (! empty($lesson['exercisesUrl']))
                            <a href="{{ $lesson['exercisesUrl'] }}" data-exercises class="{{ $link }}">{{ ($lesson['exercisesDone'] ?? false) ? __('course.practice') : __('course.do_exercises') }}</a>
                        @endif
                        @if (! empty($lesson['openUrl']))
                            <a href="{{ $lesson['openUrl'] }}" data-open class="{{ $link }}">{{ __('course.open_lesson') }}<x-course.arrow /></a>
                        @endif
                    </div>
                </div>
                @if ($about)
                    <p data-lesson-about>{{ $lesson['about'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</div>
