<?php

namespace App\Http\Controllers\Course;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The course screens click-through (docs/spec/course-screens.md): every course
 * screen filled from the sample in lang/en/course_sample.php, for reviewing the
 * design. It uses the same templates as the real pages and touches no data.
 * Every screen answers not found unless the setting course.screens is on.
 */
class CourseScreensController extends Controller
{
    public function index(): View
    {
        $this->guard();

        return view('course.screens', ['sample' => true]);
    }

    public function myCourse(string $state): View
    {
        $this->guard();

        $started = $state === 'in-progress';
        $units = [];
        foreach (__('course_sample.units') as $i => $unit) {
            $units[] = [
                'title' => $unit['title'],
                'about' => $unit['about'],
                'state' => ! $started ? 'ahead' : ($i < 2 ? 'done' : ($i === 2 ? 'current' : 'ahead')),
                'url' => route('course.screens.lesson', 'sample'),
            ];
        }

        return view('course.my-course', [
            'started' => $started,
            'startUrl' => route('course.screens.lesson', $started ? 'sample' : 'intro'),
            'units' => $units,
            'streak' => $started ? __('course_sample.streak') : null,
            'sample' => true,
        ]);
    }

    public function lesson(string $lesson): View
    {
        $this->guard();

        return view('course.lesson', [
            'lesson' => $this->lessonData($lesson),
            'exercisesUrl' => route('course.screens.exercise', [$lesson, 1]),
            'streak' => __('course_sample.streak'),
            'sample' => true,
        ]);
    }

    public function exercise(Request $request, string $lesson, int $number): View
    {
        $this->guard();

        $data = $this->lessonData($lesson);
        $total = count($data['exercises']);
        abort_unless($number >= 1 && $number <= $total, 404);

        // A multiple-choice screen can be shown with an option already picked, so the
        // review can see the correct and a wrong answer (SCREENS-01). Click-through only.
        $exercise = $data['exercises'][$number - 1];
        $picked = $request->query('picked');
        $exercise['picked'] = $exercise['type'] === 'choice' && is_string($picked) && ctype_digit($picked)
            && (int) $picked < count($exercise['options']) ? (int) $picked : null;

        return view('course.exercise', [
            'lesson' => $data,
            'exercise' => $exercise,
            'number' => $number,
            'total' => $total,
            'backUrl' => $number === 1
                ? route('course.screens.lesson', $lesson)
                : route('course.screens.exercise', [$lesson, $number - 1]),
            'nextUrl' => $number < $total ? route('course.screens.exercise', [$lesson, $number + 1]) : null,
            'submitUrl' => route('course.screens.feedback', $lesson),
            'streak' => __('course_sample.streak'),
            'sample' => true,
        ]);
    }

    /** What was typed is not kept or used: the feedback shows the sample answers. */
    public function feedback(string $lesson): View
    {
        $this->guard();

        $data = $this->lessonData($lesson);
        $items = [];
        foreach ($data['exercises'] as $exercise) {
            if ($exercise['type'] !== 'choice' && isset($exercise['model_answer'])) {
                $items[] = [
                    'question' => $exercise['question'],
                    'answer' => $exercise['sample_answer'],
                    'model' => $exercise['model_answer'],
                ];
            }
        }

        return view('course.feedback', [
            'lesson' => $data,
            'items' => $items,
            'courseUrl' => route('course.screens.my-course', 'in-progress'),
            'streak' => __('course_sample.streak'),
            'sample' => true,
        ]);
    }

    public function finished(?string $state = null): View
    {
        $this->guard();

        return view('course.finished', [
            // The goal written in the first lesson, shown back (Avigail, 2026-12-22).
            'goal' => $state === 'no-goal' ? null : __('course_sample.goal'),
            'video' => null,
            'toolUrl' => config('course.tool_url') . route('gemara_cases.create', [], false),
            'sample' => true,
        ]);
    }

    private function guard(): void
    {
        abort_unless(config('course.screens'), 404);
    }

    /**
     * One lesson in the shape the lesson templates take. The first lesson's
     * exercises are fixed by the course design (2026-12-15), so their wording is
     * the course's own; the rest is sample.
     */
    private function lessonData(string $lesson): array
    {
        $data = __('course_sample.lessons.' . $lesson);
        $data['video'] = null;

        if ($lesson === 'intro') {
            $data['exercises'] = [
                ['type' => 'choice', 'question' => __('course.intro_comfort_question'), 'options' => __('course.intro_comfort_options'), 'correct' => null],
                ['type' => 'short', 'question' => __('course.intro_sugya_question')],
                ['type' => 'long', 'question' => __('course.intro_goal_question')],
            ];
        }

        return $data;
    }
}
