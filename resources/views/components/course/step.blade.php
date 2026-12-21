{{-- Where an exercise stands in its lesson, such as "1 of 3" (LESSON-02). --}}
@props(['current', 'total'])

<p data-step class="text-sm font-semibold uppercase tracking-wide">{{ __('course.exercise_step', ['current' => $current, 'total' => $total]) }}</p>
