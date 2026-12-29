<?php

namespace Tests\Feature\Spec;

use App\Models\Enrollment;
use App\Models\GemaraCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * docs/spec/course-landing.md
 *
 * Requests name the course address explicitly, because that is what selects
 * these routes. Assertions use the lang keys rather than quoting the copy, so
 * editing lang/en/course.php cannot break a test. Geometry, real colors and
 * loaded fonts need a browser and live in the browser suite: COURSE-10,
 * COURSE-14, COURSE-15 and the browser halves of 11, 17, 18, 19 and 21.
 */
class CourseLandingTest extends TestCase
{
    use RefreshDatabase;

    private const COURSE = 'http://course.localhost';
    private const TOOL = 'https://tool.example';
    private const TOOL_LINK = 'href="' . self::TOOL . '/gemara_cases/create"';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config()->set('course.tool_url', self::TOOL);
    }

    private function landing(): string
    {
        return $this->get(self::COURSE . '/')->assertOk()->getContent();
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

    /** COURSE-01 - The course address serves the landing page. */
    #[Test]
    public function the_course_address_serves_the_landing_page(): void
    {
        $this->get(self::COURSE . '/')
            ->assertOk()
            ->assertSee(__('course.supporting'))
            ->assertDontSee('We try to make learning Gemara accessible.');
    }

    /** COURSE-01 - Any other address still serves the tool's home page. */
    #[Test]
    public function any_other_address_still_serves_the_tool_home(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('We try to make learning Gemara accessible.')
            ->assertDontSee(__('course.supporting'));
    }

    /** COURSE-02 - The page says what the course does for me. */
    #[Test]
    public function the_main_heading_states_the_promise_and_carries_a_mark(): void
    {
        $html = $this->landing();

        $this->assertStringContainsString('images/course-logo.png', $html);

        $heading = $this->part('~<h1[^>]*>.*?</h1>~s', $html, 'main heading');
        $this->assertSame(__('course.promise'), $this->readable($heading), 'the heading no longer reads as one sentence');
        $this->assertStringContainsString('data-mark', $heading);
        $this->assertStringContainsString(e(__('course.promise_mark')), $heading);

        $this->assertStringContainsString(e(__('course.supporting')), $html);
    }

    /** COURSE-02 - A round badge sums up the course. */
    #[Test]
    public function a_badge_sums_up_the_course(): void
    {
        $badge = $this->part('~<[a-z]+[^>]*data-badge.*?</svg>~s', $this->landing(), 'badge');

        $this->assertStringContainsString(e(__('course.badge')), $badge);
    }

    /** COURSE-02 - A mark never changes the sentence, even when its words are not in it. */
    #[Test]
    public function a_mark_whose_words_are_missing_leaves_the_sentence_plain(): void
    {
        $marked = Blade::render('<x-course.mark text="One whole sentence." phrase="whole" />');
        $this->assertSame('One whole sentence.', $this->readable($marked));
        $this->assertStringContainsString('data-mark', $marked);

        $plain = Blade::render('<x-course.mark text="One whole sentence." phrase="absent words" />');
        $this->assertSame('One whole sentence.', $this->readable($plain));
        $this->assertStringNotContainsString('data-mark', $plain);
    }

    /** COURSE-03 - Enroll is the one primary action. */
    #[Test]
    public function enroll_leads_to_the_enroll_step_on_the_course_address(): void
    {
        $html = $this->get(self::COURSE . '/')
            ->assertSee(__('course.enroll'))
            ->assertSee('href="' . self::COURSE . '/enroll"', false)
            ->getContent();

        // For a guest with a script it opens the Enroll pop-up instead (ENROLL-40).
        $link = $this->part('~<a[^>]*href="' . preg_quote(self::COURSE, '~') . '/enroll"[^>]*>~', $html, 'Enroll link');
        $this->assertStringContainsString('data-enroll-open', $link);
    }

    /** COURSE-04 - The menu of every course page has a door to the tool, on the tool's address. */
    #[Test]
    public function the_menu_links_to_the_tool_on_the_tools_address(): void
    {
        foreach (['/', '/privacy', '/contact', '/accessibility'] as $path) {
            $html = $this->get(self::COURSE . $path)->assertOk()->getContent();
            $nav = $this->part('~<nav.*?</nav>~s', $html, "top bar on $path");

            $this->assertStringContainsString(self::TOOL_LINK, $nav, "no tool link in the menu on $path");
            $this->assertStringContainsString(e(__('course.use_tool')), $nav);
            $this->assertStringNotContainsString('href="' . self::COURSE . '/gemara_cases/create"', $html);
        }
    }

    /** COURSE-04 - The landing page has no tool button beside Enroll. */
    #[Test]
    public function the_landing_page_has_no_tool_button_beside_enroll(): void
    {
        $main = $this->part('~<main.*?</main>~s', $this->landing(), 'main area');

        $this->assertStringNotContainsString('/gemara_cases/create', $main);
    }

    /** COURSE-05 - The configured public example case is linked, on the tool's address. */
    #[Test]
    public function a_configured_public_example_case_is_linked(): void
    {
        $case = GemaraCase::factory()->create(['public' => true]);
        config()->set('course.example_case_id', $case->id);

        $this->get(self::COURSE . '/')
            ->assertOk()
            ->assertSee(__('course.example_case'))
            ->assertSee('href="' . self::TOOL . '/gemara_cases/' . $case->id . '"', false);
    }

    /** COURSE-05 - With no example case configured, the link goes to the public list. */
    #[Test]
    public function with_no_example_case_the_link_goes_to_the_public_list(): void
    {
        config()->set('course.example_case_id', null);

        $this->get(self::COURSE . '/')
            ->assertOk()
            ->assertSee('href="' . self::TOOL . '/gemara_cases?public=1"', false);
    }

    /** COURSE-05 - A private case is never linked, even if it is the configured one. */
    #[Test]
    public function a_private_example_case_falls_back_to_the_public_list(): void
    {
        $case = GemaraCase::factory()->create(['public' => false]);
        config()->set('course.example_case_id', $case->id);

        $this->get(self::COURSE . '/')
            ->assertOk()
            ->assertDontSee('/gemara_cases/' . $case->id . '"', false)
            ->assertSee('href="' . self::TOOL . '/gemara_cases?public=1"', false);
    }

    /** COURSE-05 - A configured case that no longer exists falls back to the public list. */
    #[Test]
    public function a_missing_example_case_falls_back_to_the_public_list(): void
    {
        config()->set('course.example_case_id', 999999);

        $this->get(self::COURSE . '/')
            ->assertOk()
            ->assertSee('href="' . self::TOOL . '/gemara_cases?public=1"', false);
    }

    /** COURSE-06 - Three numbered boxes, each with its number, a picture and its point. */
    #[Test]
    public function three_numbered_boxes_each_hold_a_number_a_picture_and_a_point(): void
    {
        $list = $this->part('~<ol[^>]*data-boxes.*?</ol>~s', $this->landing(), 'list of numbered boxes');
        $boxes = preg_split('~(?=<li[^>]*data-box)~', $list);
        array_shift($boxes);

        $this->assertCount(3, $boxes);

        foreach ($boxes as $i => $box) {
            $number = $i + 1;
            $this->assertStringContainsString('0' . $number, $this->readable($box), "box $number shows no number");
            $this->assertStringContainsString('data-picture', $box, "box $number has no picture");
            $this->assertStringContainsString(e(__('course.point_' . $number)), $box, "box $number has no point");
        }

        $this->assertStringContainsString(e(__('course.point_3_more')), $boxes[2]);
    }

    /** COURSE-07 - The method is explained on the page. */
    #[Test]
    public function the_method_section_is_on_the_page(): void
    {
        $this->get(self::COURSE . '/')
            ->assertSee('id="about-the-method"', false)
            ->assertSee(__('course.about_method_heading'))
            ->assertSee(__('course.about_method_body'));
    }

    /** COURSE-08 - The navigation offers About the method. */
    #[Test]
    public function the_navigation_links_to_the_method(): void
    {
        $nav = $this->part('~<nav.*?</nav>~s', $this->landing(), 'top bar');

        $this->assertStringContainsString('href="#about-the-method"', $nav);
    }

    /** COURSE-09 - A guest is offered Sign in. */
    #[Test]
    public function a_guest_is_offered_sign_in(): void
    {
        $this->get(self::COURSE . '/')
            ->assertSee(__('course.sign_in'))
            ->assertSee('href="' . self::COURSE . '/sign-in', false)
            ->assertDontSee('action="' . self::COURSE . '/logout"', false);
    }

    /** COURSE-09 - A signed-in user sees their name and a way to sign out. */
    #[Test]
    public function a_signed_in_user_sees_their_name_and_a_sign_out(): void
    {
        $user = User::factory()->create(['name' => 'Course Student']);

        $this->actingAs($user)
            ->get(self::COURSE . '/')
            ->assertSee('Course Student')
            ->assertSee(__('course.sign_out'))
            ->assertSee('action="' . self::COURSE . '/logout"', false)
            ->assertDontSee('href="' . self::COURSE . '/sign-in', false);
    }

    /** COURSE-11 - The slot shows what is configured, and keeps the frame's own attributes. */
    #[Test]
    public function the_slot_shows_what_is_configured(): void
    {
        config()->set('course.landing_video_url', 'https://video.example/embed/abc');

        $slot = $this->part('~<[a-z]+[^>]*data-slot.*?</iframe>~s', $this->landing(), 'slideshow slot');

        $this->assertStringContainsString('src="https://video.example/embed/abc"', $slot);
        $this->assertStringContainsString('title="' . e(__('course.page_title')) . '"', $slot);
        $this->assertStringContainsString('loading="lazy"', $slot);
    }

    /** COURSE-11 - No panel without an address, and the rest of the page is unchanged. */
    #[Test]
    public function no_slot_without_an_address(): void
    {
        config()->set('course.landing_video_url', null);

        $this->get(self::COURSE . '/')
            ->assertOk()
            ->assertDontSee('<iframe', false)
            ->assertDontSee('data-slot', false)
            ->assertSee(__('course.supporting'))
            ->assertSee(__('course.enroll'))
            ->assertSee('data-boxes', false);
    }

    /** COURSE-12 - Signing in from the course returns to the course. */
    #[Test]
    public function signing_in_from_the_course_returns_to_the_course(): void
    {
        $user = User::factory()->create(['password' => 'a-good-password']);

        // The course's own sign-in page (docs/spec/course-signin.md).
        $this->get(self::COURSE . '/sign-in')->assertOk();

        $this->post(self::COURSE . '/sign-in', ['email' => $user->email, 'password' => 'a-good-password'])
            ->assertRedirect(self::COURSE);

        $this->assertAuthenticatedAs($user);
    }

    /** COURSE-13 - An enrolled student is not asked to enroll again. */
    #[Test]
    public function an_enrolled_student_is_not_asked_to_enroll_again(): void
    {
        $this->actingAs(Enrollment::factory()->create()->user)
            ->get(self::COURSE . '/')
            ->assertSee(__('course.go_to_my_course'))
            ->assertSee('href="' . self::COURSE . '/my-course"', false)
            ->assertDontSee('href="' . self::COURSE . '/enroll"', false);
    }

    /** COURSE-13 - Signed in on the course address means enrolled (ENROLL-33), so Enroll is replaced at once. */
    #[Test]
    public function someone_signed_in_is_enrolled_and_offered_my_course(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(self::COURSE . '/')
            ->assertSee(__('course.go_to_my_course'))
            ->assertDontSee('href="' . self::COURSE . '/enroll"', false);
    }

    /** COURSE-16 - Every course page ends with a footer naming the site. */
    #[Test]
    public function every_course_page_ends_with_a_footer_naming_the_site(): void
    {
        $pages = [
            '/' => $this->get(self::COURSE . '/'),
            '/privacy' => $this->get(self::COURSE . '/privacy'),
            // A guest's page: signed in on the course means enrolled (ENROLL-33).
            '/enroll' => $this->get(self::COURSE . '/enroll'),
            '/my-course' => $this->actingAs(Enrollment::factory()->create()->user)->get(self::COURSE . '/my-course'),
        ];

        foreach ($pages as $path => $response) {
            $html = $response->assertOk()->getContent();
            $footer = $this->part('~<footer.*?</footer>~s', $html, "footer on $path");

            $this->assertStringContainsString(e(__('course.footer_name')), $footer);
            $this->assertGreaterThan(strpos($html, '</main>'), strpos($html, '<footer'), "the footer is not after the page on $path");
        }
    }

    /** COURSE-17 - Every question from the wording file is shown, at most eight, and every one starts closed. */
    #[Test]
    public function every_question_is_shown_and_starts_closed(): void
    {
        $pairs = __('course.faq');
        $this->assertIsArray($pairs);
        $this->assertNotEmpty($pairs);
        $this->assertLessThanOrEqual(8, count($pairs), 'the wording file holds more than eight questions');

        preg_match_all('~<details[^>]*>.*?</details>~s', $this->landing(), $found);
        $this->assertCount(count($pairs), $found[0]);

        foreach (array_values($pairs) as $i => $pair) {
            $details = $found[0][$i];
            $summary = $this->part('~<summary.*?</summary>~s', $details, 'question ' . ($i + 1));

            $this->assertSame($pair['q'], $this->readable($summary));
            $this->assertStringContainsString(e($pair['a']), $details);
            $this->assertSame(0, preg_match('~^<details[^>]*\sopen~', $details), 'question ' . ($i + 1) . ' starts open');
        }
    }

    /** COURSE-17 - The page shows however many questions the wording file holds. */
    #[Test]
    public function the_page_follows_the_wording_file_when_a_question_is_added(): void
    {
        $pairs = __('course.faq');
        $pairs[] = ['q' => 'One more question?', 'a' => 'One more answer.'];
        Lang::addLines(['course.faq' => $pairs], 'en');

        $html = $this->landing();

        $this->assertSame(count($pairs), substr_count($html, '<details'));
        $this->assertStringContainsString('One more answer.', $html);
    }

    /** COURSE-18 - One palette: templates name colors, fonts and shapes, and never write a raw value. */
    #[Test]
    public function course_templates_use_only_named_colors_fonts_and_shapes(): void
    {
        $theme = $this->part('~@theme\s*\{.*?\n\}~s', File::get(resource_path('css/app.css')), 'theme block');

        foreach (['paper', 'ink', 'act', 'conditions', 'ruling', 'wash', 'card', 'line'] as $name) {
            $this->assertStringContainsString("--color-$name:", $theme, "the theme has no color named $name");
        }
        foreach (['oxblood', 'oak', 'linen'] as $old) {
            $this->assertStringNotContainsString("--color-$old:", $theme, "the old color $old is still in the theme");
        }

        $templates = array_merge(
            File::allFiles(resource_path('views/course')),
            File::allFiles(resource_path('views/components/course')),
            [new \SplFileInfo(resource_path('views/layouts/course.blade.php'))],
        );

        // The six pages, the layout and at least the six shared parts.
        $this->assertGreaterThanOrEqual(13, count($templates));

        $raw = [
            'a color code' => '~#[0-9a-fA-F]{3,8}\b|rgba?\(|hsla?\(~',
            'an old color name' => '~\b(oxblood|oak|linen)\b~',
            'a one-off value in square brackets' => '~\b[a-z-]+-\[[^\]]+\]~',
            'a stock Tailwind color' => '~\b(bg|text|border|fill|stroke|ring|from|to|via|decoration)-(white|black|gray|slate|zinc|neutral|stone|red|orange|amber|yellow|green|emerald|teal|blue|indigo|purple|pink|rose)\b~',
            'a stock corner size' => '~\brounded(-[trblse]{1,2})?(-(sm|md|lg|xl|2xl|3xl))?(?=[\s"\'])~',
            'a font family' => '~font-family|\bfont-(sans|serif|mono)\b~',
            'an inline style' => '~\sstyle="~',
        ];

        foreach ($templates as $file) {
            // Comments are never sent to the browser, and their prose is not styling.
            $source = preg_replace('~\{\{--.*?--\}\}~s', '', File::get($file->getPathname()));
            foreach ($raw as $what => $pattern) {
                $this->assertSame(0, preg_match($pattern, $source, $hit), basename($file->getPathname()) . " writes $what: " . ($hit[0] ?? ''));
            }
        }
    }

    /** COURSE-19 - Nothing is loaded from a font service. */
    #[Test]
    public function no_course_page_asks_a_font_service_for_anything(): void
    {
        foreach (['/', '/privacy', '/contact', '/accessibility'] as $path) {
            $html = $this->get(self::COURSE . $path)->assertOk()->getContent();

            $this->assertStringNotContainsStringIgnoringCase('fonts.googleapis', $html);
            $this->assertStringNotContainsStringIgnoringCase('fonts.gstatic', $html);
        }

        $css = File::get(resource_path('css/app.css'));
        $this->assertStringNotContainsStringIgnoringCase('fonts.googleapis', $css);
        $this->assertSame(1, preg_match('~@import\s+[\'"]@fontsource~', $css), 'the style file imports no self-hosted font');
        $this->assertSame(1, preg_match('~--font-display:~', $css), 'the theme names no heading font');
        $this->assertSame(1, preg_match('~--font-body:~', $css), 'the theme names no text font');
    }

    /** COURSE-20 - The closing line repeats the invitation, and only it and the headline are marked. */
    #[Test]
    public function the_closing_panel_holds_the_marked_closing_line_and_enroll(): void
    {
        $html = $this->landing();
        $closing = $this->part('~<section[^>]*data-closing.*?</section>~s', $html, 'closing panel');
        $line = $this->part('~<h2[^>]*>.*?</h2>~s', $closing, 'closing line');

        $this->assertSame(__('course.closing'), $this->readable($line));
        $this->assertStringContainsString('data-mark', $line);
        $this->assertStringContainsString(e(__('course.closing_mark')), $line);
        $this->assertStringContainsString('href="' . self::COURSE . '/enroll"', $closing);

        $about = $this->part('~<section[^>]*id="about-the-method".*?</section>~s', $html, 'About the method section');
        $this->assertStringNotContainsString('data-mark', $about);
        $this->assertSame(2, substr_count($html, 'data-mark'), 'only the headline and the closing line carry a mark');
    }

    /** COURSE-21 - Buttons share one shape: every one is drawn by the same part. */
    #[Test]
    public function every_button_is_drawn_by_the_shared_button(): void
    {
        $landing = $this->landing();
        $enroll = $this->get(self::COURSE . '/enroll')->assertOk()->getContent();
        $signedIn = $this->actingAs(User::factory()->create())->get(self::COURSE . '/privacy')->assertOk()->getContent();
        preg_match('~<dialog[^>]*data-signin-dialog.*?</dialog>~s', $landing, $dialog);

        $buttons = [
            'Enroll on the landing page' => $this->part('~<a[^>]*href="' . preg_quote(self::COURSE, '~') . '/enroll"[^>]*>~', $landing, 'Enroll link'),
            'Sign in' => $this->part('~<a[^>]*href="' . preg_quote(self::COURSE, '~') . '/sign-in[^"]*"[^>]*>~', $landing, 'Sign in link'),
            'Sign out' => $this->part('~<form[^>]*/logout"[^>]*>.*?<button[^>]*>~s', $signedIn, 'Sign out button'),
            'the enroll submit' => $this->part('~<main.*<button[^>]*type="submit"[^>]*>~s', $enroll, 'enroll submit button'),
            'the pop-up\'s Sign in' => $this->part('~<button[^>]*type="submit"[^>]*>~', $dialog[0] ?? '', 'pop-up submit button'),
        ];

        foreach ($buttons as $what => $tag) {
            $this->assertStringContainsString('data-button', $tag, "$what is not drawn by the shared button");
        }
    }

    /** The enroll and sign-in steps exist only on the course address. */
    #[Test]
    public function the_course_routes_do_not_exist_on_other_addresses(): void
    {
        $this->get('/enroll')->assertNotFound();
        $this->get('/sign-in')->assertNotFound();
    }

    /** Every piece of copy the templates read exists, so nothing renders as a raw key. */
    #[Test]
    public function every_copy_key_exists(): void
    {
        $keys = ['promise', 'promise_mark', 'supporting', 'badge', 'enroll', 'use_tool', 'example_case', 'how_heading',
            'point_1', 'point_2', 'point_3', 'point_3_more', 'about_method_heading', 'about_method_body',
            'faq_heading', 'faq', 'closing', 'closing_mark', 'footer_name',
            'sign_in', 'sign_out', 'contact', 'about_method_link', 'meta_description',
            'go_to_my_course', 'privacy_link', 'accessibility_link',
            'enroll_heading', 'enroll_welcome', 'stage_label', 'stage_options', 'stage_other_label',
            'pledge_label', 'pledge_required_mark', 'intake_submit',
            'name_label', 'email_label', 'password_label', 'password_confirmation_label',
            'google_button', 'or_email', 'have_account', 'close_label',
            'reset_heading', 'reset_intro', 'reset_send', 'reset_sent', 'reset_new_heading', 'reset_save',
            'reset_done', 'reset_link_invalid', 'reset_ask_again',
            'data_line', 'register_notice', 'notice_link',
            'signin_heading', 'signin_welcome', 'signin_password_label', 'remember_label', 'forgot_password',
            'no_account', 'enroll_for_free', 'signin_failed', 'signin_google_account', 'signin_password_required',
            'menu_label', 'pledge_required', 'stage_too_long',
            'name_required', 'email_invalid', 'email_taken', 'password_too_short', 'passwords_differ',
            'my_course_heading', 'my_course_body',
            'privacy_heading', 'privacy_effective', 'privacy_who', 'privacy_collected', 'privacy_required',
            'privacy_recipients', 'privacy_not_sold', 'privacy_tracking', 'privacy_rights', 'privacy_minors',
            'privacy_under_13', 'privacy_retention', 'privacy_changes',
            'contact_heading', 'contact_who', 'contact_purposes',
            'access_heading', 'access_measures', 'access_not_reviewed', 'access_contact', 'access_updated'];

        foreach ($keys as $key) {
            $this->assertTrue(Lang::has('course.' . $key), "missing lang key $key");
        }

        // A mark only shows when its words are part of the sentence it marks.
        $this->assertStringContainsString(__('course.promise_mark'), __('course.promise'));
        $this->assertStringContainsString(__('course.closing_mark'), __('course.closing'));

        // No page shows a raw key.
        foreach (['/', '/privacy', '/contact', '/accessibility'] as $path) {
            $this->assertDoesNotMatchRegularExpression('~\bcourse\.[a-z0-9_]+\b~', $this->readable($this->get(self::COURSE . $path)->getContent()), "a raw key shows on $path");
        }
    }

    /** COURSE-22 - The course is called How to Learn Gemara: the tab, the shared-link title and the video frame's title. */
    #[Test]
    public function the_course_is_called_how_to_learn_gemara(): void
    {
        config()->set('course.landing_video_url', 'https://video.example/embed/abc');
        $page = $this->landing();

        // The tab, whole: the name, a dash, the site's name setting (base layout).
        $this->assertSame(1, preg_match('~<title>(.*?)</title>~s', $page, $tab), 'no tab title');
        $this->assertSame('How to Learn Gemara - ' . config('app.name'), html_entity_decode(trim($tab[1]), ENT_QUOTES));

        $this->assertSame(1, preg_match('~<meta property="og:title" content="([^"]*)"~', $page, $shared), 'no shared-link title');
        $this->assertSame('How to Learn Gemara', html_entity_decode($shared[1], ENT_QUOTES));

        $frame = $this->part('~<iframe[^>]*>~', $page, 'video frame');
        $this->assertSame(1, preg_match('~title="([^"]*)"~', $frame, $title));
        $this->assertSame('How to Learn Gemara', html_entity_decode($title[1], ENT_QUOTES));

        $this->assertStringNotContainsString('Analytic Skillset Course', $page);
    }

    /** COURSE-23 - The wording at the top of the page, exactly as approved on 2026-12-27; the headline and the third box unchanged. */
    #[Test]
    public function the_top_of_the_page_uses_the_approved_wording(): void
    {
        $supporting = 'A free five-week course. Learn the method through two-minute daily videos and practice on real Gemara cases.';
        $audience = "Whether you're new to Gemara or have been learning for years, this course is for you.";

        $this->assertSame('Learn to analyze a case in Gemara the way an expert does.', __('course.promise'));
        $this->assertSame($supporting, __('course.supporting'));
        $this->assertSame($audience, __('course.audience'));
        $this->assertSame('FREE · FIVE WEEKS · DAILY PRACTICE', __('course.badge'));
        $this->assertSame('Watch a two-minute lesson.', __('course.point_1'));
        $this->assertSame("Practice what you've learned on real Gemara cases.", __('course.point_2'));
        $this->assertSame('Keep using it.', __('course.point_3'));

        // With a video or without: the line under the headline, then the second line, then Enroll.
        foreach ([null, 'https://video.example/embed/abc'] as $video) {
            config()->set('course.landing_video_url', $video);
            $main = $this->readable($this->part('~<main.*?</main>~s', $this->landing(), 'main area'));
            $at = fn (string $words) => mb_strpos($main, $words);
            $this->assertNotFalse($at($supporting), 'the line under the headline is not on the page');
            $this->assertNotFalse($at($audience), 'the second line is not on the page');
            $this->assertGreaterThan($at(__('course.promise')), $at($supporting));
            $this->assertGreaterThan($at($supporting), $at($audience), 'the second line is not under the first');
            $this->assertGreaterThan($at($audience), $at(__('course.enroll')), 'the second line is not before Enroll');
        }
    }

    /** COURSE-24 - With a video: the headline, the line, the second line, Enroll, the example link, the video; no Enroll under it; one badge. */
    #[Test]
    public function with_a_video_enroll_comes_before_it(): void
    {
        config()->set('course.landing_video_url', 'https://video.example/embed/abc');

        $html = $this->landing();
        $hero = $this->part('~<section[^>]*data-hero.*?</section>~s', $html, 'top of the page');
        $enroll = 'href="' . self::COURSE . '/enroll"';
        $this->assertSame(1, substr_count($hero, $enroll), 'the top of the page does not have exactly one Enroll link');

        $order = [
            'the headline' => strpos($hero, '<h1'),
            'the line under it' => strpos($hero, e(__('course.supporting'))),
            'the second line' => strpos($hero, e(__('course.audience'))),
            'the Enroll link' => strpos($hero, $enroll),
            'the example link' => strpos($hero, e(__('course.example_case'))),
            'the video panel' => strpos($hero, 'data-slot'),
            'the badge' => strpos($hero, 'data-badge'),
        ];

        $before = null;
        foreach ($order as $what => $place) {
            $this->assertNotFalse($place, "$what is not at the top of the page");
            if ($before !== null) {
                $this->assertGreaterThan($order[$before], $place, "$what comes before $before");
            }
            $before = $what;
        }
        $this->assertSame(1, substr_count($html, 'data-badge'), 'the badge is not drawn exactly once');
    }

    /** COURSE-24 - With no video: the badge is beside the headline, as before, and there is no panel. */
    #[Test]
    public function without_a_video_the_badge_stays_beside_the_headline(): void
    {
        config()->set('course.landing_video_url', null);

        $hero = $this->part('~<section[^>]*data-hero.*?</section>~s', $this->landing(), 'top of the page');

        $this->assertStringContainsString('data-badge', $hero);
        $this->assertStringNotContainsString('data-slot', $hero);
        $this->assertSame(1, substr_count($hero, 'href="' . self::COURSE . '/enroll"'), 'the top of the page has more than one Enroll link');
    }

    /** COURSE-26 - The top bar offers Enroll to a visitor, beside Sign in; not on the enroll page, and not to anyone signed in. */
    #[Test]
    public function the_top_bar_offers_enroll_to_a_visitor(): void
    {
        $enroll = '~<a[^>]*href="' . preg_quote(self::COURSE, '~') . '/enroll"[^>]*>.*?</a>~s';
        $nav = fn (string $html) => $this->part('~<nav.*?</nav>~s', $html, 'top bar');

        foreach (['/', '/privacy', '/sign-in'] as $path) {
            $bar = $nav($this->get(self::COURSE . $path)->assertOk()->getContent());
            $link = $this->part($enroll, $bar, "Enroll in the top bar on $path");
            $this->assertSame(__('course.enroll_top'), $this->readable($link));
            $this->assertStringContainsString('data-button', $link);
            // The sign-in page has no pop-ups (SIGNIN-21): there Enroll is the plain link.
            $this->assertSame($path !== '/sign-in', str_contains($link, 'data-enroll-open'), "Enroll in the top bar on $path: pop-up or plain link is wrong");
        }

        $this->assertSame(0, preg_match($enroll, $nav($this->get(self::COURSE . '/enroll')->assertOk()->getContent())), 'the enroll page offers Enroll in its top bar');

        $signedIn = $this->actingAs(User::factory()->create())->get(self::COURSE . '/privacy')->assertOk()->getContent();
        $this->assertSame(0, preg_match($enroll, $nav($signedIn)), 'someone signed in is offered Enroll in the top bar');
    }

    /** COURSE-25 - Each numbered box marks its picture and its point, so the browser suite can measure them on a phone. */
    #[Test]
    public function each_numbered_box_marks_its_picture_and_its_point(): void
    {
        $list = $this->part('~<ol[^>]*data-boxes.*?</ol>~s', $this->landing(), 'list of numbered boxes');

        $this->assertSame(3, substr_count($list, 'data-picture'));
        $this->assertSame(3, substr_count($list, 'data-point'));
    }

    /** COURSE-15 - Signed in with a My course link: a My course button for the phone's top bar, before the menu, and one Sign out, inside the menu's part of the page. */
    #[Test]
    public function signed_in_the_top_bar_holds_my_course_for_a_phone_and_sign_out_in_the_menu(): void
    {
        $html = $this->actingAs(Enrollment::factory()->create()->user)->get(self::COURSE . '/privacy')->assertOk()->getContent();
        $nav = $this->part('~<nav.*?</nav>~s', $html, 'top bar');

        $phone = $this->part('~<a[^>]*data-my-course-phone[^>]*>.*?</a>~s', $nav, 'My course for a phone');
        $this->assertSame(__('course.my_course_link'), $this->readable($phone));
        $this->assertStringContainsString('href="' . self::COURSE . '/my-course"', $phone);
        $this->assertStringContainsString('data-button', $phone);

        $this->assertSame(1, substr_count($nav, '/logout"'), 'the top bar does not hold exactly one Sign out');
        $menu = $this->part('~<div[^>]*id="course-menu".*?</form>\s*</div>~s', $nav, 'menu ending with Sign out');
        $this->assertStringContainsString('/logout"', $menu);
        $this->assertLessThan(strpos($nav, 'id="course-menu"'), strpos($nav, 'data-my-course-phone'), 'My course for a phone is not before the menu');

        // A visitor has neither.
        auth()->logout();
        $guest = $this->part('~<nav.*?</nav>~s', $this->landing(), 'top bar');
        $this->assertStringNotContainsString('data-my-course-phone', $guest);
    }

    /** COURSE-27 - Under the three numbered boxes is an Enroll button, the same as the one near the top; signed in, it leads to my course. */
    #[Test]
    public function how_it_works_ends_with_an_enroll_button(): void
    {
        $section = fn (string $html) => $this->part('~<section[^>]*aria-labelledby="how-it-works".*?</section>~s', $html, 'How it works section');
        $button = fn (string $part, string $what) => $this->part('~<a[^>]*data-button[^>]*>.*?</a>~s', $part, $what);

        $html = $this->landing();
        $how = $section($html);
        $link = $button($how, 'Enroll button under How it works');
        $top = $button($this->part('~<section[^>]*data-hero.*?</section>~s', $html, 'top of the page'), 'Enroll button near the top');

        $this->assertGreaterThan(strpos($how, '</ol>'), strpos($how, $link), 'the Enroll button is not under the numbered boxes');
        $this->assertSame($this->readable($top), $this->readable($link));
        $this->assertSame(__('course.enroll'), $this->readable($link));
        $this->assertStringContainsString('href="' . self::COURSE . '/enroll"', $link);
        $this->assertStringContainsString('data-enroll-open', $link);
        $this->assertSame(1, substr_count($how, 'data-button'), 'How it works has more than one button');

        $signedIn = $this->actingAs(User::factory()->create())->get(self::COURSE . '/')->assertOk()->getContent();
        $mine = $button($section($signedIn), 'button under How it works, signed in');
        $this->assertSame(__('course.go_to_my_course'), $this->readable($mine));
        $this->assertStringContainsString('href="' . self::COURSE . '/my-course"', $mine);
        $this->assertStringNotContainsString('data-enroll-open', $mine);
    }
}
