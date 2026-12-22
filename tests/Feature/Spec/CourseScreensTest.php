<?php

namespace Tests\Feature\Spec;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * docs/spec/course-screens.md
 *
 * The click-through lives at /screens on the course address and answers only
 * when the setting course.screens is on. Its sample content is in
 * lang/en/course_sample.php, apart from the course's own wording in
 * lang/en/course.php, so a test can prove no sample wording reaches a real page.
 *
 * The sample has two lessons: "intro" (the first lesson, two exercises) and
 * "sample" (a later lesson, three exercises: multiple choice, short answer, in
 * your own words). Neither has a video, so both show the empty frame.
 *
 * Layout on a computer against a phone, keyboard reach and contrast need a
 * browser: tests/e2e/course-screens.spec.js holds those halves.
 */
class CourseScreensTest extends TestCase
{
    use RefreshDatabase;

    private const COURSE = 'http://course.localhost';
    private const TOOL = 'https://tool.example';
    private const SCREENS = self::COURSE . '/screens';
    private const MY_COURSE = self::COURSE . '/my-course';

    /** Every click-through screen, by address. The index links to each. */
    private const CLICK_THROUGH = [
        '/screens/my-course/not-started',
        '/screens/my-course/in-progress',
        '/screens/lesson/intro',
        '/screens/lesson/intro/exercise/1',
        '/screens/lesson/intro/exercise/2',
        '/screens/lesson/intro/exercise/3',
        '/screens/lesson/intro/feedback',
        '/screens/lesson/sample',
        '/screens/lesson/sample/exercise/1',
        '/screens/lesson/sample/exercise/1?picked=1',
        '/screens/lesson/sample/exercise/1?picked=0',
        '/screens/lesson/sample/exercise/2',
        '/screens/lesson/sample/exercise/3',
        '/screens/lesson/sample/feedback',
        '/screens/finished',
        '/screens/finished/no-goal',
    ];

    /** The real pages the index links to as they are. */
    private const REAL = ['/', '/enroll', '/sign-in', '/privacy', '/contact', '/accessibility'];

    /** The templates of the new screens, read for the Hebrew rules (SCREENS-06). */
    private const NEW_TEMPLATES = [
        'views/course/screens.blade.php',
        'views/course/my-course.blade.php',
        'views/course/lesson.blade.php',
        'views/course/exercise.blade.php',
        'views/course/feedback.blade.php',
        'views/course/finished.blade.php',
        'views/components/course/video-slot.blade.php',
        'views/components/course/choice.blade.php',
        'views/components/course/answer-box.blade.php',
        'views/components/course/step.blade.php',
        'views/components/course/compare.blade.php',
        'views/components/course/path.blade.php',
        'views/components/course/plain-page.blade.php',
        'views/components/course/sample.blade.php',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config()->set('course.tool_url', self::TOOL);
        config()->set('course.screens', true);
    }

    /** The first element matching the pattern, or fail with a readable message. */
    private function part(string $pattern, string $html, string $what): string
    {
        $this->assertSame(1, preg_match($pattern, $html, $found), "no $what on the page");

        return $found[0];
    }

