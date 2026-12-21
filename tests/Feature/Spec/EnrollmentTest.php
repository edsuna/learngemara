<?php

namespace Tests\Feature\Spec;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * docs/spec/enrollment.md
 *
 * Requests name the course address explicitly, because that is what selects
 * these routes. Messages are checked through the page the person ends up on, so
 * a message nobody can see fails the test. Copy comes from lang keys, so editing
 * lang/en/course.php cannot break anything here. ENROLL-18 is geometry and lives
 * in the browser suite. Google is faked in every test here: these tests do not
 * prove the real Google sign-in works.
 */
class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private const COURSE = 'http://course.localhost';
    private const ENROLL = self::COURSE . '/enroll';
    private const MY_COURSE = self::COURSE . '/my-course';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** The enrollment answers alone, as a signed-in person sends them. */
    private function answers(array $overrides = []): array
    {
        return array_merge(['goal' => 'To read a sugya with confidence', 'pledge' => '1'], $overrides);
    }

    /** The account boxes and the answers, as a guest sends them. */
    private function guestForm(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New Student',
            'email' => 'new-student@example.test',
            'password' => 'a-good-password',
            'password_confirmation' => 'a-good-password',
            'goal' => 'To read a sugya with confidence',
            'life_stage' => 'Gap year',
            'pledge' => '1',
        ], $overrides);
    }

    private function submitAndFollow(array $form)
    {
        return $this->followingRedirects()->from(self::ENROLL)->post(self::ENROLL, $form);
    }

    private function fakeGoogle(string $email, string $id = 'google-enrolling'): void
    {
        $googleUser = new SocialiteUser();
        $googleUser->id = $id;
        $googleUser->name = 'Google Student';
        $googleUser->email = $email;

        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    /** True when the page has a form box with this name. */
    private function hasBox(string $html, string $name): bool
    {
        return (bool) preg_match('~<(input|textarea)[^>]*\bname="' . preg_quote($name, '~') . '"~', $html);
    }

    private function assertQuestionsOnly(string $html): void
    {
        $this->assertTrue($this->hasBox($html, 'goal'), 'the goal question is missing');
        $this->assertTrue($this->hasBox($html, 'pledge'), 'the pledge is missing');
        foreach (['name', 'email', 'password', 'password_confirmation'] as $box) {
            $this->assertFalse($this->hasBox($html, $box), "a signed-in person is shown the $box box");
        }
    }

    /** ENROLL-01 - Enrolling as a guest creates the account and the enrollment on one page. */
    #[Test]
    public function a_guest_creates_the_account_and_enrolls_in_one_submit(): void
    {
        $html = $this->get(self::ENROLL)->assertOk()->getContent();
        foreach (['name', 'email', 'password', 'password_confirmation', 'goal', 'life_stage', 'pledge'] as $box) {
            $this->assertTrue($this->hasBox($html, $box), "the enroll page has no $box box");
        }

        $this->post(self::ENROLL, $this->guestForm())->assertRedirect(self::MY_COURSE);

        $user = User::where('email', 'new-student@example.test')->first();
        $this->assertNotNull($user, 'no account was created');
        $this->assertSame('New Student', $user->name);
        $this->assertTrue(Hash::check('a-good-password', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->enrollment, 'no enrollment was created');
        $this->assertSame('To read a sugya with confidence', $user->enrollment->goal_text);
    }

    /** ENROLL-02 - Enrolling while signed in asks only the enrollment questions. */
    #[Test]
    public function a_signed_in_person_sees_only_the_questions(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(self::ENROLL)
            ->assertOk()
            ->getContent();

        $this->assertQuestionsOnly($html);
    }

    /** ENROLL-03 - Completing the enroll page enrolls me. */
    #[Test]
    public function completing_the_enroll_page_enrolls_me(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(self::ENROLL, $this->answers())
            ->assertRedirect(self::MY_COURSE);

        $enrollment = $user->fresh()->enrollment;
        $this->assertNotNull($enrollment);
        $this->assertSame('To read a sugya with confidence', $enrollment->goal_text);
        $this->assertTrue($enrollment->pledge_at->isToday());

        // A real request loads the user afresh; this one still remembers "not enrolled".
        $this->actingAs($user->fresh())
            ->get(self::MY_COURSE)
            ->assertOk()
            ->assertSee(__('course.my_course_heading'))
            ->assertSee(__('course.my_course_body'));
    }

    /** ENROLL-04 - The goal is optional. */
    #[Test]
    public function the_goal_is_optional(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(self::ENROLL, ['goal' => '', 'pledge' => '1'])
            ->assertRedirect(self::MY_COURSE);

        $this->assertNull($user->fresh()->enrollment->goal_text);
    }

    /** ENROLL-04 - The form does not mark the goal as required. */
    #[Test]
    public function the_form_does_not_require_a_goal(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(self::ENROLL)->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('~<textarea[^>]*\brequired\b~', $html);
    }

    /** ENROLL-05 - The goal has a length limit. */
    #[Test]
    public function a_goal_over_the_limit_is_refused(): void
    {
        $this->actingAs(User::factory()->create());

        $this->submitAndFollow($this->answers(['goal' => str_repeat('a', 1001)]))
            ->assertOk()
            ->assertSee(__('course.goal_too_long'));

        $this->assertDatabaseCount('enrollments', 0);
    }

    /** ENROLL-05 - A goal exactly at the limit is accepted. */
    #[Test]
    public function a_goal_at_the_limit_is_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(self::ENROLL, $this->answers(['goal' => str_repeat('a', 1000)]))
            ->assertRedirect(self::MY_COURSE);

        $this->assertDatabaseCount('enrollments', 1);
    }

    /** ENROLL-06 - The pledge must be accepted. */
    #[Test]
    public function the_pledge_must_be_accepted(): void
    {
        $this->actingAs(User::factory()->create());

        $this->submitAndFollow(['goal' => 'My own goal text', 'life_stage' => 'Gap year'])
            ->assertOk()
            ->assertSee(__('course.pledge_required'))
            ->assertSee('My own goal text')
            ->assertSee('value="Gap year"', false);

        $this->assertDatabaseCount('enrollments', 0);
    }

    /** ENROLL-07 - Stage of life may be left empty. */
    #[Test]
    public function stage_of_life_may_be_left_empty(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(self::ENROLL, $this->answers(['life_stage' => '']))
            ->assertRedirect(self::MY_COURSE);

        $this->assertNull($user->fresh()->enrollment->life_stage);
    }

    /** ENROLL-07 - Stage of life is stored when given. */
    #[Test]
    public function stage_of_life_is_stored_when_given(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(self::ENROLL, $this->answers(['life_stage' => 'Gap year']))
            ->assertRedirect(self::MY_COURSE);

        $this->assertSame('Gap year', $user->fresh()->enrollment->life_stage);
    }

    /** ENROLL-12 - An enrolled person is sent to their course page. */
    #[Test]
    public function an_enrolled_person_goes_to_their_course_page(): void
    {
        $this->actingAs(Enrollment::factory()->create()->user)
            ->get(self::ENROLL)
            ->assertRedirect(self::MY_COURSE);
    }

    /** ENROLL-12 - Submitting again changes nothing. */
    #[Test]
    public function submitting_twice_keeps_one_enrollment_and_the_first_answers(): void
    {
        $enrollment = Enrollment::factory()->create(['goal_text' => 'My first answer']);

        $this->actingAs($enrollment->user)
            ->post(self::ENROLL, $this->answers(['goal' => 'A different answer']))
            ->assertRedirect(self::MY_COURSE);

        $this->assertDatabaseCount('enrollments', 1);
        $this->assertSame('My first answer', $enrollment->fresh()->goal_text);
    }

    /** ENROLL-14 - My course page needs an account, and returns after sign-in. */
    #[Test]
    public function my_course_needs_an_account_and_returns_after_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'a-good-password']);
        Enrollment::factory()->create(['user_id' => $user->id]);

        $this->get(self::MY_COURSE)->assertRedirect(self::COURSE . '/login');

        // The course sign-in page (docs/spec/course-signin.md).
        $this->post(self::COURSE . '/sign-in', ['email' => $user->email, 'password' => 'a-good-password'])
            ->assertRedirect(self::MY_COURSE);
    }

    /** ENROLL-15 - My course page sends me to enroll if I have not. */
    #[Test]
    public function my_course_sends_someone_not_enrolled_to_the_enroll_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(self::MY_COURSE)
            ->assertRedirect(self::ENROLL);
    }

    /** ENROLL-16 - The enroll page offers Google to a guest, and not to someone signed in. */
    #[Test]
    public function the_enroll_page_offers_google_to_a_guest_only(): void
    {
        $this->get(self::ENROLL)
            ->assertOk()
            ->assertSee('href="' . self::COURSE . '/auth/google"', false)
            ->assertSee(__('course.google_button'));

        $this->actingAs(User::factory()->create())
            ->get(self::ENROLL)
            ->assertOk()
            ->assertDontSee('/auth/google"', false);
    }

    /** ENROLL-17 - Google from the enroll page returns to it. Google is faked here. */
    #[Test]
    public function google_from_the_enroll_page_returns_to_it(): void
    {
        $this->fakeGoogle('google-student@example.test');

        $this->get(self::ENROLL)->assertOk();
        $this->get(self::COURSE . '/auth/callback')->assertRedirect(self::ENROLL);

        $this->assertAuthenticated();
        $user = User::where('email', 'google-student@example.test')->first();
        $this->assertQuestionsOnly($this->actingAs($user)->get(self::ENROLL)->assertOk()->getContent());
    }

    /** ENROLL-19 - The enroll page says what it is, and does not ask my age. */
    #[Test]
    public function the_enroll_page_says_what_it_is_and_asks_no_age(): void
    {
        foreach ([null, User::factory()->create()] as $who) {
            if ($who) {
                $this->actingAs($who);
            }
            $html = $this->get(self::ENROLL)->assertOk()->getContent();

            $h1 = $this->part('~<h1[^>]*>(.*?)</h1>~s', $html, 'heading');
            $this->assertSame(__('course.enroll_heading'), trim(strip_tags($h1)));
            $this->assertStringContainsString(e(__('course.enroll_welcome')), $html);

            $main = $this->part('~<main.*</main>~s', $html, 'main');
            $this->assertDoesNotMatchRegularExpression('~about you~i', strip_tags($main));
            $this->assertDoesNotMatchRegularExpression('~\bage\b~i', strip_tags($main));
            $this->assertFalse($this->hasBox($html, 'age'), 'the page still has an age box');
        }
    }

    /** ENROLL-19 - An age sent anyway is ignored: nobody is refused or removed for it. */
    #[Test]
    public function an_age_sent_anyway_is_ignored(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(self::ENROLL, $this->answers(['age' => '12']))
            ->assertRedirect(self::MY_COURSE);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertNotNull($user->fresh()->enrollment);
        $this->assertAuthenticatedAs($user);
    }

    /** ENROLL-20 - A refused guest form creates nothing and keeps what I typed. */
    #[Test]
    #[DataProvider('refusedGuestForms')]
    public function a_refused_guest_form_creates_nothing_and_keeps_what_i_typed(array $change, string $message): void
    {
        $users = User::count();

        $html = $this->submitAndFollow($this->guestForm($change))
            ->assertOk()
            ->assertSee(__($message))
            ->getContent();

        $this->assertSame($users, User::count(), 'an account was created');
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertGuest();

        $kept = $this->guestForm($change);
        foreach (['name', 'email', 'life_stage'] as $box) {
            if ($kept[$box] !== '') {
                $this->assertStringContainsString('value="' . e($kept[$box]) . '"', $html, "$box was not kept");
            }
        }
        $this->assertStringContainsString(e($kept['goal']), $html, 'the goal was not kept');
        $this->assertStringNotContainsString($kept['password'], $html, 'a password was sent back to the page');
    }

    public static function refusedGuestForms(): array
    {
        return [
            'short password' => [['password' => 'Qz7kWp', 'password_confirmation' => 'Qz7kWp'], 'course.password_too_short'],
            'passwords differ' => [['password_confirmation' => 'another-password'], 'course.passwords_differ'],
            'no pledge' => [['pledge' => null], 'course.pledge_required'],
            'no name' => [['name' => ''], 'course.name_required'],
            'not an email' => [['email' => 'not-an-address'], 'course.email_invalid'],
        ];
    }

    /** ENROLL-21 - An email that already has an account. */
    #[Test]
    public function an_email_that_already_has_an_account_is_told_to_sign_in(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);
        $users = User::count();

        $this->submitAndFollow($this->guestForm(['email' => 'taken@example.test']))
            ->assertOk()
            ->assertSee(__('course.email_taken'));

        $this->assertSame($users, User::count());
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertGuest();
    }

    /** ENROLL-22 - Signing in from the enroll page returns to it. */
    #[Test]
    public function signing_in_from_the_enroll_page_returns_to_it(): void
    {
        $user = User::factory()->create(['password' => 'a-good-password']);

        $html = $this->get(self::ENROLL)->assertOk()->getContent();
        $this->assertStringContainsString(e(__('course.have_account')), $html);
        $this->assertMatchesRegularExpression('~<a[^>]*href="' . preg_quote(self::COURSE, '~') . '/sign-in[^"]*"~', $html);

        // The course sign-in page (docs/spec/course-signin.md).
        $this->post(self::COURSE . '/sign-in', ['email' => $user->email, 'password' => 'a-good-password'])
            ->assertRedirect(self::ENROLL);

        $this->assertQuestionsOnly($this->actingAs($user)->get(self::ENROLL)->assertOk()->getContent());
    }

    /** ENROLL-23 - The enroll page looks like the other course pages. */
    #[Test]
    public function the_enroll_page_looks_like_the_other_course_pages(): void
    {
        foreach ([null, User::factory()->create()] as $who) {
            if ($who) {
                $this->actingAs($who);
            }
            $html = $this->get(self::ENROLL)->assertOk()->getContent();

            $this->assertStringContainsString('data-course', $html, 'not the course layout');
            $this->assertMatchesRegularExpression('~<nav~', $html, 'no course header');
            $this->part('~<footer.*?</footer>~s', $html, 'footer');
            $submit = $this->part('~<main.*<button[^>]*type="submit"[^>]*>~s', $html, 'submit button');
            $this->assertStringContainsString('data-button', $submit, 'the submit button is not the shared course button');
        }
    }

    /** ENROLL-24 - The enroll form limits submissions. */
    #[Test]
    public function the_enroll_form_refuses_more_than_ten_a_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(self::ENROLL, $this->guestForm(['pledge' => null]))->assertRedirect();
        }
        $users = User::count();

        $this->post(self::ENROLL, $this->guestForm())->assertStatus(429);

        $this->assertSame($users, User::count());
        $this->assertGuest();
    }

    /** ENROLL-25 - The enroll page is ready for a second language: no typed words, no left or right classes. */
    #[Test]
    public function the_enroll_template_is_ready_for_a_second_language(): void
    {
        $template = File::get(resource_path('views/course/enroll.blade.php'));

        $text = preg_replace([
            '~\{\{.*?\}\}|\{!!.*?!!\}~s',                         // printed values
            '~\{\{--.*?--\}\}~s',                                 // Blade comments
            '~@\w+\s*(\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))?~', // directives, with their arguments
            '~<[^>]*>~s',                                         // tags and their attributes
            '~&[a-z]+;~',                                         // entities
        ], ' ', $template);
        $this->assertDoesNotMatchRegularExpression('~[A-Za-z]~', $text, 'English typed into the template: ' . trim(preg_replace('~\s+~', ' ', $text)));

        preg_match_all('~\bclass="([^"]*)"~', $template, $classes);
        $sided = '~^-?(?:m[lr]|p[lr]|border-[lr]|rounded-[lr]|rounded-[tb][lr]|left|right|text-(?:left|right)|float-(?:left|right)|scroll-[mp][lr])(?:-|$)~';
        foreach (preg_split('~\s+~', implode(' ', $classes[1]), -1, PREG_SPLIT_NO_EMPTY) as $class) {
            $bare = substr($class, strrpos($class, ':') === false ? 0 : strrpos($class, ':') + 1);
            $this->assertDoesNotMatchRegularExpression($sided, $bare, "left or right class $class");
        }

        $html = $this->get(self::ENROLL)->assertOk()->getContent();
        foreach (['email' => 'ltr', 'password' => 'ltr', 'password_confirmation' => 'ltr', 'name' => 'auto', 'goal' => 'auto', 'life_stage' => 'auto'] as $box => $dir) {
            $tag = $this->part('~<(?:input|textarea)[^>]*\bname="' . $box . '"[^>]*>~', $html, "$box box");
            $this->assertStringContainsString('dir="' . $dir . '"', $tag, "the $box box is not dir=$dir");
        }
    }

    /** ENROLL-26 - Google with an email that has a password account, from the enroll page. Google is faked here. */
    #[Test]
    public function google_with_a_password_account_email_returns_to_enroll_after_sign_in(): void
    {
        $user = User::factory()->create(['email' => 'has-password@example.test', 'password' => 'a-good-password']);
        $this->fakeGoogle('has-password@example.test', 'google-other');

        $this->get(self::ENROLL)->assertOk();
        $this->followingRedirects()
            ->get(self::COURSE . '/auth/callback')
            ->assertOk()
            ->assertSee(__('auth.google_email_taken'));
        $this->assertGuest();

        // The course sign-in page (docs/spec/course-signin.md).
        $this->post(self::COURSE . '/sign-in', ['email' => $user->email, 'password' => 'a-good-password'])
            ->assertRedirect(self::ENROLL);

        $this->assertQuestionsOnly($this->actingAs($user)->get(self::ENROLL)->assertOk()->getContent());
    }

    /** The first match of a pattern, failing the test with a clear name when it is absent. */
    private function part(string $pattern, string $html, string $what): string
    {
        $this->assertMatchesRegularExpression($pattern, $html, "no $what found");
        preg_match($pattern, $html, $m);

        return $m[1] ?? $m[0];
    }
}
