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
        $guestPages = ['/', '/privacy', '/contact', '/accessibility'];
        $responses = [];

        foreach ($guestPages as $path) {
            $responses[$path] = $this->get(self::COURSE . $path);
        }

        $responses['/enroll/about-you'] = $this->actingAs(User::factory()->create())
            ->get(self::COURSE . '/enroll/about-you');

        $responses['/my-course'] = $this->actingAs(Enrollment::factory()->create()->user)
            ->get(self::COURSE . '/my-course');

        return $responses;
    }

    private function assertTopBarLinksTo(string $path, string $label): void
    {
        foreach ($this->responsesForEveryCoursePage() as $page => $response) {
            preg_match('~<nav.*</nav>~s', $response->assertOk()->getContent(), $nav);

            $this->assertNotEmpty($nav, "no top bar on $page");
            $this->assertStringContainsString('href="' . self::COURSE . $path . '"', $nav[0], "no link on $page");
            $this->assertStringContainsString(e($label), $nav[0], "no label on $page");
        }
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
        $this->get(self::COURSE . '/privacy')
            ->assertSee('David Suna')
            ->assertSee('href="' . self::COURSE . '/contact"', false)
            ->assertSee(__('course.privacy_collected'))
            ->assertSee(__('course.privacy_required'));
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
    }

    /** PRIVACY-05 - The policy addresses age, retention and changes. */
    #[Test]
    public function the_policy_addresses_age_retention_and_changes(): void
    {
        $this->get(self::COURSE . '/privacy')
            ->assertSee(__('course.privacy_under_13'))
            ->assertSee(__('course.privacy_retention'))
            ->assertSee(__('course.privacy_changes'));
    }

    /** PRIVACY-06 - The top bar links to the privacy policy. */
    #[Test]
    public function every_course_page_links_to_the_privacy_policy(): void
    {
        $this->assertStringContainsString('Privacy', __('course.privacy_link'));
        $this->assertTopBarLinksTo('/privacy', __('course.privacy_link'));
    }

    /** PRIVACY-07 - The intake form carries a notice. */
    #[Test]
    public function the_intake_form_carries_a_notice(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(self::COURSE . '/enroll/about-you')
            ->assertOk()
            ->assertSee(__('course.intake_notice'))
            ->assertSee('David Suna')
            ->getContent();

        preg_match('~<main.*</main>~s', $html, $main);
        $this->assertStringContainsString('href="' . self::COURSE . '/privacy"', $main[0]);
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

    /** CONTACT-03 - The top bar links to the contact page. */
    #[Test]
    public function every_course_page_links_to_the_contact_page(): void
    {
        $this->assertTopBarLinksTo('/contact', __('course.contact'));
    }

    /** ACCESS-01 - The accessibility statement is honest and has a contact. */
    #[Test]
    public function the_accessibility_statement_is_honest_and_has_a_contact(): void
    {
        $response = $this->get(self::COURSE . '/accessibility')
            ->assertOk()
            ->assertSee(__('course.access_measures'))
            ->assertSee(__('course.access_not_reviewed'))
            ->assertSee('href="' . self::COURSE . '/contact"', false)
            ->assertSee(__('course.access_updated'));

        $this->assertStringNotContainsStringIgnoringCase('fully compliant', $response->getContent());
        $this->assertStringNotContainsStringIgnoringCase('full compliance', $response->getContent());

        $this->actingAs(User::factory()->create())
            ->get(self::COURSE . '/accessibility')
            ->assertOk();
    }

    /** ACCESS-02 - The top bar links to the accessibility statement. */
    #[Test]
    public function every_course_page_links_to_the_accessibility_statement(): void
    {
        $this->assertTopBarLinksTo('/accessibility', __('course.accessibility_link'));
    }

    /** These pages exist only on the course address. */
    #[Test]
    public function the_pages_do_not_exist_on_other_addresses(): void
    {
        foreach (['/privacy', '/contact', '/accessibility', '/my-course', '/enroll/about-you'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }
}