    /** Text as a reader gets it: tags gone, entities decoded, runs of space collapsed. */
    private function readable(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES)));
    }

    private function screen(string $path): string
    {
        return $this->get(self::COURSE . $path)->assertOk()->getContent();
    }

    private function main(string $html): string
    {
        return $this->part('~<main.*?</main>~s', $html, 'main part');
    }

    private function enrolled(array $enrollment = []): User
    {
        return Enrollment::factory()->create($enrollment)->user->fresh();
    }

    /** SCREENS-01 - The click-through lists every course screen. */
    #[Test]
    public function the_index_links_to_every_screen_and_real_page(): void
    {
        $index = $this->screen('/screens');

        foreach (array_merge(self::CLICK_THROUGH, self::REAL) as $path) {
            $this->assertStringContainsString('href="' . self::COURSE . rtrim($path, '/') . '"', $index, "the index has no link to $path");
        }
    }

    /** SCREENS-01 - Each screen opens without signing in, marked sample and kept out of search engines. */
    #[Test]
    public function every_screen_opens_for_a_guest_marked_sample_and_not_indexed(): void
    {
        $this->assertGuest();

        foreach (array_merge(['/screens'], self::CLICK_THROUGH) as $path) {
            $html = $this->screen($path);

            $mark = $this->part('~<[^>]*data-sample[^>]*>.*?</[a-z]+>~s', $html, "sample mark on $path");
            $this->assertSame(__('course.sample_mark'), $this->readable($mark), "the sample mark on $path");
            $this->assertMatchesRegularExpression('~<meta name="robots" content="noindex[^"]*">~', $html, "$path does not tell search engines to stay away");
        }
    }

    /** SCREENS-01 - The real pages are not marked sample and stay indexable. */
    #[Test]
    public function real_pages_carry_no_sample_mark(): void
    {
        foreach (['/', '/privacy'] as $path) {
            $html = $this->screen($path);
            $this->assertStringNotContainsString('data-sample', $html);
            $this->assertStringNotContainsString('noindex', $html);
        }
    }

    /** SCREENS-02 - With the setting not set, every click-through address is not found. */
    #[Test]
    public function the_click_through_is_off_unless_turned_on(): void
    {
        config()->set('course.screens', false);

        foreach (array_merge(['/screens'], self::CLICK_THROUGH) as $path) {
            $this->get(self::COURSE . $path)->assertNotFound();
        }
        $this->post(self::COURSE . '/screens/lesson/sample/feedback')->assertNotFound();
    }

    /** SCREENS-02 - The setting is off when nothing sets it. */
    #[Test]
    public function the_setting_defaults_to_off(): void
    {
        putenv('COURSE_SCREENS');
        unset($_ENV['COURSE_SCREENS'], $_SERVER['COURSE_SCREENS']);

        $settings = require config_path('course.php');
        $this->assertArrayHasKey('screens', $settings);
        $this->assertFalse($settings['screens']);
    }

    /** SCREENS-02 - The click-through exists only on the course address. */
    #[Test]
    public function the_click_through_does_not_exist_on_other_addresses(): void
    {
        $this->get('/screens')->assertNotFound();
    }

    /** SCREENS-03 - Going through every screen and submitting its form neither reads nor writes the database. */
    #[Test]
    public function the_click_through_touches_no_database(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        foreach (array_merge(['/screens'], self::CLICK_THROUGH) as $path) {
            $this->get(self::COURSE . $path)->assertOk();
        }
        $this->post(self::COURSE . '/screens/lesson/sample/feedback', ['answer' => 'anything'])->assertOk();

        $this->assertSame([], $queries, 'the click-through ran database queries');
    }

    /** SCREENS-04 - The real course page and the click-through draw with the same template. */
    #[Test]
    public function the_real_page_and_the_click_through_share_a_template(): void
    {
        $this->actingAs($this->enrolled())->get(self::MY_COURSE)->assertOk()->assertViewIs('course.my-course');
        auth()->logout();
        $this->get(self::COURSE . '/screens/my-course/not-started')->assertOk()->assertViewIs('course.my-course');
    }

    /** MYCOURSE-01 - The real page, with no lesson yet: welcome, how it runs, and the line that the lesson opens here soon. */
    #[Test]
    public function before_any_lesson_exists_the_real_page_says_it_opens_soon(): void
    {
        $this->actingAs($this->enrolled())
            ->get(self::MY_COURSE)
            ->assertOk()
            ->assertSee(__('course.my_course_heading'))
            ->assertSee(__('course.my_course_how'))
            ->assertSee(__('course.my_course_body'))
            ->assertDontSee('data-start', false);
    }

    /** MYCOURSE-01 - How the course runs states no number of lessons, which David has not set. */
    #[Test]
    public function how_the_course_runs_states_no_number_of_lessons(): void
    {
        $html = $this->actingAs($this->enrolled())->get(self::MY_COURSE)->assertOk()->getContent();
        $count = '~\b(\d+|one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|fifteen|twenty|thirty|forty)[\s-]+lessons?\b~i';

        $this->assertDoesNotMatchRegularExpression($count, $this->readable($this->main($html)));
        $this->assertDoesNotMatchRegularExpression($count, __('course.my_course_how'));
    }

    /** MYCOURSE-01 - Once started: the heading is My course, and the one action is Continue learning. */
    #[Test]
    public function once_started_the_heading_is_my_course_and_the_action_continues(): void
    {
        $main = $this->main($this->screen('/screens/my-course/in-progress'));

        $this->assertSame(__('course.my_course_started_heading'), $this->readable($this->part('~<h1[^>]*>.*?</h1>~s', $main, 'heading')));
        $this->assertStringNotContainsString(e(__('course.my_course_heading')), $main);
        $this->assertSame(1, substr_count($main, 'data-start'), 'there is not exactly one primary action');
        $this->assertSame(__('course.continue_lesson'), $this->readable($this->part('~<a[^>]*data-start[^>]*>.*?</a>~s', $main, 'Continue learning')));
    }

    /** MYCOURSE-01 - The click-through, with a first lesson: one primary action, Start lesson 1. */
    #[Test]
    public function with_a_first_lesson_there_is_one_action_start_lesson_1(): void
    {
        $main = $this->main($this->screen('/screens/my-course/not-started'));

        $this->assertStringContainsString(e(__('course.my_course_heading')), $main);
        $this->assertStringContainsString(e(__('course.my_course_how')), $main);
        $this->assertSame(1, substr_count($main, 'data-start'), 'there is not exactly one start action');
        $start = $this->part('~<a[^>]*data-start[^>]*>.*?</a>~s', $main, 'Start lesson 1');
        $this->assertSame(__('course.start_lesson_1'), $this->readable($start));
        $this->assertStringContainsString('data-button', $start, 'Start lesson 1 is not drawn by the shared button');
        $this->assertStringContainsString('href="' . self::COURSE . '/screens/lesson/intro"', $start);
        $this->assertStringNotContainsString(e(__('course.my_course_body')), $main);
    }

    /** MYCOURSE-05 - A goal stored from before is not shown on the course page, real or sample. */
    #[Test]
    public function the_course_page_shows_no_goal(): void
    {
        $this->actingAs($this->enrolled(['goal_text' => 'To hold a whole sugya in my head']))
            ->get(self::MY_COURSE)->assertOk()
            ->assertDontSee('To hold a whole sugya in my head')
            ->assertDontSee('data-goal', false);

        auth()->logout();
        foreach (['/screens/my-course/not-started', '/screens/my-course/in-progress'] as $path) {
            $html = $this->screen($path);
            $this->assertStringNotContainsString('data-goal', $html, $path);
            $this->assertStringNotContainsString(e(__('course_sample.goal')), $html, $path);
        }
    }

    /** MYCOURSE-07 - An enrolled, signed-in student has My course in the top bar on every course page. */
    #[Test]
    public function an_enrolled_student_has_my_course_in_the_top_bar(): void
    {
        $link = '~<a[^>]*href="' . preg_quote(self::MY_COURSE, '~') . '"[^>]*>.*?</a>~s';
        $this->actingAs($this->enrolled());

        foreach (['/', '/privacy', '/contact', '/accessibility', '/my-course'] as $path) {
            $nav = $this->part('~<nav.*?</nav>~s', $this->screen($path), "top bar on $path");
            $this->assertSame(__('course.my_course_link'), $this->readable($this->part($link, $nav, "My course link on $path")));
        }
        // On My course itself the link says it is the page you are on.
        $nav = $this->part('~<nav.*?</nav>~s', $this->screen('/my-course'), 'top bar');
        $this->assertStringContainsString('aria-current="page"', $this->part($link, $nav, 'My course link'));
    }

    /** MYCOURSE-07 - Not enrolled, or not signed in: no My course in the top bar. */
    #[Test]
    public function no_my_course_in_the_top_bar_unless_enrolled(): void
    {
        $nav = fn () => $this->part('~<nav.*?</nav>~s', $this->screen('/'), 'top bar');

        $this->assertStringNotContainsString('href="' . self::MY_COURSE . '"', $nav());
        $this->actingAs(User::factory()->create());
        $this->assertStringNotContainsString('href="' . self::MY_COURSE . '"', $nav());
    }

    /** MYCOURSE-03 - The sample path: every unit in order, each with a paragraph, states told apart in words, none locked. */
    #[Test]
    public function the_sample_path_shows_every_unit_none_locked(): void
    {
        $main = $this->main($this->screen('/screens/my-course/in-progress'));
        $units = __('course_sample.units');
        $this->assertIsArray($units);
        $this->assertGreaterThanOrEqual(3, count($units));

        preg_match_all('~<li[^>]*data-unit[^>]*>.*?</li>~s', $main, $found);
        $this->assertCount(count($units), $found[0], 'the path does not show every unit');

        $states = [];
        foreach ($units as $i => $unit) {
            $item = $found[0][$i];
            $this->assertStringContainsString(e($unit['title']), $item, "unit $i is out of order or missing its title");
            $this->assertStringContainsString(e($unit['about']), $item, "unit $i shows no paragraph");
            $this->assertStringNotContainsString('<details', $item, 'the paragraph must be readable without clicking');
            $this->assertSame(1, preg_match('~data-unit-state="(done|current|ahead)"~', $item, $state), "unit $i has no state");
            $states[] = $state[1];
            // Done and You are here are said in words too, not only in color; a unit not
            // yet started carries no label at all (Avigail, 2026-12-22).
            $labels = [e(__('course.unit_done')), e(__('course.unit_current'))];
            if ($state[1] === 'ahead') {
                foreach ($labels as $label) {
                    $this->assertStringNotContainsString($label, $item, "unit $i, not started, carries a label");
                }
                $this->assertStringNotContainsString('data-unit-label', $item, "unit $i, not started, carries a label");
            } else {
                $this->assertSame(__('course.unit_' . $state[1]), $this->readable($this->part('~<[^>]*data-unit-label[^>]*>.*?</[a-z]+>~s', $item, "label of unit $i")));
            }
            $this->assertStringContainsString('href="' . self::COURSE . '/screens/lesson/sample"', $item, "unit $i does not open");
            $this->assertStringNotContainsStringIgnoringCase('locked', $item);
        }
        $this->assertSame(['done', 'current', 'ahead'], array_values(array_unique($states)), 'the in-progress path shows done, current and ahead units in that order');
    }

    /** MYCOURSE-04 - The real page shows no invented unit and no sample wording. */
    #[Test]
    public function the_real_page_shows_no_invented_unit(): void
    {
        $html = $this->actingAs($this->enrolled())->get(self::MY_COURSE)->assertOk()->getContent();

        $this->assertStringNotContainsString('data-unit', $html);
        $this->assertStringNotContainsString('data-path', $html);
        $this->assertStringNotContainsString('data-sample', $html);

        // Everything a person reads in the sample. The exercise type codes are
        // structure, not wording: "short" would match any real page using the word.
        $sample = [];
        $collect = function ($value, $key = null) use (&$collect, &$sample): void {
            if ($key === 'type') {
                return;
            }
            if (is_array($value)) {
                foreach ($value as $k => $v) {
                    $collect($v, $k);
                }
            } elseif (is_string($value)) {
                $sample[] = $value;
            }
        };
        $collect(Lang::get('course_sample'));
        $this->assertNotEmpty($sample, 'the sample wording file is missing');
        foreach ($sample as $text) {
            if (is_string($text) && mb_strlen($text) > 3) {
                $this->assertStringNotContainsString(e($text), $html, "sample wording on the real page: $text");
            }
        }
    }

    /** LESSON-01 - A lesson shows its place, its title, the video slot and the text. */
    #[Test]
    public function a_lesson_shows_its_place_title_video_and_text(): void
    {
        $lesson = __('course_sample.lessons.sample');
        $main = $this->main($this->screen('/screens/lesson/sample'));

        $place = $this->part('~<[^>]*data-lesson-place[^>]*>.*?</[a-z]+>~s', $main, 'lesson place');
        $this->assertSame(__('course.lesson_place', ['unit' => $lesson['unit'], 'lesson' => $lesson['number']]), $this->readable($place));
        $this->assertSame($lesson['title'], $this->readable($this->part('~<h1[^>]*>.*?</h1>~s', $main, 'lesson title')));
        $this->assertSame(__('course.lesson_intro'), $this->readable($this->part('~<[^>]*data-lesson-intro[^>]*>.*?</[a-z]+>~s', $main, 'what to do')));

        $slot = $this->part('~<div[^>]*data-video-slot.*?</div>~s', $main, 'video slot');
        $this->assertStringContainsString('data-video-empty', $slot, 'with no video set the slot shows an empty frame');
        $this->assertStringNotContainsString('<iframe', $slot);

        $text = $this->part('~<[^>]*data-lesson-text[^>]*>.*?</(section|div|article)>~s', $main, 'lesson text');
        $this->assertStringContainsString(e($lesson['text']), $text);

        $go = $this->part('~<a[^>]*data-main-action[^>]*>~', $main, 'start exercises');
        $this->assertStringContainsString('href="' . self::COURSE . '/screens/lesson/sample/exercise/1"', $go);
    }

    /** LESSON-01 - The video slot plays a video when one is set, in the same frame shape. */
    #[Test]
    public function the_video_slot_plays_a_set_video(): void
    {
        $filled = Blade::render('<x-course.video-slot url="https://player.example/v/1" :title="$t" />', ['t' => 'A lesson']);
        $empty = Blade::render('<x-course.video-slot :url="null" :title="$t" />', ['t' => 'A lesson']);

        $this->assertStringContainsString('<iframe', $filled);
        $this->assertStringContainsString('src="https://player.example/v/1"', $filled);
        $this->assertStringContainsString('title="A lesson"', $filled);
        $this->assertStringContainsString('data-video-empty', $empty);

        $shape = function (string $html): string {
            $tag = $this->part('~<div[^>]*data-video-slot[^>]*>~', $html, 'slot');

            return preg_match('~class="([^"]*)"~', $tag, $c) ? $c[1] : '';
        };
        $this->assertSame($shape($filled), $shape($empty), 'the empty frame is not the same shape as the video');
    }

    /** LESSON-02 - One exercise at a time, with where it stands, and back and next. */
    #[Test]
    public function exercises_come_one_at_a_time(): void
    {
        $total = count(__('course_sample.lessons.sample.exercises'));
        $this->assertSame(3, $total);
        $base = self::COURSE . '/screens/lesson/sample';

        for ($n = 1; $n <= $total; $n++) {
            $main = $this->main($this->screen("/screens/lesson/sample/exercise/$n"));

            $this->assertSame(1, substr_count($main, 'data-exercise'), "exercise $n shows more than one exercise");
            $step = $this->part('~<[^>]*data-step[^>]*>.*?</[a-z]+>~s', $main, 'step');
            $this->assertSame(__('course.exercise_step', ['current' => $n, 'total' => $total]), $this->readable($step));

            $back = $n === 1 ? "$base" : "$base/exercise/" . ($n - 1);
            $this->assertMatchesRegularExpression('~<a[^>]*href="' . preg_quote($back, '~') . '"[^>]*>~', $main, "exercise $n has no way back");

            if ($n < $total) {
                $this->assertMatchesRegularExpression('~<a[^>]*href="' . preg_quote("$base/exercise/" . ($n + 1), '~') . '"[^>]*>~', $main, "exercise $n has no next");
                $this->assertStringNotContainsString('<form', $main);
            } else {
                $form = $this->part('~<form[^>]*>~', $main, 'submit form');
                $this->assertStringContainsString('method="POST"', $form);
                $this->assertStringContainsString('action="' . "$base/feedback" . '"', $form);
            }
        }
    }

    /** LESSON-03 - A multiple-choice exercise has a right and a wrong verdict for each option, in words. */
    #[Test]
    public function multiple_choice_carries_a_verdict_in_words(): void
    {
        $exercise = __('course_sample.lessons.sample.exercises.0');
        $this->assertSame('choice', $exercise['type']);
        $main = $this->main($this->screen('/screens/lesson/sample/exercise/1'));

        preg_match_all('~<input[^>]*type="radio"[^>]*>~', $main, $radios);
        $this->assertCount(count($exercise['options']), $radios[0]);

        preg_match_all('~data-verdict="(right|wrong)"~', $main, $verdicts);
        $this->assertCount(count($exercise['options']), $verdicts[1], 'each option has its own verdict');
        $this->assertSame(1, count(array_keys($verdicts[1], 'right')), 'exactly one option is right');
        $this->assertStringContainsString(e(__('course.answer_right')), $main);
        $this->assertStringContainsString(e(__('course.answer_wrong')), $main);
    }

    /** LESSON-03, SCREENS-01 - The click-through can show an option picked: the correct one, or a wrong one. */
    #[Test]
    public function the_click_through_can_show_an_answer_picked(): void
    {
        $exercise = __('course_sample.lessons.sample.exercises.0');

        foreach ([$exercise['correct'], ($exercise['correct'] + 1) % count($exercise['options'])] as $picked) {
            $main = $this->main($this->screen("/screens/lesson/sample/exercise/1?picked=$picked"));
            preg_match_all('~<input[^>]*type="radio"[^>]*>~', $main, $radios);
            $checked = array_keys(array_filter($radios[0], fn ($tag) => str_contains($tag, ' checked')));
            $this->assertSame([$picked], $checked, "option $picked is not the one picked");
        }

        // Nothing is picked unless asked.
        $this->assertStringNotContainsString(' checked', $this->main($this->screen('/screens/lesson/sample/exercise/1')));
    }

    /** LESSON-03 - The real pages ignore the click-through's ?picked. */
    #[Test]
    public function real_pages_ignore_picked(): void
    {
        // The top bar and the page body, the parts any handling of ?picked would change.
        // Whole documents differ by Livewire's injected assets, which it adds to the
        // first page a test renders and not the second.
        $parts = fn (string $html) => [
            $this->part('~<nav.*?</nav>~s', $html, 'top bar'),
            $this->main($html),
        ];
        $this->actingAs($this->enrolled());
        foreach (['/my-course', '/'] as $path) {
            $this->assertSame($parts($this->screen($path)), $parts($this->screen($path . '?picked=0')), $path);
        }
    }

    /** LESSON-04 - A short answer has a one-line field, in-your-own-words a larger one, both following the writer's direction. */
    #[Test]
    public function written_answers_have_a_field_to_fit(): void
    {
        $short = $this->main($this->screen('/screens/lesson/sample/exercise/2'));
        $field = $this->part('~<input[^>]*type="text"[^>]*>~', $short, 'one-line field');
        $this->assertStringContainsString('dir="auto"', $field);
        $this->assertStringNotContainsString('<textarea', $short);

        $long = $this->main($this->screen('/screens/lesson/sample/exercise/3'));
        $box = $this->part('~<textarea[^>]*>~', $long, 'larger field');
        $this->assertStringContainsString('dir="auto"', $box);
        $this->assertSame(1, preg_match('~rows="(\d+)"~', $box, $rows));
        $this->assertGreaterThanOrEqual(4, (int) $rows[1]);

        // Each field has a label a screen reader reads out.
        foreach ([[$short, $field], [$long, $box]] as [$page, $tag]) {
            $this->assertSame(1, preg_match('~id="([^"]+)"~', $tag, $id));
            $this->assertStringContainsString('for="' . $id[1] . '"', $page);
        }
    }

    /** LESSON-05 - Submitting the last exercise shows feedback: my answer and the model answer, and the lesson done. */
    #[Test]
    public function feedback_compares_my_answer_with_the_model_answer(): void
    {
        $exercises = __('course_sample.lessons.sample.exercises');
        $written = array_values(array_filter($exercises, fn ($e) => $e['type'] !== 'choice'));

        foreach (['get', 'post'] as $method) {
            $main = $this->main($this->$method(self::COURSE . '/screens/lesson/sample/feedback')->assertOk()->getContent());

            preg_match_all('~<[^>]*data-feedback-item.*?data-model-answer[^>]*>.*?</[a-z]+>~s', $main, $items);
            $this->assertCount(count($written), $items[0], 'one comparison per written exercise');
            foreach ($written as $i => $exercise) {
                $this->assertStringContainsString(e($exercise['sample_answer']), $items[0][$i]);
                $this->assertStringContainsString(e($exercise['model_answer']), $items[0][$i]);
                $this->assertStringContainsString('data-your-answer', $items[0][$i]);
            }
            $this->assertStringContainsString(e(__('course.your_answer')), $main);
            $this->assertStringContainsString(e(__('course.model_answer')), $main);

            $done = $this->part('~<[^>]*data-lesson-done[^>]*>.*?</[a-z]+>~s', $main, 'lesson done');
            $this->assertStringContainsString(e(__('course.lesson_done')), $done);
        }
    }

    /** LESSON-06 - The first lesson asks how comfortable I feel, and which sugya I want to work on. */
    #[Test]
    public function the_first_lesson_is_an_introduction(): void
    {
        $intro = __('course_sample.lessons.intro');
        $this->assertSame(1, $intro['unit']);
        $this->assertSame(1, $intro['number']);

        $first = $this->main($this->screen('/screens/lesson/intro/exercise/1'));
        $this->assertStringContainsString(e(__('course.intro_comfort_question')), $first);
        // A self-check has no right answer.
        $this->assertStringNotContainsString('data-verdict', $first);

        $second = $this->main($this->screen('/screens/lesson/intro/exercise/2'));
        $this->assertStringContainsString(e(__('course.intro_sugya_question')), $second);

        // The goal (Avigail, 2026-12-22), in the student's own words, and optional.
        $third = $this->main($this->screen('/screens/lesson/intro/exercise/3'));
        $this->assertStringContainsString(e(__('course.intro_goal_question')), $third);
        $box = $this->part('~<textarea[^>]*>~', $third, 'goal field');
        $this->assertStringContainsString('dir="auto"', $box);
        $this->assertStringNotContainsString('required', $box);
        $this->assertStringContainsString(e(__('course.exercise_step', ['current' => 3, 'total' => 3])), $third);
    }

    /** LESSON-07 - The header shows the streak as a number when there is one, and nothing when there is none. */
    #[Test]
    public function the_header_shows_the_streak_only_when_there_is_one(): void
    {
        $streak = __('course_sample.streak');
        foreach (['/screens/my-course/in-progress', '/screens/lesson/sample'] as $path) {
            $nav = $this->part('~<nav.*?</nav>~s', $this->screen($path), 'header');
            $badge = $this->part('~<[^>]*data-streak[^>]*>.*?</[a-z]+>~s', $nav, "streak on $path");
            $this->assertSame(__('course.streak', ['count' => $streak]), $this->readable($badge));
        }

        $this->assertStringNotContainsString('data-streak', $this->screen('/screens/my-course/not-started'));
        $this->actingAs($this->enrolled())->get(self::MY_COURSE)->assertOk()->assertDontSee('data-streak', false);
    }

    /** FINISHED-01 - The finished page: what I did, the question, no program head, no goal quoted, and the tool. */
    #[Test]
    public function the_finished_page_hands_me_the_tool(): void
    {
        $main = $this->main($this->screen('/screens/finished'));

        $this->assertSame(__('course.finished_heading'), $this->readable($this->part('~<h1[^>]*>.*?</h1>~s', $main, 'heading')));
        $this->assertStringContainsString(e(__('course.finished_line')), $main);
        $this->assertDoesNotMatchRegularExpression('~\bmaster(ed|y)?\b|you have learned|you can now~i', $this->readable($main), 'the page claims the skills are mastered');
        $this->assertDoesNotMatchRegularExpression('~program head|head of (the )?program|rosh~i', $this->readable($main));

        // The goal written in the first lesson, shown back (Avigail, 2026-12-22).
        $goal = $this->part('~<[^>]*data-goal[^>]*>.*?</(blockquote|figure)>~s', $main, 'goal');
        $this->assertStringContainsString(e(__('course_sample.goal')), $goal);
        $this->assertStringContainsString('dir="auto"', $goal);
        $this->assertStringContainsString(e(__('course.finished_closer')), $main);
        $this->assertStringContainsString(e(__('course.finished_tool_heading')), $main);

        $this->part('~<div[^>]*data-video-slot~', $main, 'tool video slot');
        $tool = $this->part('~<a[^>]*data-main-action[^>]*>~', $main, 'open the tool');
        $this->assertStringContainsString('href="' . self::TOOL . '/', $tool, 'the tool link does not go to the tool address');
        $this->assertStringContainsString('data-button', $tool);
    }

    /** FINISHED-01 - With no goal written, no goal is shown and nobody is asked about one. */
    #[Test]
    public function with_no_goal_the_finished_page_shows_none(): void
    {
        $main = $this->main($this->screen('/screens/finished/no-goal'));

        $this->assertStringNotContainsString('data-goal', $main);
        $this->assertStringNotContainsString(e(__('course_sample.goal')), $main);
        $this->assertStringNotContainsString(e(__('course.finished_closer')), $main);
        $this->assertStringContainsString(e(__('course.finished_heading')), $main);
    }

    /** PLAIN-01 - The plain pages use the course heading part inside the plain-page column; wording unchanged. */
    #[Test]
    public function the_plain_pages_take_the_course_look(): void
    {
        $pages = ['/privacy' => 'privacy_heading', '/contact' => 'contact_heading', '/accessibility' => 'access_heading'];

        foreach ($pages as $path => $heading) {
            $main = $this->main($this->screen($path));

            $this->part('~<[^>]*data-plain-page[^>]*>~', $main, "plain-page column on $path");
            preg_match_all('~<h[1-3][^>]*>~', $main, $headings);
            $this->assertNotEmpty($headings[0]);
            foreach ($headings[0] as $tag) {
                $this->assertStringContainsString('data-heading', $tag, "a heading on $path is not drawn by the heading part");
            }
            $this->assertSame(__('course.' . $heading), $this->readable($this->part('~<h1[^>]*>.*?</h1>~s', $main, 'h1')));
        }
    }

    /** SCREENS-06 - The new templates type no words, use start and end, take links from route names, and draw arrows with the shared part. */
    #[Test]
    public function the_new_templates_are_ready_for_hebrew(): void
    {
        foreach (self::NEW_TEMPLATES as $path) {
            $this->assertFileExists(resource_path($path));
            $source = File::get(resource_path($path));
            $name = basename($path);

            // What is left once Blade, tags and attributes are gone is typed wording.
            $text = preg_replace([
                '~\{\{--.*?--\}\}~s', '~@php.*?@endphp~s', '~\{\{.*?\}\}~s', '~\{!!.*?!!\}~s',
                '~@[a-zA-Z]+(\s*(\((?:[^()]|(?2))*\)))?~', '~<[^>]*>~s', '~&[a-z]+;~',
            ], ' ', $source);
            $this->assertDoesNotMatchRegularExpression('~\p{L}{2,}~u', $text, "$name types words: " . trim($text));

            // Class names only: a word such as "right" in a data value is not a position.
            $this->assertDoesNotMatchRegularExpression(
                '~(?<![\w-])(-?m[lr]|p[lr]|border-[lr]|rounded-[lr]|rounded-[tb][lr]|left|right|scroll-[mp][lr])-[\w\[]|(?<![\w-])(text-left|text-right|float-left|float-right|border-l|border-r|rounded-l|rounded-r|space-x-reverse)(?![\w-])~',
                preg_replace('~\{\{--.*?--\}\}~s', '', $source),
                "$name writes a position as left or right",
            );
            $this->assertDoesNotMatchRegularExpression('~(href|action|src)="(/|https?:)~', $source, "$name types an address");
            $this->assertDoesNotMatchRegularExpression('~→|←|&rarr;|&larr;|&#8594;|&#8592;~u', $source, "$name draws its own arrow");
        }
    }

    /** Every wording key the screens read exists. */
    #[Test]
    public function every_screens_copy_key_exists(): void
    {
        $keys = ['sample_mark', 'screens_heading', 'screens_real_heading', 'my_course_how', 'my_course_started_heading',
            'my_course_link', 'continue_lesson', 'lesson_intro', 'intro_goal_question', 'finished_goal_label',
            'start_lesson_1', 'path_heading', 'unit_done', 'unit_current', 'open_unit',
            'lesson_place', 'lesson_text_heading', 'video_empty', 'start_exercises', 'exercise_step',
            'back', 'next', 'submit_answers', 'answer_right', 'answer_wrong', 'your_answer', 'model_answer',
            'feedback_heading', 'lesson_done', 'streak', 'intro_comfort_question', 'intro_sugya_question',
            'finished_heading', 'finished_line', 'finished_closer', 'finished_tool_heading', 'open_tool'];

        foreach ($keys as $key) {
            $this->assertTrue(Lang::has('course.' . $key), "missing lang key $key");
        }
        // A unit not yet started has no label (Avigail, 2026-12-22).
        $this->assertFalse(Lang::has('course.unit_ahead'), 'the Ahead label is still in the wording file');
        $this->assertFalse(Lang::has('course.my_course_goal_label'), 'the course page no longer shows a goal');
        foreach (['goal', 'streak', 'units', 'lessons.intro', 'lessons.sample'] as $key) {
            $this->assertTrue(Lang::has('course_sample.' . $key), "missing sample key $key");
        }

        foreach (array_merge(['/screens'], self::CLICK_THROUGH) as $path) {
            $this->assertDoesNotMatchRegularExpression('~\bcourse(_sample)?\.[a-z0-9_.]+\b~', $this->readable($this->screen($path)), "a raw key shows on $path");
        }
    }
}
