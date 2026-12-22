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
 * lang/en/course.php cannot break anything here. ENROLL-18, ENROLL-27's keyboard
 * and ENROLL-31 are layout and live in the browser suite. Google is faked in
 * every test here: these tests do not prove the real Google sign-in works.
 */
class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private const COURSE = 'http://course.localhost';
    private const ENROLL = self::COURSE . '/enroll';
    private const ENROLL_GOOGLE = self::COURSE . '/enroll/google';
    private const MY_COURSE = self::COURSE . '/my-course';

    /** Every box of the account part, in both modes. */
    private const ACCOUNT_BOXES = ['account_mode', 'name', 'email', 'password', 'password_confirmation', 'signin_email', 'signin_password'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** The enrollment answers alone, as a signed-in person sends them. */
    private function answers(array $overrides = []): array
    {
        return array_merge(['life_stage' => 'working', 'pledge' => '1'], $overrides);
    }

    /** "I'm new": the account boxes and the answers. */
    private function guestForm(array $overrides = []): array
    {
        return array_merge([
            'account_mode' => 'new',
            'name' => 'New Student',
            'email' => 'new-student@example.test',
            'password' => 'a-good-password',
            'password_confirmation' => 'a-good-password',
            'life_stage' => 'other',
            'life_stage_other' => 'Gap year',
            'pledge' => '1',
        ], $overrides);
    }

    /** "I have an account": email, password and the answers. */
    private function existingForm(array $overrides = []): array
    {
        return array_merge([
            'account_mode' => 'existing',
            'signin_email' => 'has-account@example.test',
            'signin_password' => 'a-good-password',
            'life_stage' => 'working',
            'pledge' => '1',
        ], $overrides);
    }

    private function accountHolder(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['email' => 'has-account@example.test', 'password' => 'a-good-password'], $attributes));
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
        return (bool) preg_match('~<(input|textarea|select)[^>]*\bname="' . preg_quote($name, '~') . '"~', $html);
    }

    /** The opening tag of the box with this name, or of the radio with this name and value. */
    private function box(string $html, string $name, ?string $value = null): string
    {
        $pattern = $value === null
            ? '~<(?:input|textarea|select)[^>]*\bname="' . preg_quote($name, '~') . '"[^>]*>~'
            : '~<input(?=[^>]*\bname="' . preg_quote($name, '~') . '")(?=[^>]*\bvalue="' . preg_quote($value, '~') . '")[^>]*>~';

        return $this->part($pattern, $html, "$name box" . ($value ? " ($value)" : ''));
    }

    private function assertQuestionsOnly(string $html): void
    {
        $this->assertTrue($this->hasBox($html, 'life_stage'), 'stage of life is missing');
        $this->assertTrue($this->hasBox($html, 'pledge'), 'the pledge is missing');
        foreach (self::ACCOUNT_BOXES as $box) {
            $this->assertFalse($this->hasBox($html, $box), "a signed-in person is shown the $box box");
        }
    }

    /** ENROLL-01 - A new person creates the account and enrolls in one press. */
    #[Test]
    public function a_new_person_creates_the_account_and_enrolls_in_one_press(): void
    {
        $html = $this->get(self::ENROLL)->assertOk()->getContent();
        foreach (['name', 'email', 'password', 'password_confirmation', 'life_stage', 'pledge'] as $box) {
            $this->assertTrue($this->hasBox($html, $box), "the enroll page has no $box box");
        }
        $this->assertStringContainsString('checked', $this->box($html, 'account_mode', 'new'), '"I\'m new" is not chosen at first');

        $this->post(self::ENROLL, $this->guestForm())->assertRedirect(self::MY_COURSE);

        $user = User::where('email', 'new-student@example.test')->first();
        $this->assertNotNull($user, 'no account was created');
        $this->assertSame('New Student', $user->name);
        $this->assertTrue(Hash::check('a-good-password', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->enrollment, 'no enrollment was created');
        $this->assertSame('Gap year', $user->enrollment->life_stage);
    }

    /** ENROLL-02 - Signed in, I am asked only to complete my enrollment. */
    #[Test]
    public function signed_in_i_am_asked_only_to_complete_my_enrollment(): void
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(self::ENROLL)
            ->assertOk()
            ->assertSee(__('course.signed_in_line'))
            ->assertSee(__('course.complete_heading'))
            ->assertSee(__('course.complete_optional'))
            ->getContent();

        $this->assertQuestionsOnly($html);
        $submit = $this->part('~<main.*<button[^>]*type="submit"[^>]*>(.*?)</button>~s', $html, 'submit button');
        $this->assertSame(__('course.complete_submit'), trim(strip_tags($submit)));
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
        $this->assertSame('working', $enrollment->life_stage);
        $this->assertTrue($enrollment->pledge_at->isToday());

        // A real request loads the user afresh; this one still remembers "not enrolled".
        $this->actingAs($user->fresh())
            ->get(self::MY_COURSE)
            ->assertOk()
            ->assertSee(__('course.my_course_heading'))
            ->assertSee(__('course.my_course_body'));
    }

    /** ENROLL-06 - The pledge must be accepted. */
    #[Test]
    public function the_pledge_must_be_accepted(): void
    {
        $this->actingAs(User::factory()->create());

        $html = $this->submitAndFollow(['life_stage' => 'other', 'life_stage_other' => 'Gap year'])
            ->assertOk()
            ->assertSee(__('course.pledge_required'))
            ->getContent();

        $this->assertStringContainsString('value="Gap year"', $this->box($html, 'life_stage_other'));
        $this->assertStringContainsString('checked', $this->box($html, 'life_stage', 'other'));
        $this->assertDatabaseCount('enrollments', 0);
    }

    /** ENROLL-07 - Stage of life is an optional choice, with Other in my own words. */
    #[Test]
    #[DataProvider('stagesOfLife')]
    public function stage_of_life_is_an_optional_choice(array $answer, ?string $stored): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(self::ENROLL, array_merge(['pledge' => '1'], $answer))
            ->assertRedirect(self::MY_COURSE);

        $this->assertSame($stored, $user->fresh()->enrollment->life_stage);
    }

    public static function stagesOfLife(): array
    {
        return [
            'none chosen' => [[], null],
            'working' => [['life_stage' => 'working'], 'working'],
            'student' => [['life_stage' => 'student'], 'student'],
            'retired' => [['life_stage' => 'retired'], 'retired'],
            'other, in my own words' => [['life_stage' => 'other', 'life_stage_other' => 'Gap year'], 'Gap year'],
            'other, no words' => [['life_stage' => 'other', 'life_stage_other' => ''], 'other'],
        ];
    }

    /** ENROLL-07 - The page offers the four choices. */
    #[Test]
    public function the_page_offers_the_four_stages(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(self::ENROLL)->assertOk()->getContent();

        foreach (['student', 'working', 'retired', 'other'] as $value) {
            $this->assertStringContainsString('type="radio"', $this->box($html, 'life_stage', $value));
            $this->assertStringContainsString(e(__('course.stage_options.' . $value)), $html);
        }
        $this->assertTrue($this->hasBox($html, 'life_stage_other'), 'Other has no box for my own words');
    }

    /** ENROLL-07 - A choice that is not on the list is refused, and the words for Other have a limit. */
    #[Test]
    public function stage_of_life_accepts_only_the_listed_choices(): void
    {
        $this->actingAs(User::factory()->create());

        $this->submitAndFollow($this->answers(['life_stage' => 'astronaut']))->assertOk();
        $this->submitAndFollow($this->answers(['life_stage' => 'other', 'life_stage_other' => str_repeat('a', 101)]))
            ->assertOk()
            ->assertSee(__('course.stage_too_long'));

        $this->assertDatabaseCount('enrollments', 0);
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
        $enrollment = Enrollment::factory()->create(['life_stage' => 'student']);

        $this->actingAs($enrollment->user)
            ->post(self::ENROLL, $this->answers(['life_stage' => 'retired']))
            ->assertRedirect(self::MY_COURSE);

        $this->assertDatabaseCount('enrollments', 1);
        $this->assertSame('student', $enrollment->fresh()->life_stage);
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

    /** ENROLL-16 - Google sits above both modes, for a guest only. */
    #[Test]
    public function google_sits_above_both_modes_for_a_guest_only(): void
    {
        $html = $this->get(self::ENROLL)->assertOk()->assertSee(__('course.google_button'))->getContent();

        $google = $this->part('~<button[^>]*formaction="' . preg_quote(self::ENROLL_GOOGLE, '~') . '"[^>]*>~', $html, 'Google button');
        $this->assertStringContainsString('type="submit"', $google);
        $this->assertLessThan(
            strpos($html, $this->box($html, 'account_mode', 'new')),
            strpos($html, $google),
            'Google does not come before the account part'
        );

        $this->actingAs(User::factory()->create())
            ->get(self::ENROLL)
            ->assertOk()
            ->assertDontSee('/enroll/google', false)
            ->assertDontSee('/auth/google', false);
    }

    /** ENROLL-17 - Google carries my answers: with the pledge ticked I come back enrolled. Google is faked. */
    #[Test]
    public function google_carries_my_answers_and_enrolls_me(): void
    {
        $this->fakeGoogle('google-student@example.test');

        $this->get(self::ENROLL)->assertOk();
        $this->post(self::ENROLL_GOOGLE, ['life_stage' => 'working', 'pledge' => '1'])
            ->assertRedirect(self::COURSE . '/auth/google');

        $this->get(self::COURSE . '/auth/callback')->assertRedirect(self::ENROLL);
        $user = User::where('email', 'google-student@example.test')->first();
        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);

        $this->get(self::ENROLL)->assertRedirect(self::MY_COURSE);

        $enrollment = $user->fresh()->enrollment;
        $this->assertNotNull($enrollment, 'the carried answers did not enroll the person');
        $this->assertSame('working', $enrollment->life_stage);
    }

    /** ENROLL-17 - Without the pledge, Google brings me back with what I chose. Google is faked. */
    #[Test]
    public function google_without_the_pledge_returns_with_what_i_chose(): void
    {
        $this->fakeGoogle('google-student@example.test');

        $this->get(self::ENROLL)->assertOk();
        $this->post(self::ENROLL_GOOGLE, ['life_stage' => 'other', 'life_stage_other' => 'Gap year'])
            ->assertRedirect(self::COURSE . '/auth/google');
        $this->get(self::COURSE . '/auth/callback')->assertRedirect(self::ENROLL);

        $html = $this->get(self::ENROLL)->assertOk()->getContent();
        $this->assertQuestionsOnly($html);
        $this->assertStringContainsString('checked', $this->box($html, 'life_stage', 'other'));
        $this->assertStringContainsString('value="Gap year"', $this->box($html, 'life_stage_other'));
        $this->assertDatabaseCount('enrollments', 0);
    }

    /** ENROLL-17 - Already enrolled, Google's carried answers are not stored again. Google is faked. */
    #[Test]
    public function google_for_someone_enrolled_stores_nothing_again(): void
    {
        $user = User::factory()->create(['email' => 'google-student@example.test', 'google_id' => 'google-enrolling']);
        Enrollment::factory()->create(['user_id' => $user->id, 'life_stage' => 'student']);
        $this->fakeGoogle('google-student@example.test');

        $this->get(self::ENROLL)->assertOk();
        $this->post(self::ENROLL_GOOGLE, ['life_stage' => 'retired', 'pledge' => '1']);
        $this->get(self::COURSE . '/auth/callback');

        $this->followingRedirects()->get(self::ENROLL)->assertOk();
        $this->assertDatabaseCount('enrollments', 1);
        $this->assertSame('student', $user->fresh()->enrollment->life_stage);
    }

    /** ENROLL-17 - The carried answers are checked by the same rules. */
    #[Test]
    public function the_carried_answers_are_checked_by_the_same_rules(): void
    {
        $this->followingRedirects()->from(self::ENROLL)
            ->post(self::ENROLL_GOOGLE, ['life_stage' => 'other', 'life_stage_other' => str_repeat('a', 101), 'pledge' => '1'])
            ->assertOk()
            ->assertSee(__('course.stage_too_long'));
    }

    /** ENROLL-19 - The enroll page says what it is. */
    #[Test]
    public function the_enroll_page_says_what_it_is(): void
    {
        $html = $this->get(self::ENROLL)->assertOk()->getContent();

        $h1 = $this->part('~<h1[^>]*>(.*?)</h1>~s', $html, 'heading');
        $this->assertSame(__('course.enroll_heading'), trim(strip_tags($h1)));
        $this->assertStringContainsString(e(__('course.enroll_welcome')), $html);

        $google = strpos($html, '/enroll/google');
        $or = strpos($html, e(__('course.or_email')));
        $account = strpos($html, $this->box($html, 'account_mode', 'new'));
        $this->assertNotFalse($or, '"or register with your email" is missing');
        $this->assertTrue($google < $or && $or < $account, '"or register with your email" is not between Google and the account part');

        $main = $this->part('~<main.*</main>~s', $html, 'main');
        $this->assertDoesNotMatchRegularExpression('~about you~i', strip_tags($main));
        $this->assertDoesNotMatchRegularExpression('~\bage\b~i', strip_tags($main));
        $this->assertFalse($this->hasBox($html, 'age'), 'the page still has an age box');
        $this->assertDoesNotMatchRegularExpression('~<a[^>]*href="[^"]*/sign-in~', $main, 'the page links away to the sign-in page');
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
    }

    /** ENROLL-20 - A refused form creates nothing, keeps what I typed and shows the first problem. */
    #[Test]
    #[DataProvider('refusedGuestForms')]
    public function a_refused_form_creates_nothing_keeps_what_i_typed_and_shows_the_first_problem(array $change, string $message, string $firstProblem): void
    {
        $users = User::count();

        $html = $this->submitAndFollow($this->guestForm($change))
            ->assertOk()
            ->assertSee(__($message))
            ->getContent();

        $this->assertSame($users, User::count(), 'an account was created');
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertGuest();

        // The message sits on a tinted panel with a colored edge.
        $alert = $this->part('~<[a-z]+[^>]*role="alert"[^>]*>~', $html, 'message');
        $this->assertStringContainsString('bg-wash', $alert);
        $this->assertStringContainsString('border-ruling', $alert);

        // The first box with a problem is focused, and only that one.
        $this->assertSame(1, substr_count($html, ' autofocus'), 'not exactly one box is focused');
        $this->assertStringContainsString('autofocus', $this->box($html, $firstProblem));

        $kept = $this->guestForm($change);
        foreach (['name', 'email', 'life_stage_other'] as $box) {
            if ($kept[$box] !== '') {
                $this->assertStringContainsString('value="' . e($kept[$box]) . '"', $this->box($html, $box), "$box was not kept");
            }
        }
        $this->assertStringContainsString('checked', $this->box($html, 'life_stage', 'other'), 'stage of life was not kept');
        $this->assertStringNotContainsString($kept['password'], $html, 'a password was sent back to the page');
    }

    public static function refusedGuestForms(): array
    {
        return [
            'short password' => [['password' => 'Qz7kWp', 'password_confirmation' => 'Qz7kWp'], 'course.password_too_short', 'password'],
            'passwords differ' => [['password_confirmation' => 'another-password'], 'course.passwords_differ', 'password'],
            'no pledge' => [['pledge' => null], 'course.pledge_required', 'pledge'],
            'no name' => [['name' => ''], 'course.name_required', 'name'],
            'not an email' => [['email' => 'not-an-address'], 'course.email_invalid', 'email'],
        ];
    }

    /** ENROLL-21 - An email that already has an account is told to use "I have an account". */
    #[Test]
    public function an_email_that_already_has_an_account_is_told_to_use_i_have_an_account(): void
    {
        $this->accountHolder(['email' => 'taken@example.test']);
        $users = User::count();

        $this->submitAndFollow($this->guestForm(['email' => 'taken@example.test']))
            ->assertOk()
            ->assertSee(__('course.email_taken'));

        $this->assertSame($users, User::count());
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertGuest();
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

    /** ENROLL-24 - The enroll form limits submissions, in either mode. */
    #[Test]
    public function the_enroll_form_refuses_more_than_ten_a_minute_in_either_mode(): void
    {
        $this->accountHolder();

        for ($i = 0; $i < 5; $i++) {
            $this->post(self::ENROLL, $this->guestForm(['pledge' => null]))->assertRedirect();
            $this->post(self::ENROLL, $this->existingForm(['signin_password' => 'not-the-password']))->assertRedirect();
        }
        $users = User::count();

        $this->post(self::ENROLL, $this->existingForm())->assertStatus(429);
        $this->post(self::ENROLL, $this->guestForm())->assertStatus(429);

        $this->assertSame($users, User::count());
        $this->assertGuest();
    }

    /** ENROLL-25 - The enroll page is ready for a second language. */
    #[Test]
    public function the_enroll_template_is_ready_for_a_second_language(): void
    {
        $template = File::get(resource_path('views/course/enroll.blade.php'));

        $text = preg_replace([
            '~\{\{.*?\}\}|\{!!.*?!!\}~s',
            '~\{\{--.*?--\}\}~s',
            '~@\w+\s*(\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))?~',
            '~<[^>]*>~s',
            '~&[a-z]+;~',
        ], ' ', $template);
        $this->assertDoesNotMatchRegularExpression('~[A-Za-z]~', $text, 'English typed into the template: ' . trim(preg_replace('~\s+~', ' ', $text)));

        preg_match_all('~\bclass="([^"]*)"~', $template, $classes);
        $sided = '~^-?(?:m[lr]|p[lr]|border-[lr]|rounded-[lr]|rounded-[tb][lr]|left|right|text-(?:left|right)|float-(?:left|right)|scroll-[mp][lr])(?:-|$)~';
        foreach (preg_split('~\s+~', implode(' ', $classes[1]), -1, PREG_SPLIT_NO_EMPTY) as $class) {
            $bare = substr($class, strrpos($class, ':') === false ? 0 : strrpos($class, ':') + 1);
            $this->assertDoesNotMatchRegularExpression($sided, $bare, "left or right class $class");
        }

        $html = $this->get(self::ENROLL)->assertOk()->getContent();
        $directions = [
            'email' => 'ltr', 'password' => 'ltr', 'password_confirmation' => 'ltr',
            'signin_email' => 'ltr', 'signin_password' => 'ltr',
            'name' => 'auto', 'life_stage_other' => 'auto',
        ];
        foreach ($directions as $box => $dir) {
            $this->assertStringContainsString('dir="' . $dir . '"', $this->box($html, $box), "the $box box is not dir=$dir");
        }
    }

    /** ENROLL-26 - Google refuses an email with a password account, and I stay on the enroll page. Google is faked. */
    #[Test]
    public function google_refusal_keeps_me_on_the_enroll_page(): void
    {
        $user = $this->accountHolder();
        $this->fakeGoogle('has-account@example.test', 'google-other');

        $this->get(self::ENROLL)->assertOk();
        $this->post(self::ENROLL_GOOGLE, ['life_stage' => 'retired'])->assertRedirect(self::COURSE . '/auth/google');

        $html = $this->followingRedirects()
            ->get(self::COURSE . '/auth/callback')
            ->assertOk()
            ->assertSee(__('auth.google_email_taken'))
            ->getContent();

        $h1 = $this->part('~<h1[^>]*>(.*?)</h1>~s', $html, 'heading');
        $this->assertSame(__('course.enroll_heading'), trim(strip_tags($h1)), 'not the enroll page');
        $this->assertStringContainsString('checked', $this->box($html, 'account_mode', 'existing'), '"I have an account" is not chosen');
        $this->assertStringContainsString('checked', $this->box($html, 'life_stage', 'retired'), 'the stage of life chosen was lost');
        $this->assertGuest();

        $this->post(self::ENROLL, $this->existingForm(['life_stage' => 'retired']))->assertRedirect(self::MY_COURSE);
        $this->assertAuthenticatedAs($user);
        $this->assertSame('retired', $user->fresh()->enrollment->life_stage);
    }

    /** ENROLL-27 - Two modes on one page: the boxes of both are there, the needed ones announced, and no script. */
    #[Test]
    public function two_modes_on_one_page_without_a_script(): void
    {
        $html = $this->get(self::ENROLL)->assertOk()->getContent();
        $main = $this->part('~<main.*</main>~s', $html, 'main');

        $this->assertStringContainsString('type="radio"', $this->box($html, 'account_mode', 'new'));
        $this->assertStringContainsString('type="radio"', $this->box($html, 'account_mode', 'existing'));
        $this->assertStringContainsString(e(__('course.mode_new')), $main);
        $this->assertStringContainsString(e(__('course.mode_existing')), $main);
        $this->assertStringContainsString('href="' . self::COURSE . '/password/reset"', $main, '"Forgot your password?" is missing');
        $this->assertStringNotContainsString('<script', $main, 'the enroll page uses a script');

        // No box carries "required", because a hidden required box stops the browser from
        // sending the form. A screen reader still hears which boxes are needed.
        foreach (['name', 'email', 'password', 'password_confirmation', 'signin_email', 'signin_password'] as $box) {
            $tag = $this->box($html, $box);
            $this->assertDoesNotMatchRegularExpression('~\srequired\b~', $tag, "the $box box carries required");
            $this->assertStringContainsString('aria-required="true"', $tag, "the $box box is not announced as needed");
        }
    }

    /** ENROLL-28 - "I have an account" signs me in and enrolls me in one press, with a renewed session. */
    #[Test]
    public function i_have_an_account_signs_me_in_and_enrolls_me_in_one_press(): void
    {
        $user = $this->accountHolder();

        $this->get(self::ENROLL)->assertOk();
        $before = session()->getId();

        $this->post(self::ENROLL, $this->existingForm())->assertRedirect(self::MY_COURSE);

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId(), 'the session was not renewed');
        $enrollment = $user->fresh()->enrollment;
        $this->assertNotNull($enrollment);
        $this->assertSame('working', $enrollment->life_stage);
    }

    /** ENROLL-29 - Already enrolled, "I have an account" just signs me in. */
    #[Test]
    public function already_enrolled_i_have_an_account_just_signs_me_in(): void
    {
        $user = $this->accountHolder();
        Enrollment::factory()->create(['user_id' => $user->id, 'life_stage' => 'student']);

        $this->post(self::ENROLL, $this->existingForm(['life_stage' => 'retired']))->assertRedirect(self::MY_COURSE);

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('enrollments', 1);
        $this->assertSame('student', $user->fresh()->enrollment->life_stage);
    }

    /** ENROLL-30 - A wrong password on the enroll page gets the sign-in page's message. */
    #[Test]
    #[DataProvider('failedSignIns')]
    public function a_wrong_password_on_the_enroll_page_gets_the_sign_in_message(array $change): void
    {
        $this->accountHolder();

        $html = $this->submitAndFollow($this->existingForm($change))
            ->assertOk()
            ->assertSee(__('course.signin_failed'))
            ->getContent();

        $message = strpos($html, e(__('course.signin_failed')));
        $this->assertLessThan(strpos($html, $this->box($html, 'signin_email')), $message, 'the message is not above the email box');
        $this->assertGuest();
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertStringContainsString('checked', $this->box($html, 'account_mode', 'existing'), '"I have an account" is not chosen again');
        $email = $change['signin_email'] ?? 'has-account@example.test';
        $this->assertStringContainsString('value="' . $email . '"', $this->box($html, 'signin_email'));
        $this->assertStringContainsString('checked', $this->box($html, 'life_stage', 'working'));
    }

    public static function failedSignIns(): array
    {
        return [
            'wrong password' => [['signin_password' => 'not-the-password']],
            'unknown email' => [['signin_email' => 'nobody@example.test']],
        ];
    }

    /** ENROLL-30 - An account made through Google is told to continue with Google. */
    #[Test]
    public function an_account_made_through_google_is_told_to_continue_with_google(): void
    {
        $this->accountHolder(['google_id' => 'google-123']);

        $this->submitAndFollow($this->existingForm(['signin_password' => 'any-password-at-all']))
            ->assertOk()
            ->assertSee(__('course.signin_google_account'));

        $this->assertGuest();
    }

    /** ENROLL-32 - The pledge is marked as required, stage of life as optional, and there is no goal question. */
    #[Test]
    public function the_pledge_is_marked_required_and_stage_of_life_optional(): void
    {
        foreach ([null, User::factory()->create()] as $who) {
            if ($who) {
                $this->actingAs($who);
            }
            $html = $this->get(self::ENROLL)->assertOk()->getContent();

            $pledge = $this->part('~<label(?:(?!</label>).)*name="pledge".*?</label>~s', $html, 'pledge label');
            $this->assertStringContainsString(e(__('course.pledge_required_mark')), $pledge);
            $this->assertStringContainsString(e(__('course.stage_label')), $html);
            $this->assertStringContainsString('(optional)', __('course.stage_label'));
            $this->assertFalse($this->hasBox($html, 'goal'), 'the goal question is still on the enroll page');
        }
    }

    /** The first match of a pattern, failing the test with a clear name when it is absent. */
    private function part(string $pattern, string $html, string $what): string
    {
        $this->assertMatchesRegularExpression($pattern, $html, "no $what found");
        preg_match($pattern, $html, $m);

        return $m[1] ?? $m[0];
    }
}
