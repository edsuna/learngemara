<?php

namespace Tests\Feature\Spec;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * docs/spec/site-pages.md
 *
 * These prove the required content is on the page. They do not prove the wording
 * is legally sufficient. ACCESS-03 and ACCESS-04 need a real page in a browser and
 * live in the browser suite.
 */
class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    private const COURSE = 'http://course.localhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** Every course page, each reached as someone who is allowed to see it. */
    private function responsesForEveryCoursePage(): array
    {
        // The enroll page is a guest's page: signed in on the course means enrolled (ENROLL-33).
        $guestPages = ['/', '/privacy', '/contact', '/accessibility', '/enroll'];
        $responses = [];

        foreach ($guestPages as $path) {
            $responses[$path] = $this->get(self::COURSE . $path);
        }

        $responses['/my-course'] = $this->actingAs(Enrollment::factory()->create()->user)
            ->get(self::COURSE . '/my-course');

        return $responses;
    }

    /** The link is in the footer of every course page, and not in the top bar or its menu (COURSE-16). */
    private function assertFooterLinksTo(string $path, string $label): void
    {
        $link = 'href="' . self::COURSE . $path . '"';

        foreach ($this->responsesForEveryCoursePage() as $page => $response) {
            $html = $response->assertOk()->getContent();

            $this->assertSame(1, preg_match('~<footer.*?</footer>~s', $html, $footer), "no footer on $page");
            $this->assertStringContainsString($link, $footer[0], "no link in the footer on $page");
            $this->assertStringContainsString(e($label), $footer[0], "no label in the footer on $page");

            $this->assertSame(1, preg_match('~<nav.*?</nav>~s', $html, $nav), "no top bar on $page");
            $this->assertStringNotContainsString($link, $nav[0], "the link is still in the top bar on $page");
        }
    }

    /** The body of the page, without the top bar and the footer that every page shares. */
    private function mainOf(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, preg_match('~<main.*?</main>~s', $html, $main), "no main area on $url");

        return $main[0];
    }

    /** PRIVACY-01 - The privacy policy can be read without an account. */
    #[Test]
    public function the_privacy_policy_is_public_and_dated(): void
    {
        $this->assertGuest();

        $this->get(self::COURSE . '/privacy')
            ->assertOk()
            ->assertSee(__('course.privacy_heading'))
            ->assertSee(__('course.privacy_effective'));
    }

    /** PRIVACY-02 - The policy says who runs the site and what is collected. */
    #[Test]
    public function the_policy_says_who_runs_the_site_and_what_is_collected(): void
    {
        $main = $this->mainOf(self::COURSE . '/privacy');

        // In the policy itself: the footer's Contact link does not count.
        $this->assertStringContainsString('David Suna', $main);
        $this->assertStringContainsString('href="' . self::COURSE . '/contact"', $main);
        $this->assertStringContainsString(e(__('course.privacy_collected')), $main);
        $this->assertStringContainsString(e(__('course.privacy_required')), $main);

        // Stage of life, the goal and the pledge are asked in the first lesson, and the
        // pledge is needed to finish it, not to enroll (2026-12-23).
        $this->assertMatchesRegularExpression('~In the first lesson, your stage of life, your goal and the date you accepted the pledge~', __('course.privacy_collected'));
        $this->assertStringContainsString('Finishing the first lesson requires the pledge.', __('course.privacy_required'));
        $this->assertStringNotContainsString('Enrolling requires the pledge', __('course.privacy_required'));

        // The enroll page no longer asks anyone's age, so the policy does not list it.
        $this->assertDoesNotMatchRegularExpression('~\bage\b~i', __('course.privacy_collected') . ' ' . __('course.privacy_required'));
    }

    /** PRIVACY-03 - The policy says who receives the data. */
    #[Test]
    public function the_policy_says_who_receives_the_data(): void
    {
        $this->get(self::COURSE . '/privacy')
            ->assertSee(__('course.privacy_recipients'))
            ->assertSee('Google')
            ->assertSee('YouTube')
            ->assertSee(__('course.privacy_not_sold'))
            ->assertSee(__('course.privacy_tracking'))
            ->assertSee('Do Not Track');
    }

    /** PRIVACY-04 - The policy explains my rights. */
    #[Test]
    public function the_policy_explains_my_rights(): void
    {
        $response = $this->get(self::COURSE . '/privacy')
            ->assertSee(__('course.privacy_rights'))
            ->assertSee(__('course.privacy_minors'));

        // Portability is not a right under Israeli law, and the site cannot deliver it.
        $this->assertStringNotContainsStringIgnoringCase('portab', $response->getContent());

        // No age is asked, so the policy says nothing about parent approval.
        $this->assertStringNotContainsStringIgnoringCase('parent approval', $response->getContent());
    }

    /** PRIVACY-05 - The policy addresses age, retention and changes. */
    #[Test]
    public function the_policy_addresses_age_retention_and_changes(): void
    {
        $html = $this->get(self::COURSE . '/privacy')
            ->assertSee(__('course.privacy_under_13'))
            ->assertSee(__('course.privacy_retention'))
            ->assertSee(__('course.privacy_changes'))
            ->getContent();

        $this->assertStringContainsStringIgnoringCase('under 13', __('course.privacy_under_13'));
        // The code that deleted data on learning a user's age is gone, so the page makes no
        // such promise (Avigail, 2026-12-22).
        $this->assertDoesNotMatchRegularExpression('~learn[^.]*under 13[^.]*delete~i', strip_tags($html));
    }

    /** PRIVACY-06 - The footer links to the privacy policy. */
    #[Test]
    public function every_course_page_links_to_the_privacy_policy(): void
    {
        $this->assertStringContainsString('Privacy', __('course.privacy_link'));
        $this->assertFooterLinksTo('/privacy', __('course.privacy_link'));
    }

    /** PRIVACY-07 - The enroll page carries one line about data; the sign-in pop-up carries none. */
    #[Test]
    public function the_enroll_page_carries_one_line_about_data(): void
    {
        $html = $this->get(self::COURSE . '/enroll')->assertOk()->getContent();
        preg_match('~<main.*?</main>~s', $html, $main);

        $line = '~<p[^>]*>\s*' . preg_quote(e(__('course.data_line')), '~') . '\s*<a[^>]*href="' . preg_quote(self::COURSE, '~') . '/privacy"[^>]*>\s*' . preg_quote(e(__('course.notice_link')), '~') . '\s*</a>\s*</p>~';
        $this->assertMatchesRegularExpression($line, $main[0], 'the data line with its link is not one paragraph');

        $this->assertMatchesRegularExpression('~<dialog[^>]*data-signin-dialog.*?</dialog>~s', $html, 'no sign-in pop-up on the enroll page');
        preg_match('~<dialog[^>]*data-signin-dialog.*?</dialog>~s', $html, $dialog);
        $this->assertStringNotContainsString(e(__('course.data_line')), $dialog[0], 'the pop-up carries the data line');

        // The Enroll pop-up carries the same one line, with its link (round 4).
        $landing = $this->get(self::COURSE . '/')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~<dialog[^>]*data-enroll-dialog.*?</dialog>~s', $landing, 'no Enroll pop-up on the landing page');
        preg_match('~<dialog[^>]*data-enroll-dialog.*?</dialog>~s', $landing, $enroll);
        $this->assertMatchesRegularExpression($line, $enroll[0], 'the Enroll pop-up does not carry the data line with its link');
    }

    /** PRIVACY-08 - The register page carries a notice, from the course and from the tool. */
    #[Test]
    public function the_register_page_carries_a_notice_on_both_addresses(): void
    {
        foreach ([self::COURSE . '/register', '/register'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee(__('course.register_notice'))
                ->assertSee('href="' . self::COURSE . '/privacy"', false);
        }
    }

    /** CONTACT-01 - The contact page says how to reach us. */
    #[Test]
    public function the_contact_page_says_how_to_reach_us(): void
    {
        config()->set('course.contact_email', 'contact@example.test');

        $this->get(self::COURSE . '/contact')
            ->assertOk()
            ->assertSee('David Suna')
            ->assertSee('href="mailto:contact@example.test"', false)
            ->assertSee(__('course.contact_purposes'));

        $this->actingAs(User::factory()->create())
            ->get(self::COURSE . '/contact')
            ->assertOk();
    }

    /** CONTACT-02 - No contact address does not break the page. */
    #[Test]
    public function no_contact_address_does_not_break_the_page(): void
    {
        config()->set('course.contact_email', null);

        $this->get(self::COURSE . '/contact')
            ->assertOk()
            ->assertDontSee('mailto:', false);
    }

    /** CONTACT-03 - The footer links to the contact page. */
    #[Test]
    public function every_course_page_links_to_the_contact_page(): void
    {
        $this->assertFooterLinksTo('/contact', __('course.contact'));
    }

    /** ACCESS-01 - The accessibility statement is honest and has a contact. */
    #[Test]
    public function the_accessibility_statement_is_honest_and_has_a_contact(): void
    {
        $main = $this->mainOf(self::COURSE . '/accessibility');

        // In the statement itself: the footer's Contact link does not count.
        $this->assertStringContainsString(e(__('course.access_measures')), $main);
        $this->assertStringContainsString(e(__('course.access_not_reviewed')), $main);
        $this->assertStringContainsString('href="' . self::COURSE . '/contact"', $main);
        $this->assertStringContainsString(e(__('course.access_updated')), $main);

        $this->assertStringNotContainsStringIgnoringCase('fully compliant', $main);
        $this->assertStringNotContainsStringIgnoringCase('full compliance', $main);

        $this->actingAs(User::factory()->create())
            ->get(self::COURSE . '/accessibility')
            ->assertOk();
    }

    /** ACCESS-02 - The footer links to the accessibility statement. */
    #[Test]
    public function every_course_page_links_to_the_accessibility_statement(): void
    {
        $this->assertFooterLinksTo('/accessibility', __('course.accessibility_link'));
    }

    /** These pages exist only on the course address. */
    #[Test]
    public function the_pages_do_not_exist_on_other_addresses(): void
    {
        foreach (['/privacy', '/contact', '/accessibility', '/my-course', '/enroll'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }
}
