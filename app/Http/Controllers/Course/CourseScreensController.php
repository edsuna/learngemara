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
 *
 * Every screen but the list is one a student sees only signed in, so those show
 * the signed-in top bar with a sample name (SCREENS-08).
 */
class CourseScreensController extends Controller
{
    /** The course is one unit of 25 lessons (2026-12-22). */
    private const LESSONS = 25;

    /** On the sample course page in progress, the lesson the student is at. */
    private const CURRENT = 8;

    /** A watched lesson whose exercises were not done, so it offers Do the exercises. */
    private const NOT_PRACTICED = 6;

    public function index(): View
    {
        $this->guard();

        return view('course.screens', ['sample' => true]);
    }

    /**
     * not-started  You are here on lesson 1, the button Start
     * in-progress  lessons 1 to 7 watched, You are here on lesson 8, Continue learning
     * watched      lesson 8 watched with its exercises not done: lesson 9 can be opened,
     *              and Continue learning opens lesson 8's exercises (MYCOURSE-09)
     */
    public function myCourse(string $state): View
    {
        $this->guard();

        $current = $state === 'not-started' ? 1 : self::CURRENT;
        $lessons = [];
        for ($n = 1; $n <= self::LESSONS; $n++) {
            $lessons[] = $this->lessonInList($n, $current, $state === 'watched');
        }

        return view('course.my-course', [
            'started' => $state !== 'not-started',
            'startUrl' => match ($state) {
                'not-started' => route('course.screens.lesson', 'intro'),
                'watched' => route('course.screens.exercise', ['sample', 1]),
                default => route('course.screens.lesson', 'sample'),
            },
            'lessons' => $lessons,
            'streak' => $state === 'not-started' ? null : __('course_sample.streak'),
            'sample' => true,
            'sampleStudent' => true,
        ]);
    }

    public function lesson(string $lesson, ?string $ended = null): View
    {
        $this->guard();

        return view('course.lesson', [
            'lesson' => $this->lessonData($lesson),
            'exercisesUrl' => route('course.screens.exercise', [$lesson, 1]),
            'ended' => $ended === 'ended',
            'streak' => __('course_sample.streak'),
            'sample' => true,
            'sampleStudent' => true,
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
            'sampleStudent' => true,
        ]);
    }

    /**
     * What was typed is not kept or used: the review shows the sample answers. Every
     * exercise with a result is listed: a choice with a right answer, and a written
     * answer with an example answer. The first lesson has neither (LESSON-06).
     */
    public function feedback(string $lesson): View
    {
        $this->guard();

        $data = $this->lessonData($lesson);
        $items = [];
        foreach ($data['exercises'] as $exercise) {
            if ($exercise['type'] === 'choice' && isset($exercise['correct'], $exercise['sample_picked'])) {
                $items[] = [
                    'question' => $exercise['question'],
                    'kind' => 'choice',
                    'right' => $exercise['sample_picked'] === $exercise['correct'],
                    'answer' => $exercise['options'][$exercise['sample_picked']],
                    'correctOption' => $exercise['options'][$exercise['correct']],
                ];
            } elseif (isset($exercise['model_answer'])) {
                $items[] = [
                    'question' => $exercise['question'],
                    'kind' => 'written',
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
            'sampleStudent' => true,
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
            'sampleStudent' => true,
        ]);
    }

    private function guard(): void
    {
        abort_unless(config('course.screens'), 404);
    }

    /**
     * One lesson in the course page's list (MYCOURSE-03, 09, 10). Lesson 1 opens the
     * first lesson; every other lesson opens the sample lesson.
     */
    private function lessonInList(int $n, int $current, bool $currentWatched): array
    {
        $name = $n === 1 ? 'intro' : 'sample';
        $lesson = [
            'number' => $n,
            'title' => __('course_sample.lesson_title', ['number' => $n]),
            'about' => __('course_sample.lesson_about'),
        ];
        $watched = [
            'reviewUrl' => route('course.screens.lesson', $name),
            'exercisesUrl' => route('course.screens.exercise', [$name, 1]),
        ];

        if ($n < $current) {
            return $lesson + $watched + ['state' => 'watched', 'exercisesDone' => $n !== self::NOT_PRACTICED];
        }
        if ($n === $current) {
            return $currentWatched
                ? $lesson + $watched + ['state' => 'current-watched', 'exercisesDone' => false]
                : $lesson + ['state' => 'current', 'openUrl' => route('course.screens.lesson', $name)];
        }
        if ($n === $current + 1 && $currentWatched) {
            return $lesson + ['state' => 'next', 'openUrl' => route('course.screens.lesson', 'sample')];
        }

        return $lesson + ['state' => 'later'];
    }

    /**
     * One lesson in the shape the lesson templates take. The first lesson's
     * questions are fixed by the course design (2026-12-15, 2026-12-22), so their
     * wording is the course's own; the rest is sample.
     */
    private function lessonData(string $lesson): array
    {
        $data = __('course_sample.lessons.' . $lesson);
        // A YouTube video ID: the sample video, the same on both sample lessons.
        $data['video'] = __('course_sample.video');
        // The first lesson's button reads Get started, and a sentence introduces its questions.
        $data['first'] = $lesson === 'intro';

        if ($lesson === 'intro') {
            $data['exercises'] = [
                ['type' => 'stage', 'question' => __('course.stage_label')],
                ['type' => 'choice', 'question' => __('course.intro_comfort_question'), 'options' => __('course.intro_comfort_options'), 'correct' => null],
                ['type' => 'short', 'question' => __('course.intro_sugya_question'), 'example' => __('course.intro_sugya_example')],
                ['type' => 'long', 'question' => __('course.intro_goal_question'), 'note' => __('course.intro_goal_note')],
                ['type' => 'pledge', 'question' => __('course.intro_pledge_heading')],
            ];
        }

        return $data;
    }
}
