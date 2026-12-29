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
 * The sample has two lessons: "intro" (the first lesson, five questions) and
 * "sample" (lesson 8, three exercises: multiple choice, short answer, in your
 * own words). Both play the sample YouTube video, David's own public "How to Learn
 * Gemara Short Overview" (lang/en/course_sample.php). The course page
 * lists 25 sample lessons: in progress, lessons 1 to 7 are watched (lesson 6
 * with its exercises not done) and lesson 8 is current; in the "watched" state
 * lesson 8 is watched too, its exercises not done, and lesson 9 can be opened.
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
        '/screens/my-course/watched',
        '/screens/lesson/sample',
        '/screens/lesson/sample/ended',
        '/screens/lesson/intro/exercise/1',
        '/screens/lesson/intro/exercise/2',
        '/screens/lesson/intro/exercise/3',
        '/screens/lesson/intro/exercise/4',
        '/screens/lesson/intro/exercise/5',
        '/screens/lesson/intro/feedback',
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
        'views/components/course/sign.blade.php',
        'views/components/course/review-item.blade.php',
        'views/components/course/life-stage.blade.php',
        'views/components/course/pledge.blade.php',
    ];

    /** The sample course page in progress: 25 lessons, the current one, and the watched one whose exercises wait. */
    private const LESSONS = 25;
    private const CURRENT = 8;
    private const NOT_PRACTICED = 6;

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

    /** Every lesson box on a course page, in order, as HTML. */
    private function lessons(string $html): array
    {
        preg_match_all('~<li[^>]*data-lesson="\d+".*?</li>~s', $html, $found);

        return $found[0];
    }

    private function stateOf(string $item): string
    {
        $this->assertSame(1, preg_match('~data-lesson-state="([a-z-]+)"~', $item, $state), 'a lesson has no state');

        return $state[1];
    }

    /** The href of the first link carrying the attribute, or null. */
    private function hrefOf(string $attribute, string $html): ?string
    {
        return preg_match('~<a[^>]*\b' . $attribute . '\b[^>]*>~', $html, $tag) && preg_match('~href="([^"]*)"~', $tag[0], $href)
            ? $href[1] : null;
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

        // One lesson screen stands for every lesson; the first lesson's own screen stays
        // reachable, for its exercises' Back link, but is not listed (2026-12-22).
        $this->assertStringNotContainsString('href="' . self::COURSE . '/screens/lesson/intro"', $index);
        $this->screen('/screens/lesson/intro');

        // One lesson layout since 2026-12-24: the two layouts' screens are gone (LESSON-12).
        $this->assertStringNotContainsString('layout-two', $index);
    }

    /** SCREENS-08 - Every click-through student screen shows the signed-in top bar, marked sample, with no Sign in. */
    #[Test]
    public function the_click_through_shows_the_signed_in_top_bar(): void
    {
        $this->assertGuest();

        foreach (self::CLICK_THROUGH as $path) {
            $nav = $this->part('~<nav.*?</nav>~s', $this->screen($path), "top bar on $path");

            $student = $this->part('~<[^>]*data-preview-student[^>]*>.*?</span>\s*</span>~s', $nav, "sample name on $path");
            $this->assertStringContainsString(e(__('course_sample.student_name')), $student, $path);
            $tag = $this->part('~<[^>]*data-preview-tag[^>]*>.*?</[a-z]+>~s', $student, "sample mark on the name on $path");
            $this->assertSame(__('course.sample_mark'), $this->readable($tag));

            // My course opens the click-through's course page, never the real one.
            $this->assertSame(self::COURSE . '/screens/my-course/in-progress', $this->hrefOf('data-preview-my-course', $nav), "My course on $path");
            $this->assertStringNotContainsString('href="' . self::MY_COURSE . '"', $nav);

            // Sign out sends nothing.
            $out = $this->part('~<button[^>]*data-preview-sign-out[^>]*>.*?</button>~s', $nav, "Sign out on $path");
            $this->assertStringContainsString('type="button"', $out);
            $this->assertSame(__('course.sign_out'), $this->readable($out));
            $this->assertStringNotContainsString('/logout"', $nav);

            $this->assertStringNotContainsString(e(__('course.sign_in')), $nav, "$path offers Sign in");
        }

        // The list itself is not a student screen.
        $this->assertStringNotContainsString('data-preview-student', $this->screen('/screens'));
    }

    /** SCREENS-08 - A real page keeps its top bar: Sign in for a guest, and no sample name. */
    #[Test]
    public function real_pages_keep_their_top_bar(): void
    {
        foreach (['/', '/privacy'] as $path) {
            $nav = $this->part('~<nav.*?</nav>~s', $this->screen($path), "top bar on $path");
            $this->assertStringContainsString(e(__('course.sign_in')), $nav, $path);
            $this->assertStringNotContainsString('data-preview-student', $nav);
            $this->assertStringNotContainsString('data-preview-sign-out', $nav);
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
        $this->get(self::COURSE . '/screens/lesson/intro')->assertNotFound();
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
        $this->post(self::COURSE . '/screens/lesson/intro/feedback', ['pledge' => '1'])->assertOk();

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
        $continue = $this->part('~<a[^>]*data-start[^>]*>.*?</a>~s', $main, 'Continue learning');
        $this->assertSame(__('course.continue_lesson'), $this->readable($continue));
        // It opens the lesson I am at.
        $this->assertSame(self::COURSE . '/screens/lesson/sample', $this->hrefOf('data-start', $continue));
    }

    /** MYCOURSE-01 - The lesson I am at was watched and its exercises not done: Continue learning opens those exercises. */
    #[Test]
    public function after_watching_continue_learning_opens_the_exercises(): void
    {
        $main = $this->main($this->screen('/screens/my-course/watched'));
        $continue = $this->part('~<a[^>]*data-start[^>]*>.*?</a>~s', $main, 'Continue learning');

        $this->assertSame(__('course.continue_lesson'), $this->readable($continue));
        $this->assertSame(self::COURSE . '/screens/lesson/sample/exercise/1', $this->hrefOf('data-start', $continue));
    }

    /** MYCOURSE-01 - The click-through, with a first lesson: one primary action, Start, which opens the first lesson. */
    #[Test]
    public function with_a_first_lesson_there_is_one_action_start(): void
    {
        $main = $this->main($this->screen('/screens/my-course/not-started'));

        $this->assertStringContainsString(e(__('course.my_course_heading')), $main);
        $this->assertStringContainsString(e(__('course.my_course_how')), $main);
        $this->assertSame(1, substr_count($main, 'data-start'), 'there is not exactly one start action');
        $start = $this->part('~<a[^>]*data-start[^>]*>.*?</a>~s', $main, 'Start');
        $this->assertSame('Start', __('course.start_course'), 'the button reads Start (David, 2026-12-22)');
        $this->assertSame(__('course.start_course'), $this->readable($start));
        $this->assertStringContainsString('data-button', $start, 'Start is not drawn by the shared button');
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
        foreach (['/screens/my-course/not-started', '/screens/my-course/in-progress', '/screens/my-course/watched'] as $path) {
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

    /** MYCOURSE-07 - Not signed in: no My course in the top bar. Signed in on the course means enrolled (ENROLL-33). */
    #[Test]
    public function no_my_course_in_the_top_bar_unless_enrolled(): void
    {
        $nav = $this->part('~<nav.*?</nav>~s', $this->screen('/'), 'top bar');

        $this->assertStringNotContainsString('href="' . self::MY_COURSE . '"', $nav);
    }

    /** MYCOURSE-03 - The 25 sample lessons in order, no unit named; watched lessons are title-only with Review and an exercises button; later lessons cannot be opened. */
    #[Test]
    public function the_course_page_lists_every_lesson_in_order(): void
    {
        $main = $this->main($this->screen('/screens/my-course/in-progress'));
        $items = $this->lessons($main);
        $this->assertCount(self::LESSONS, $items, 'the course page does not list 25 lessons');
        $this->assertDoesNotMatchRegularExpression('~\bunits?\b~i', $this->readable($main), 'a unit is named');
        $this->assertStringNotContainsString('data-unit', $main);
        $about = e(__('course_sample.lesson_about'));

        foreach ($items as $i => $item) {
            $n = $i + 1;
            $this->assertStringContainsString('data-lesson="' . $n . '"', $item, "lesson $n is out of order");
            $this->assertStringContainsString(e(__('course_sample.lesson_title', ['number' => $n])), $item, "lesson $n has no title");
            $this->assertStringNotContainsStringIgnoringCase('locked', $item);
            $this->assertStringNotContainsString('<details', $item, 'a paragraph must be readable without clicking');
            $state = $this->stateOf($item);

            if ($n < self::CURRENT) {
                $this->assertSame('watched', $state, "lesson $n");
                // Title only, no "Done" (2026-12-22): Review and an exercises button.
                $this->assertStringNotContainsString($about, $item, "watched lesson $n shows its paragraph");
                $this->assertStringNotContainsString('data-lesson-label', $item, "watched lesson $n carries a label");
                $this->assertNotNull($this->hrefOf('data-review', $item), "watched lesson $n has no Review");
                $this->assertNotNull($this->hrefOf('data-exercises', $item), "watched lesson $n has no exercises button");
                $this->assertNull($this->hrefOf('data-open', $item), "watched lesson $n has Open");
                $this->assertSame(__('course.review_lesson'), $this->readable($this->part('~<a[^>]*data-review[^>]*>.*?</a>~s', $item, 'Review')));
            } elseif ($n === self::CURRENT) {
                $this->assertSame('current', $state);
                $this->assertSame(__('course.lesson_current'), $this->readable($this->part('~<[^>]*data-lesson-label[^>]*>.*?</[a-z]+>~s', $item, 'You are here')));
                $this->assertStringContainsString($about, $item);
                $this->assertSame(self::COURSE . '/screens/lesson/sample', $this->hrefOf('data-open', $item));
                $this->assertSame(__('course.open_lesson'), $this->readable($this->part('~<a[^>]*data-open[^>]*>.*?</a>~s', $item, 'Open')));
            } else {
                $this->assertSame('later', $state, "lesson $n");
                $this->assertStringContainsString($about, $item, "later lesson $n shows no paragraph");
                $this->assertStringNotContainsString('<a ', $item, "later lesson $n can be opened");
                $this->assertStringNotContainsString('data-lesson-label', $item);
            }
        }

        $this->assertSame('You are here', __('course.lesson_current'));
        $this->assertFalse(Lang::has('course.unit_done'), 'the Done label is still in the wording file (2026-12-22)');
    }

    /** MYCOURSE-03 - Above the list, one line counts the lessons completed out of all of them; a lesson counts once watched; no line on the real page with no lessons. */
    #[Test]
    public function a_line_above_the_list_counts_the_lessons_completed(): void
    {
        $this->assertSame(':done of :total completed', __('course.lessons_completed'));

        foreach (['not-started' => 0, 'in-progress' => 7, 'watched' => 8] as $state => $done) {
            $main = $this->main($this->screen('/screens/my-course/' . $state));
            $line = $this->part('~<[^>]*data-lessons-completed[^>]*>.*?</p>~s', $main, "completed line on $state");

            $this->assertSame("$done of 25 completed", $this->readable($line), $state);
            $this->assertSame(25, substr_count($main, 'data-lesson='), 'the total is not the number of lessons listed');
            $this->assertLessThan(strpos($main, 'data-lessons '), strpos($main, 'data-lessons-completed'), 'the line is not above the list');
        }

        $real = $this->actingAs($this->enrolled())->get(self::MY_COURSE)->assertOk()->getContent();
        $this->assertStringNotContainsString('data-lessons-completed', $real);
    }

    /** MYCOURSE-03 - Before I start, You are here is on the first lesson, and every other lesson is later. */
    #[Test]
    public function before_starting_you_are_here_is_on_the_first_lesson(): void
    {
        $items = $this->lessons($this->main($this->screen('/screens/my-course/not-started')));
        $this->assertCount(self::LESSONS, $items);

        $this->assertSame('current', $this->stateOf($items[0]));
        $this->assertStringContainsString('data-lesson-label', $items[0]);
        $this->assertSame(self::COURSE . '/screens/lesson/intro', $this->hrefOf('data-open', $items[0]));
        foreach (array_slice($items, 1) as $i => $item) {
            $this->assertSame('later', $this->stateOf($item), 'lesson ' . ($i + 2));
        }
    }

    /** MYCOURSE-09 - Watched, exercises not done: You are here stays, with Review and Do the exercises; only the next lesson opens. */
    #[Test]
    public function a_watched_lesson_with_exercises_waiting_keeps_you_are_here(): void
    {
        $items = $this->lessons($this->main($this->screen('/screens/my-course/watched')));
        $this->assertCount(self::LESSONS, $items);

        $current = $items[self::CURRENT - 1];
        $this->assertSame('current-watched', $this->stateOf($current));
        $this->assertSame(__('course.lesson_current'), $this->readable($this->part('~<[^>]*data-lesson-label[^>]*>.*?</[a-z]+>~s', $current, 'You are here')));
        $this->assertSame(self::COURSE . '/screens/lesson/sample', $this->hrefOf('data-review', $current));
        $this->assertSame(self::COURSE . '/screens/lesson/sample/exercise/1', $this->hrefOf('data-exercises', $current));
        $this->assertSame(__('course.do_exercises'), $this->readable($this->part('~<a[^>]*data-exercises[^>]*>.*?</a>~s', $current, 'Do the exercises')));
        $this->assertNull($this->hrefOf('data-open', $current));

        $next = $items[self::CURRENT];
        $this->assertSame('next', $this->stateOf($next));
        $this->assertNotNull($this->hrefOf('data-open', $next), 'the next lesson has no Open');
        $this->assertStringNotContainsString('data-lesson-label', $next);

        foreach (array_slice($items, self::CURRENT + 1) as $i => $item) {
            $this->assertSame('later', $this->stateOf($item));
            $this->assertStringNotContainsString('<a ', $item, 'lesson ' . (self::CURRENT + 2 + $i) . ' can be opened');
        }
    }

    /** MYCOURSE-10 - Practice once the exercises are done, Do the exercises until then. */
    #[Test]
    public function the_exercises_button_says_whether_i_did_them(): void
    {
        $this->assertSame('Do the exercises', __('course.do_exercises'));
        $this->assertSame('Practice', __('course.practice'));
        $items = $this->lessons($this->main($this->screen('/screens/my-course/in-progress')));
        $this->assertCount(self::LESSONS, $items);

        foreach (array_slice($items, 0, self::CURRENT - 1) as $i => $item) {
            $n = $i + 1;
            $button = $this->readable($this->part('~<a[^>]*data-exercises[^>]*>.*?</a>~s', $item, "exercises button on lesson $n"));
            $this->assertSame($n === self::NOT_PRACTICED ? __('course.do_exercises') : __('course.practice'), $button, "lesson $n");
            $this->assertStringContainsString('data-exercises-done="' . ($n === self::NOT_PRACTICED ? 'no' : 'yes') . '"', $item, "lesson $n");
        }
    }

    /** MYCOURSE-04 - The real page shows no invented lesson and no sample wording. */
    #[Test]
    public function the_real_page_shows_no_invented_lesson(): void
    {
        $html = $this->actingAs($this->enrolled())->get(self::MY_COURSE)->assertOk()->getContent();

        $this->assertStringNotContainsString('data-unit', $html);
        $this->assertStringNotContainsString('data-lesson=', $html);
        $this->assertStringNotContainsString('data-lessons', $html);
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

    /** LESSON-01 - A lesson shows its number and title with no unit, what to do, the video slot and the text under it. */
    #[Test]
    public function a_lesson_shows_its_number_title_video_and_text(): void
    {
        $lesson = __('course_sample.lessons.sample');
        $this->assertSame(self::CURRENT, $lesson['number']);
        $this->assertArrayNotHasKey('unit', $lesson);

        foreach (['/screens/lesson/sample', '/screens/lesson/sample/ended'] as $path) {
            $main = $this->main($this->screen($path));

            $place = $this->readable($this->part('~<[^>]*data-lesson-place[^>]*>.*?</[a-z]+>~s', $main, 'lesson number'));
            $this->assertSame(__('course.lesson_place', ['lesson' => $lesson['number']]), $place, $path);
            $this->assertDoesNotMatchRegularExpression('~\bunit\b~i', $place, "$path names a unit");
            $this->assertSame($lesson['title'], $this->readable($this->part('~<h1[^>]*>.*?</h1>~s', $main, 'lesson title')));
            $this->assertSame(__('course.lesson_intro'), $this->readable($this->part('~<[^>]*data-lesson-intro[^>]*>.*?</[a-z]+>~s', $main, 'what to do')));

            // The sample video, a YouTube ID, in the privacy-enhanced player, in the page itself.
            $slot = $this->part('~<div[^>]*data-video-slot.*?</div>~s', $main, 'video slot');
            $frame = $this->part('~<iframe[^>]*>~', $slot, 'video frame');
            $this->assertMatchesRegularExpression('~^[\w-]{11}$~', __('course_sample.video'), 'the sample video is not a YouTube video ID');
            $this->assertStringContainsString('src="https://www.youtube-nocookie.com/embed/' . __('course_sample.video') . '?', $frame, $path);
            $this->assertStringContainsString('title="' . e($lesson['title']) . '"', $frame);
            $this->assertStringNotContainsString('data-video-empty', $slot);

            $text = $this->part('~<[^>]*data-lesson-text[^>]*>.*?</(section|div|article)>~s', $main, 'lesson text');
            $this->assertStringContainsString(e($lesson['text']), $text);
            $this->assertGreaterThan(strpos($main, 'data-video-slot'), strpos($main, 'data-lesson-text'), "$path: the text is not under the video");
        }

        // The review names no unit either.
        $this->assertDoesNotMatchRegularExpression('~\bunit\b~i', $this->readable($this->main($this->screen('/screens/lesson/sample/feedback'))));
    }

    /**
     * The two Start the exercises buttons of a lesson page, in page order, each with its
     * place in the page, its words, its address and whether it is the main action.
     *
     * @return list<array{at: int, words: string, href: ?string, main: bool}>
     */
    private function startButtons(string $main): array
    {
        preg_match_all('~<a[^>]*\bdata-start-exercises\b[^>]*>.*?</a>~s', $main, $found, PREG_OFFSET_CAPTURE);

        return array_map(fn (array $a) => [
            'at' => $a[1],
            'words' => $this->readable($a[0]),
            'href' => $this->hrefOf('data-start-exercises', $a[0]),
            'main' => str_contains(substr($a[0], 0, strpos($a[0], '>')), 'data-main-action'),
        ], $found[0]);
    }

    /** LESSON-12 - A lesson: the video, Start the exercises, the text, Start the exercises; no button on the video; only the first is the main action. */
    #[Test]
    public function a_lesson_offers_the_exercises_under_the_video_and_under_the_text(): void
    {
        $exercises = self::COURSE . '/screens/lesson/sample/exercise/1';
        $main = $this->main($this->screen('/screens/lesson/sample'));
        $this->assertMatchesRegularExpression('~<div[^>]*data-video-end[^>]*\shidden[\s>]~', $main, 'Go to the exercises shows before the video ends');
        $this->assertStringNotContainsString('data-video-end', $this->part('~<div[^>]*data-video-slot.*?</div>~s', $main, 'video slot'), 'a button is on the video');

        $buttons = $this->startButtons($main);
        $this->assertCount(2, $buttons, 'a lesson has Start the exercises under the video and under the text');
        foreach ($buttons as $button) {
            $this->assertSame('Start the exercises', $button['words']);
            $this->assertSame($exercises, $button['href']);
        }
        $this->assertSame([true, false], array_column($buttons, 'main'), 'only the first button is the main action');
        $this->assertSame(1, preg_match_all('~<[^>]*\bdata-main-action\b~', $main), 'one main action on the page');

        $video = strpos($main, 'data-video-slot');
        $text = strpos($main, 'data-lesson-text');
        $this->assertTrue($video < $buttons[0]['at'] && $buttons[0]['at'] < $text && $text < $buttons[1]['at'],
            'the lesson is not video, Start the exercises, text, Start the exercises');

        // The first lesson: the same two buttons read Get started.
        $this->assertSame('Get started', __('course.get_started'));
        $first = $this->startButtons($this->main($this->screen('/screens/lesson/intro')));
        $this->assertSame(['Get started', 'Get started'], array_column($first, 'words'));
        $this->assertSame(array_fill(0, 2, self::COURSE . '/screens/lesson/intro/exercise/1'), array_column($first, 'href'));
        $this->assertSame([true, false], array_column($first, 'main'));

        // The two layouts' addresses are gone.
        $this->get(self::COURSE . '/screens/lesson/sample/layout-two')->assertNotFound();
        $this->get(self::COURSE . '/screens/lesson/sample/layout-two/ended')->assertNotFound();
    }

    /** LESSON-13 - The panel with Go to the exercises is under the video, hidden until the end; the click-through's end state shows it; no Rewatch; both Start buttons stay. */
    #[Test]
    public function at_the_end_of_the_video_go_to_the_exercises_is_under_it(): void
    {
        $this->assertSame('Go to the exercises', __('course.go_to_exercises'));
        $this->assertFalse(Lang::has('course.rewatch'), 'Rewatch is still in the wording file');
        $exercises = self::COURSE . '/screens/lesson/sample/exercise/1';
        $panelOf = fn (string $main) => $this->part('~<div[^>]*data-video-end[^>]*>.*?</div>~s', $main, 'end panel');

        foreach (['/screens/lesson/sample' => true, '/screens/lesson/sample/ended' => false] as $path => $hidden) {
            $page = $this->screen($path);
            $main = $this->main($page);
            $this->assertSame(1, substr_count($main, 'data-video-end'), $path);
            $panel = $panelOf($main);
            $opening = substr($panel, 0, strpos($panel, '>'));

            $this->assertSame($hidden, (bool) preg_match('~\shidden(\s|$)~', $opening), "$path: the panel is showing or hidden wrongly");
            $this->assertStringContainsString('role="status"', $opening, 'the panel is not announced politely');
            $this->assertSame(__('course.go_to_exercises'), $this->readable($this->part('~<a[^>]*data-go-exercises[^>]*>.*?</a>~s', $panel, 'Go to the exercises')));
            $this->assertSame($exercises, $this->hrefOf('data-go-exercises', $panel));
            $this->assertStringNotContainsString('data-rewatch', $main, "$path has a Rewatch");

            // Under the video, outside its slot, above the first Start the exercises.
            $slot = $this->part('~<div[^>]*data-video-slot.*?</div>~s', $main, 'video slot');
            $this->assertStringNotContainsString('data-video-end', $slot, 'the panel is on the video');
            $buttons = $this->startButtons($main);
            $this->assertCount(2, $buttons, $path);
            $this->assertSame([$exercises, $exercises], array_column($buttons, 'href'));
            $at = strpos($main, 'data-video-end');
            $this->assertTrue(strpos($main, 'data-video-slot') < $at && $at < $buttons[0]['at'], "$path: the panel is not between the video and the first button");
            $this->assertLessThan($buttons[1]['at'], strpos($main, 'data-lesson-text'), 'the second button is not under the text');

            // The page's own plain script asks YouTube's player script to say when the video ends.
            $this->assertStringContainsString('iframe_api', $page, "$path does not load the player script");
        }
    }

    /** LESSON-13, LESSON-01 - Nothing can be laid over a video: what is put inside the slot is not drawn. */
    #[Test]
    public function nothing_is_drawn_over_a_video(): void
    {
        foreach (['youtube="0BSgkiV3wVE"', 'url="https://player.example/v/1"', ':url="null"'] as $video) {
            $slot = Blade::render('<x-course.video-slot ' . $video . ' title="A lesson"><a href="#x">Over the video</a></x-course.video-slot>');
            $this->assertStringNotContainsString('Over the video', $slot, $video);
            $this->assertStringNotContainsString('data-video-end', $slot, $video);
        }
    }

    /** LESSON-01 - A YouTube video ID plays in the privacy-enhanced player, set up so the page can be told it ended; the frame is in the page, so it plays with no script. */
    #[Test]
    public function a_youtube_video_plays_in_the_privacy_enhanced_player(): void
    {
        $slot = Blade::render('<x-course.video-slot youtube="0BSgkiV3wVE" :title="$t" />', ['t' => 'A lesson']);
        $frame = $this->part('~<iframe[^>]*>~', $slot, 'video frame');
        $this->assertSame(1, preg_match('~src="([^"]*)"~', $frame, $src));
        $address = html_entity_decode($src[1]);

        $this->assertStringStartsWith('https://www.youtube-nocookie.com/embed/0BSgkiV3wVE?', $address);
        parse_str(parse_url($address, PHP_URL_QUERY), $query);
        $this->assertSame('1', $query['enablejsapi'] ?? null);
        $this->assertSame('0', $query['rel'] ?? null);
        $this->assertSame('1', $query['playsinline'] ?? null);
        $this->assertSame(request()->getSchemeAndHttpHost(), $query['origin'] ?? null);
        $this->assertStringContainsString('data-youtube-player', $frame);
        $this->assertStringContainsString('title="A lesson"', $frame);
        $this->assertStringContainsString('allowfullscreen', $frame);

        // Anything that is not a YouTube video ID is not sent to YouTube: the empty frame shows.
        $bad = Blade::render('<x-course.video-slot youtube="not an id" title="A lesson" />');
        $this->assertStringNotContainsString('<iframe', $bad);
        $this->assertStringContainsString('data-video-empty', $bad);

        // A page with no lesson video does not ask for YouTube's player script.
        $this->assertStringNotContainsString('iframe_api', $this->screen('/screens/my-course/in-progress'));
        $this->assertStringNotContainsString('iframe_api', $this->screen('/screens/finished'));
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

        // Each verdict carries its own mark: a check mark for right, a cross for wrong.
        preg_match_all('~<span[^>]*data-verdict="(right|wrong)".*?</span>~s', $main, $tags, PREG_SET_ORDER);
        $this->assertNotEmpty($tags);
        foreach ($tags as [$tag, $verdict]) {
            $this->assertStringContainsString('data-sign="' . ($verdict === 'right' ? 'check' : 'cross') . '"', $tag, "the $verdict verdict has no mark of its own");
        }
    }

    /** LESSON-03, LESSON-05 - The two marks are two different shapes, hidden from a screen reader, which reads the word beside them. */
    #[Test]
    public function the_two_marks_are_different_shapes(): void
    {
        $shapes = [];
        foreach (['check', 'cross'] as $kind) {
            $svg = Blade::render('<x-course.sign kind="' . $kind . '" />');
            $this->assertStringContainsString('data-sign="' . $kind . '"', $svg);
            $this->assertStringContainsString('aria-hidden="true"', $svg);
            $this->assertSame(1, preg_match('~<svg.*</svg>~s', $svg, $drawn), "no drawing for $kind");
            $shapes[$kind] = preg_replace('~\s*data-sign="[a-z]+"~', '', $drawn[0]);
        }
        $this->assertCount(2, array_unique($shapes), 'the two marks share a shape');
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

    /** LESSON-05 - The review opens with its sentence and lists every exercise: a mark, Correct and the picked answer for the right choice; no mark and no word for a written one, with my answer and the example answer. */
    #[Test]
    public function the_review_marks_every_exercise(): void
    {
        $exercises = __('course_sample.lessons.sample.exercises');
        $this->assertSame($exercises[0]['correct'], $exercises[0]['sample_picked'] ?? null, 'the sample review shows the right answer picked');
        $this->assertSame('Review your answers and compare your written responses with the examples.', __('course.feedback_lead'));
        $this->assertFalse(Lang::has('course.result_answered'), 'the Answered word is still in the wording file');

        foreach (['get', 'post'] as $method) {
            $main = $this->main($this->$method(self::COURSE . '/screens/lesson/sample/feedback')->assertOk()->getContent());
            $this->assertSame(__('course.feedback_heading'), $this->readable($this->part('~<h1[^>]*>.*?</h1>~s', $main, 'heading')));
            $lead = $this->part('~<[^>]*data-feedback-lead[^>]*>.*?</p>~s', $main, 'sentence under the heading');
            $this->assertSame(__('course.feedback_lead'), $this->readable($lead));
            $this->assertGreaterThan(strpos($main, '<h1'), strpos($main, 'data-feedback-lead'));
            $this->assertLessThan(strpos($main, 'data-feedback-item'), strpos($main, 'data-feedback-lead'));
            $this->assertStringNotContainsString('Answered', $this->readable($main));

            preg_match_all('~<section[^>]*data-feedback-item.*?</section>~s', $main, $items);
            $this->assertCount(count($exercises), $items[0], 'the review does not list every exercise');

            foreach ($exercises as $i => $exercise) {
                $item = $items[0][$i];
                $this->assertStringContainsString(e($exercise['question']), $item);

                if ($exercise['type'] === 'choice') {
                    $word = $this->readable($this->part('~<[^>]*data-result-word[^>]*>.*?</[a-z]+>~s', $item, "word on exercise $i"));
                    $this->assertStringContainsString('data-result="right"', $item);
                    $this->assertStringContainsString('data-sign="check"', $item);
                    $this->assertSame(__('course.answer_right'), $word);
                    $picked = $this->part('~<[^>]*data-picked-answer[^>]*>.*?</p>~s', $item, 'the answer I picked');
                    $this->assertSame(__('course.picked_option', ['option' => $exercise['options'][$exercise['sample_picked']]]), $this->readable($picked));
                } else {
                    $this->assertStringContainsString('data-result="answered"', $item);
                    $this->assertStringNotContainsString('data-sign', $item, 'a written answer carries a mark');
                    $this->assertStringNotContainsString('data-result-word', $item, 'a written answer carries a word');
                    $this->assertStringContainsString(e($exercise['sample_answer']), $this->part('~<[^>]*data-your-answer[^>]*>.*?</p>~s', $item, 'my answer'));
                    $this->assertStringContainsString(e($exercise['model_answer']), $this->part('~<[^>]*data-model-answer[^>]*>.*?</p>~s', $item, 'example answer'));
                }
            }
            $this->assertStringContainsString(e(__('course.your_answer')), $main);
            $this->assertStringContainsString(e(__('course.model_answer')), $main);

            $done = $this->part('~<[^>]*data-lesson-done[^>]*>.*?</p>~s', $main, 'lesson done');
            $this->assertStringContainsString(e(__('course.lesson_done')), $done);
            $this->assertStringContainsString('data-sign="check"', $done, 'Lesson complete! has no check mark');
        }
    }

    /** LESSON-05 - A wrong choice in the review: a cross, Not quite, and the right option. */
    #[Test]
    public function a_wrong_choice_in_the_review_shows_the_right_option(): void
    {
        $item = Blade::render('<x-course.review-item question="Which is an act?" kind="choice" :right="false" answer="An ox" correct-option="Goring" />');

        $this->assertStringContainsString('data-result="wrong"', $item);
        $this->assertStringContainsString('data-sign="cross"', $item);
        $this->assertSame(__('course.answer_wrong'), $this->readable($this->part('~<[^>]*data-result-word[^>]*>.*?</[a-z]+>~s', $item, 'word')));
        $this->assertStringContainsString(e(__('course.right_option', ['option' => 'Goring'])), $item);
        $this->assertSame('Your answer: :option', __('course.picked_option'));
        $picked = $this->part('~<[^>]*data-picked-answer[^>]*>.*?</p>~s', $item, 'the answer I picked');
        $this->assertSame('Your answer: An ox', $this->readable($picked));
        $this->assertLessThan(strpos($item, e(__('course.right_option', ['option' => 'Goring']))), strpos($item, 'data-picked-answer'), 'the right option comes before my answer');
    }

    /** LESSON-06 - The first lesson: five questions in order, stage of life, comfort, sugya, goal with its note, the pledge. */
    #[Test]
    public function the_first_lesson_asks_about_me(): void
    {
        $intro = __('course_sample.lessons.intro');
        $this->assertSame(1, $intro['number']);
        $step = fn (int $n) => e(__('course.exercise_step', ['current' => $n, 'total' => 5]));

        // 1. Stage of life, Enroll's wording and options, with the Other box; optional.
        $first = $this->main($this->screen('/screens/lesson/intro/exercise/1'));
        $this->assertStringContainsString($step(1), $first);
        // The sentence that introduces the five questions, above the first only.
        $this->assertSame("Before we dive into the method, let's take a moment to think about where you're starting and what you'd like to achieve.", __('course.intro_lead'));
        $lead = $this->part('~<[^>]*data-intro-lead[^>]*>.*?</p>~s', $first, 'sentence before the questions');
        $this->assertSame(__('course.intro_lead'), $this->readable($lead));
        $this->assertLessThan(strpos($first, 'data-exercise'), strpos($first, 'data-intro-lead'), 'the sentence is not above the first question');
        foreach (['/screens/lesson/intro/exercise/2', '/screens/lesson/sample/exercise/1'] as $other) {
            $this->assertStringNotContainsString('data-intro-lead', $this->screen($other), $other);
        }
        $stage = $this->part('~<fieldset[^>]*data-life-stage.*?</fieldset>~s', $first, 'stage of life');
        $this->assertStringContainsString(e(__('course.stage_label')), $stage);
        foreach (__('course.stage_options') as $value => $label) {
            $this->assertMatchesRegularExpression('~<input[^>]*type="radio"[^>]*value="' . $value . '"~', $stage, "no $value option");
            $this->assertStringContainsString(e($label), $stage);
        }
        $other = $this->part('~<input[^>]*type="text"[^>]*>~', $stage, 'Other box');
        $this->assertStringContainsString('dir="auto"', $other);
        $this->assertStringContainsString(e(__('course.stage_other_label')), $stage);
        $this->assertStringNotContainsString('required', $stage);
        // Enroll's own hooks stay Enroll's: app.css styles them.
        $this->assertStringNotContainsString('data-stage', $stage);
        $this->assertStringNotContainsString('data-when-other', $stage);

        // 2. Comfort, its wording as it was (Avigail, 2026-12-23); no answer is right or wrong.
        $second = $this->main($this->screen('/screens/lesson/intro/exercise/2'));
        $this->assertStringContainsString($step(2), $second);
        $this->assertSame('How comfortable do you feel analyzing a case in Gemara?', __('course.intro_comfort_question'));
        $this->assertSame(['Not yet', 'A little', 'Fairly', 'Very'], __('course.intro_comfort_options'));
        $this->assertStringContainsString(e(__('course.intro_comfort_question')), $second);
        $this->assertStringNotContainsString('data-verdict', $second);

        // 3. The sugya: optional.
        $third = $this->main($this->screen('/screens/lesson/intro/exercise/3'));
        $this->assertStringContainsString($step(3), $third);
        $this->assertSame("Is there a sugya you're particularly interested in? (optional)", __('course.intro_sugya_question'));
        $this->assertStringContainsString(e(__('course.intro_sugya_question')), $third);
        $this->assertStringNotContainsString('required', $this->part('~<input[^>]*type="text"[^>]*>~', $third, 'sugya field'));

        // 4. The goal: optional, with the note that it comes back at the end.
        $fourth = $this->main($this->screen('/screens/lesson/intro/exercise/4'));
        $this->assertStringContainsString($step(4), $fourth);
        $this->assertStringContainsString(e(__('course.intro_goal_question')), $fourth);
        $box = $this->part('~<textarea[^>]*>~', $fourth, 'goal field');
        $this->assertStringContainsString('dir="auto"', $box);
        $this->assertStringNotContainsString('required', $box);
        $noteTag = $this->part('~<[^>]*data-goal-note[^>]*>.*?</[a-z]+>~s', $fourth, 'goal note');
        $this->assertSame(__('course.intro_goal_note'), $this->readable($noteTag));
        $this->assertMatchesRegularExpression('~again at the end~i', __('course.intro_goal_note'));
        // The note is tied to the box, so a screen reader reads it with the question.
        $this->assertSame(1, preg_match('~id="([^"]+)"~', $noteTag, $noteId));
        $this->assertStringContainsString('aria-describedby="' . $noteId[1] . '"', $box);

        // 5. The pledge, Enroll's wording, a tick box needed to finish; the lesson submits from here.
        $fifth = $this->main($this->screen('/screens/lesson/intro/exercise/5'));
        $this->assertStringContainsString($step(5), $fifth);
        $pledge = $this->part('~<input[^>]*type="checkbox"[^>]*>~', $fifth, 'pledge tick box');
        $this->assertStringContainsString('required', $pledge);
        $this->assertStringContainsString(e(__('course.pledge_label')), $fifth);
        $form = $this->part('~<form[^>]*>~', $fifth, 'submit form');
        $this->assertStringContainsString('action="' . self::COURSE . '/screens/lesson/intro/feedback"', $form);
    }

    /** LESSON-06 - The first lesson has no example answers, so its review shows only Lesson complete!. */
    #[Test]
    public function the_first_lesson_review_shows_only_lesson_complete(): void
    {
        $main = $this->main($this->screen('/screens/lesson/intro/feedback'));
        $this->assertStringNotContainsString('data-feedback-item', $main);
        // No answers are listed, so nothing is said about comparing them (LESSON-05).
        $this->assertStringNotContainsString('data-feedback-lead', $main);
        $this->assertStringContainsString(e(__('course.lesson_done')), $main);
    }

    /** LESSON-11 - The sugya box shows an example, which is not an answer: the box itself is empty. */
    #[Test]
    public function the_sugya_box_shows_an_example(): void
    {
        $this->assertSame('For example: Moed Katan, daf bet, amud alef', __('course.intro_sugya_example'));
        $field = $this->part('~<input[^>]*type="text"[^>]*>~', $this->main($this->screen('/screens/lesson/intro/exercise/3')), 'sugya field');

        $this->assertStringContainsString('placeholder="' . e(__('course.intro_sugya_example')) . '"', $field);
        $this->assertDoesNotMatchRegularExpression('~\bvalue="[^"]+"~', $field, 'the example is filled in as an answer');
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

        // Reached only signed in, so it never offers Sign in (David, 2026-12-22).
        foreach (['/screens/finished', '/screens/finished/no-goal'] as $path) {
            $this->assertStringNotContainsString(e(__('course.sign_in')), $this->screen($path), "$path offers Sign in");
        }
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
            'start_course', 'path_heading', 'lessons_label', 'lesson_current', 'open_lesson', 'review_lesson', 'do_exercises', 'practice',
            'go_to_exercises', 'right_option', 'picked_option', 'feedback_lead', 'lessons_completed', 'get_started', 'intro_lead', 'intro_sugya_example', 'intro_goal_note', 'sign_out',
            'lesson_place', 'lesson_text_heading', 'video_empty', 'start_exercises', 'exercise_step',
            'back', 'next', 'submit_answers', 'answer_right', 'answer_wrong', 'your_answer', 'model_answer',
            'feedback_heading', 'lesson_done', 'streak', 'intro_comfort_question', 'intro_sugya_question',
            'finished_heading', 'finished_line', 'finished_closer', 'finished_tool_heading', 'open_tool'];

        foreach ($keys as $key) {
            $this->assertTrue(Lang::has('course.' . $key), "missing lang key $key");
        }
        // A unit not yet started has no label (Avigail, 2026-12-22).
        $this->assertFalse(Lang::has('course.unit_ahead'), 'the Ahead label is still in the wording file');
        $this->assertFalse(Lang::has('course.unit_current'), 'lessons, not units (2026-12-22)');
        $this->assertDoesNotMatchRegularExpression('~homework~i', implode(' ', array_filter(Lang::get('course'), 'is_string')), 'one word, exercises (2026-12-23)');
        $this->assertFalse(Lang::has('course.my_course_goal_label'), 'the course page no longer shows a goal');
        foreach (['goal', 'streak', 'student_name', 'lesson_title', 'lesson_about', 'lessons.intro', 'lessons.sample'] as $key) {
            $this->assertTrue(Lang::has('course_sample.' . $key), "missing sample key $key");
        }

        foreach (array_merge(['/screens'], self::CLICK_THROUGH) as $path) {
            $this->assertDoesNotMatchRegularExpression('~\bcourse(_sample)?\.[a-z0-9_.]+\b~', $this->readable($this->screen($path)), "a raw key shows on $path");
        }
    }
}
