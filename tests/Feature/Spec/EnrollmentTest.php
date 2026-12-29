<?php

namespace Tests\Feature\Spec;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * docs/spec/enrollment.md
 *
 * Requests name the course address explicitly, because that is what selects
 * these routes. Messages are checked through the page the person ends up on, so
 * a message nobody can see fails the test. Copy comes from lang keys, so editing
 * lang/en/course.php cannot break anything here. ENROLL-18, ENROLL-31 and the
 * pop-up opening over the page live in the browser suite. Google is faked in
 * every test here: these tests do not prove the real Google sign-in works.
 */
class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private const COURSE = 'http://course.localhost';
    private const ENROLL = self::COURSE . '/enroll';
    private const MY_COURSE = self::COURSE . '/my-course';
    private const SIGN_IN = self::COURSE . '/sign-in';
    /** Google, started from the enroll page, comes back to it. */
    private const GOOGLE_FROM_ENROLL = self::COURSE . '/sign-in/google?from=%2Fenroll';

    /** The pages a person reads, where a signed-in person is enrolled (ENROLL-33). */
    private const READING_PAGES = ['/', '/privacy', '/contact', '/accessibility', '/my-course', '/enroll'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function signUpForm(array $overrides = []): array
    {
        return array_merge([
            'name' => 'New Student',
            'email' => 'new-student@example.test',
            'password' => 'a-good-password',
            'password_confirmation' => 'a-good-password',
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

    /** The opening tag of the box with this name. */
    private function box(string $html, string $name): string
    {
        return $this->part('~<(?:input|textarea|select)[^>]*\bname="' . preg_quote($name, '~') . '"[^>]*>~', $html, "$name box");
    }

    /** The page's main part, without the sign-in pop-up the layout may carry. */
    private function main(string $html): string
    {
        return $this->part('~<main.*</main>~s', $html, 'main');
    }

    /** ENROLL-01 - A new person signs up and enrolls in one press. */
    #[Test]
    public function a_new_person_signs_up_and_enrolls_in_one_press(): void
    {
        $main = $this->main($this->get(self::ENROLL)->assertOk()->getContent());
        foreach (['name', 'email', 'password', 'password_confirmation'] as $box) {
            $this->assertTrue($this->hasBox($main, $box), "the enroll page has no $box box");
        }

        $this->post(self::ENROLL, $this->signUpForm())->assertRedirect(self::MY_COURSE);

        $user = User::where('email', 'new-student@example.test')->first();
        $this->assertNotNull($user, 'no account was created');
        $this->assertSame('New Student', $user->name);
        $this->assertTrue(Hash::check('a-good-password', $user->password));
        $this->assertAuthenticatedAs($user);
        $enrollment = $user->enrollment;
        $this->assertNotNull($enrollment, 'no enrollment was created');
        $this->assertNull($enrollment->life_stage, 'a stage of life was stored');
        $this->assertNull($enrollment->pledge_at, 'a pledge date was stored before any pledge');
    }

    /** ENROLL-12 - Enrolled, I am sent to my course page, and never enrolled twice. */
    #[Test]
    public function an_enrolled_person_goes_to_their_course_page_and_stays_enrolled_once(): void
    {
        $enrollment = Enrollment::factory()->create(['life_stage' => 'student']);
        $pledged = $enrollment->pledge_at->toDateTimeString();

        $this->actingAs($enrollment->user)->get(self::ENROLL)->assertRedirect(self::MY_COURSE);
        $this->actingAs($enrollment->user)->post(self::ENROLL, $this->signUpForm())->assertRedirect(self::MY_COURSE);

        $this->assertDatabaseCount('enrollments', 1);
        $this->assertSame('student', $enrollment->fresh()->life_stage);
        $this->assertSame($pledged, $enrollment->fresh()->pledge_at->toDateTimeString());
    }

    /** ENROLL-14 - My course page needs an account, and returns after sign-in. */
    #[Test]
    public function my_course_needs_an_account_and_returns_after_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'a-good-password']);
        Enrollment::factory()->create(['user_id' => $user->id]);

        $this->get(self::MY_COURSE)->assertRedirect(self::COURSE . '/login');

        // The course sign-in page (docs/spec/course-signin.md).
        $this->post(self::SIGN_IN, ['email' => $user->email, 'password' => 'a-good-password'])
            ->assertRedirect(self::MY_COURSE);
    }

    /** ENROLL-16 - Sign in comes first, then Google, before the sign-up boxes. */
    #[Test]
    public function google_comes_before_the_sign_up_boxes(): void
    {
        $main = $this->main($this->get(self::ENROLL)->assertOk()->assertSee(__('course.google_button'))->getContent());

        $signIn = $this->part('~<a[^>]*data-signin-open[^>]*>~', $main, 'Sign in');
        $google = $this->part('~<a[^>]*href="' . preg_quote(self::GOOGLE_FROM_ENROLL, '~') . '"[^>]*>~', $main, 'Google link');
        $this->assertLessThan(strpos($main, $google), strpos($main, $signIn), '"Already have an account? Sign in" does not come first');
        $this->assertLessThan(strpos($main, $this->box($main, 'name')), strpos($main, $google), 'Google does not come before the sign-up boxes');
    }

    /** ENROLL-19 - The enroll page says what it is. */
    #[Test]
    public function the_enroll_page_says_what_it_is(): void
    {
        $html = $this->get(self::ENROLL)->assertOk()->getContent();
        $main = $this->main($html);

        $h1 = $this->part('~<h1[^>]*>(.*?)</h1>~s', $main, 'heading');
        $this->assertSame(__('course.enroll_heading'), trim(strip_tags($h1)));
        $this->assertStringContainsString(e(__('course.enroll_welcome')), $main);

        $this->assertSame('or sign up with your email', __('course.or_email'));
        $haveAccount = strpos($main, e(__('course.have_account')));
        $google = strpos($main, self::GOOGLE_FROM_ENROLL);
        $this->assertTrue($haveAccount !== false && $haveAccount < $google, '"Already have an account? Sign in" does not come before Google');
        $or = strpos($main, e(__('course.or_email')));
        $name = strpos($main, $this->box($main, 'name'));
        $this->assertNotFalse($or, '"or sign up with your email" is missing');
        $this->assertTrue($google < $or && $or < $name, '"or sign up with your email" is not between Google and the sign-up boxes');

        $this->assertDoesNotMatchRegularExpression('~about you~i', strip_tags($main));
        $this->assertDoesNotMatchRegularExpression('~\bage\b~i', strip_tags($main));
        $this->assertFalse($this->hasBox($main, 'age'), 'the page still has an age box');
    }

    /** ENROLL-20 - A refused form creates nothing, keeps what I typed and shows the first problem. */
    #[Test]
    #[DataProvider('refusedForms')]
    public function a_refused_form_creates_nothing_keeps_what_i_typed_and_shows_the_first_problem(array $change, string $message, string $firstProblem): void
    {
        $users = User::count();

        $html = $this->submitAndFollow($this->signUpForm($change))
            ->assertOk()
            ->assertSee(__($message))
            ->getContent();
        $main = $this->main($html);

        $this->assertSame($users, User::count(), 'an account was created');
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertGuest();

        // The message sits on a tinted panel with a colored edge.
        $alert = $this->part('~<[a-z]+[^>]*role="alert"[^>]*>~', $main, 'message');
        $this->assertStringContainsString('bg-wash', $alert);
        $this->assertStringContainsString('border-ruling', $alert);

        // The first box with a problem is focused, and only that one.
        $this->assertSame(1, substr_count($html, ' autofocus'), 'not exactly one box is focused');
        $this->assertStringContainsString('autofocus', $this->box($main, $firstProblem));

        $kept = $this->signUpForm($change);
        foreach (['name', 'email'] as $box) {
            if ($kept[$box] !== '') {
                $this->assertStringContainsString('value="' . e($kept[$box]) . '"', $this->box($main, $box), "$box was not kept");
            }
        }
        $this->assertStringNotContainsString($kept['password'], $html, 'a password was sent back to the page');
    }

    public static function refusedForms(): array
    {
        return [
            'short password' => [['password' => 'Qz7kWp', 'password_confirmation' => 'Qz7kWp'], 'course.password_too_short', 'password'],
            'passwords differ' => [['password_confirmation' => 'another-password'], 'course.passwords_differ', 'password'],
            'no name' => [['name' => ''], 'course.name_required', 'name'],
            'not an email' => [['email' => 'not-an-address'], 'course.email_invalid', 'email'],
        ];
    }

    /** ENROLL-21 - An email that already has an account is told to sign in instead. */
    #[Test]
    public function an_email_that_already_has_an_account_is_told_to_sign_in_instead(): void
    {
        $this->accountHolder(['email' => 'taken@example.test']);
        $users = User::count();

        $main = $this->main($this->submitAndFollow($this->signUpForm(['email' => 'taken@example.test']))
            ->assertOk()
            ->assertSee(__('course.email_taken'))
            ->getContent());

        $this->assertStringNotContainsString('I have an account', __('course.email_taken'), 'the message names a mode that is gone');
        $this->assertMatchesRegularExpression('~<a[^>]*data-signin-open[^>]*>~', $main, 'no Sign in to choose instead');
        $this->assertSame($users, User::count());
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertGuest();
    }

    /** ENROLL-23 - The enroll page looks like the other course pages. */
    #[Test]
    public function the_enroll_page_looks_like_the_other_course_pages(): void
    {
        $html = $this->get(self::ENROLL)->assertOk()->getContent();

        $this->assertStringContainsString('data-course', $html, 'not the course layout');
        $this->assertMatchesRegularExpression('~<nav~', $html, 'no course header');
        $this->part('~<footer.*?</footer>~s', $html, 'footer');
        $submit = $this->part('~<button[^>]*type="submit"[^>]*>~s', $this->main($html), 'submit button');
        $this->assertStringContainsString('data-button', $submit, 'the submit button is not the shared course button');
    }

    /** ENROLL-24 - The enroll form limits submissions. */
    #[Test]
    public function the_enroll_form_refuses_more_than_ten_a_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(self::ENROLL, $this->signUpForm(['password_confirmation' => 'differs']))->assertRedirect();
        }
        $users = User::count();

        $this->post(self::ENROLL, $this->signUpForm())->assertStatus(429);

        $this->assertSame($users, User::count());
        $this->assertGuest();
    }

    /** ENROLL-25 - The enroll page is ready for a second language. */
    #[Test]
    #[DataProvider('enrollTemplates')]
    public function the_enroll_template_is_ready_for_a_second_language(string $file): void
    {
        $template = File::get(resource_path($file));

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

        $main = $this->main($this->get(self::ENROLL)->assertOk()->getContent());
        $directions = ['email' => 'ltr', 'password' => 'ltr', 'password_confirmation' => 'ltr', 'name' => 'auto'];
        foreach ($directions as $box => $dir) {
            $this->assertStringContainsString('dir="' . $dir . '"', $this->box($main, $box), "the $box box is not dir=$dir");
        }
    }

    /** ENROLL-26 - Google refuses an email with a password account, and I stay on the enroll page. Google is faked. */
    #[Test]
    public function google_refusal_keeps_me_on_the_enroll_page(): void
    {
        $this->accountHolder();
        $this->fakeGoogle('has-account@example.test', 'google-other');

        $this->get(self::ENROLL)->assertOk();
        $this->get(self::GOOGLE_FROM_ENROLL)->assertRedirect(self::COURSE . '/auth/google');

        $html = $this->followingRedirects()
            ->get(self::COURSE . '/auth/callback')
            ->assertOk()
            ->getContent();
        $main = $this->main($html);

        $h1 = $this->part('~<h1[^>]*>(.*?)</h1>~s', $main, 'heading');
        $this->assertSame(__('course.enroll_heading'), trim(strip_tags($h1)), 'not the enroll page');
        $this->assertStringContainsString(e(__('auth.google_email_taken')), $main, 'the message is not on the page');
        $this->assertMatchesRegularExpression('~<a[^>]*data-signin-open[^>]*>~', $main, 'no Sign in beside the message');
        // Beside Sign in, at the top: before Google.
        $message = strpos($main, e(__('auth.google_email_taken')));
        $this->assertLessThan(strpos($main, self::GOOGLE_FROM_ENROLL), $message, 'the message is not at the top, beside Sign in');
        $this->assertGuest();
    }

    /** ENROLL-33 - Signed in on the course address means enrolled: each reading page enrolls. */
    #[Test]
    #[DataProvider('readingPages')]
    public function each_reading_page_enrolls_someone_signed_in(string $page): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(self::COURSE . $page);

        $enrollment = $user->fresh()->enrollment;
        $this->assertNotNull($enrollment, "$page did not enroll a signed-in person");
        $this->assertNull($enrollment->life_stage);
        $this->assertNull($enrollment->goal_text);
        $this->assertNull($enrollment->pledge_at);
    }

    public static function readingPages(): array
    {
        return array_combine(self::READING_PAGES, array_map(fn ($page) => [$page], self::READING_PAGES));
    }

    /** ENROLL-33 - Enrolled on arrival: the top bar shows My course on that same page, and Enroll leads to it. */
    #[Test]
    public function signed_in_on_the_course_address_means_enrolled(): void
    {
        $user = User::factory()->create();

        $nav = $this->part('~<nav.*?</nav>~s', $this->actingAs($user)->get(self::COURSE . '/')->assertOk()->getContent(), 'top bar');
        $this->assertStringContainsString('href="' . self::MY_COURSE . '"', $nav, 'the top bar does not show My course');

        $this->actingAs($user->fresh())->get(self::ENROLL)->assertRedirect(self::MY_COURSE);

        // Another person, who opens only the privacy page.
        $other = User::factory()->create();
        $this->actingAs($other)->get(self::COURSE . '/privacy')->assertOk();
        $this->assertNotNull($other->fresh()->enrollment, 'the privacy page alone did not enroll');
        $this->assertDatabaseCount('enrollments', 2);
    }

    /** ENROLL-34 - No enrollment for a guest, on the click-through, on the tool's address, or by the guest pages. */
    #[Test]
    public function no_enrollment_for_a_guest_the_click_through_the_tool_or_the_guest_pages(): void
    {
        foreach (self::READING_PAGES as $page) {
            $this->get(self::COURSE . $page);
        }
        $this->assertDatabaseCount('enrollments', 0);

        config()->set('course.screens', true);
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach (['/screens', '/screens/my-course/in-progress', '/screens/lesson/intro'] as $screen) {
            $this->get(self::COURSE . $screen)->assertOk();
        }
        // The tool's address in full: a bare path is built on the last request's address.
        $this->get(config('app.url') . '/')->assertOk();
        $this->get(config('app.url') . '/gemara_cases')->assertOk();
        $this->get(self::SIGN_IN);
        $this->get(self::COURSE . '/password/reset');

        $this->assertDatabaseCount('enrollments', 0);
    }

    /** ENROLL-35 - The enroll page holds only sign in and sign up. */
    #[Test]
    public function the_enroll_page_holds_only_sign_in_and_sign_up(): void
    {
        $html = $this->get(self::ENROLL)->assertOk()->getContent();
        $main = $this->main($html);

        $this->assertStringContainsString(e(__('course.have_account')), $main, '"Already have an account?" is missing');
        $signIn = $this->part('~<a[^>]*data-signin-open[^>]*>~', $main, 'Sign in on the enroll page');
        // In that order: Sign in, Google, the sign-up boxes.
        $this->assertLessThan(strpos($main, self::GOOGLE_FROM_ENROLL), strpos($main, $signIn), 'Sign in is not first');
        $this->assertLessThan(strpos($main, $this->box($main, 'name')), strpos($main, self::GOOGLE_FROM_ENROLL), 'Google is not before the boxes');
        $this->assertStringContainsString('href="' . self::SIGN_IN . '?from=%2Fenroll"', $signIn, 'without a script, Sign in does not reach the sign-in page');
        $this->assertMatchesRegularExpression('~<dialog[^>]*data-signin-dialog~', $html, 'there is no pop-up to open');

        foreach (['life_stage', 'life_stage_other', 'pledge', 'goal', 'account_mode', 'signin_email', 'signin_password'] as $box) {
            $this->assertFalse($this->hasBox($main, $box), "the enroll page still has the $box box");
        }
    }

    /** ENROLL-35 - Signing in from the enroll page's pop-up enrolls me and leads to my course. */
    #[Test]
    public function signing_in_from_the_enroll_page_enrolls_me(): void
    {
        $user = $this->accountHolder();

        $this->get(self::ENROLL)->assertOk();
        $this->post(self::SIGN_IN, ['email' => $user->email, 'password' => 'a-good-password', 'from' => '/enroll', 'via' => 'dialog'])
            ->assertRedirect(self::ENROLL);
        $this->get(self::ENROLL)->assertRedirect(self::MY_COURSE);

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->enrollment);
    }

    /** ENROLL-35 - Without a script, Sign in reaches the sign-in page and comes back to enroll me. */
    #[Test]
    public function without_a_script_sign_in_from_the_enroll_page_still_enrolls_me(): void
    {
        $user = $this->accountHolder();

        $this->get(self::SIGN_IN . '?from=%2Fenroll')->assertOk();
        $this->post(self::SIGN_IN, ['email' => $user->email, 'password' => 'a-good-password'])->assertRedirect(self::ENROLL);
        $this->get(self::ENROLL)->assertRedirect(self::MY_COURSE);

        $this->assertNotNull($user->fresh()->enrollment);
    }

    /** ENROLL-36 - Google from the enroll page enrolls me. Google is faked. */
    #[Test]
    public function google_from_the_enroll_page_enrolls_me(): void
    {
        $this->fakeGoogle('google-student@example.test');

        $this->get(self::ENROLL)->assertOk();
        $this->get(self::GOOGLE_FROM_ENROLL)->assertRedirect(self::COURSE . '/auth/google');
        $this->get(self::COURSE . '/auth/callback')->assertRedirect(self::ENROLL);
        $this->get(self::ENROLL)->assertRedirect(self::MY_COURSE);

        $user = User::where('email', 'google-student@example.test')->first();
        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->enrollment, 'Google from the enroll page did not enroll');
    }

    /** ENROLL-37 - Two pages at once make one enrollment: the second meets the first and does not fail. */
    #[Test]
    public function two_pages_at_once_make_one_enrollment(): void
    {
        $user = User::factory()->create();
        // The first page has looked and found no enrollment ...
        $user->load('enrollment');
        $this->assertNull($user->enrollment);
        // ... and the second page enrolls the person in the meantime.
        DB::table('enrollments')->insert(['user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)->get(self::COURSE . '/privacy')->assertOk();

        $this->assertDatabaseCount('enrollments', 1);
    }

    /** ENROLL-38 - People enrolled before keep their answers; someone enrolled now has no pledge date. */
    #[Test]
    public function people_enrolled_before_keep_their_answers(): void
    {
        $earlier = Enrollment::factory()->create(['life_stage' => 'Gap year', 'goal_text' => 'Learn to read a sugya']);
        $before = $earlier->fresh()->only(['life_stage', 'goal_text', 'pledge_at']);

        foreach (self::READING_PAGES as $page) {
            $this->actingAs($earlier->user)->get(self::COURSE . $page);
        }

        $this->assertEquals($before, $earlier->fresh()->only(['life_stage', 'goal_text', 'pledge_at']));
        $this->assertDatabaseCount('enrollments', 1);

        $this->post(self::COURSE . '/logout');
        $this->post(self::ENROLL, $this->signUpForm())->assertRedirect(self::MY_COURSE);
        $this->assertNull(User::where('email', 'new-student@example.test')->first()->enrollment->pledge_at);
    }

    /** ENROLL-39 - The pledge date may be empty, and going back never invents one. */
    #[Test]
    public function the_pledge_date_may_be_empty_and_going_back_never_invents_one(): void
    {
        $migration = require database_path('migrations/2026_12_23_000000_make_pledge_at_nullable_on_enrollments.php');
        $user = User::factory()->create();
        DB::table('enrollments')->insert(['user_id' => $user->id, 'pledge_at' => null, 'created_at' => now(), 'updated_at' => now()]);

        try {
            $migration->down();
            $this->fail('going back did not stop while an enrollment has no pledge date');
        } catch (RuntimeException $stopped) {
            $this->assertStringContainsString('no pledge date', $stopped->getMessage());
        }
        $this->assertNull(DB::table('enrollments')->where('user_id', $user->id)->value('pledge_at'), 'a pledge date was filled in');
        $this->assertTrue($this->pledgeDateMayBeEmpty(), 'the stopped rollback changed the column');

        DB::table('enrollments')->delete();
        Enrollment::factory()->create();
        $migration->down();
        $this->assertFalse($this->pledgeDateMayBeEmpty(), 'going back did not make the pledge date required');

        $migration->up();
        $this->assertTrue($this->pledgeDateMayBeEmpty());
    }

    private function pledgeDateMayBeEmpty(): bool
    {
        return (bool) collect(Schema::getColumns('enrollments'))->firstWhere('name', 'pledge_at')['nullable'];
    }

    public static function enrollTemplates(): array
    {
        return [
            'the page' => ['views/course/enroll.blade.php'],
            'the shared form' => ['views/components/course/enroll-form.blade.php'],
            'the pop-up' => ['views/components/course/enroll-dialog.blade.php'],
        ];
    }

    /** The Enroll pop-up on a page, or null when the page has none. */
    private function enrollDialog(string $html): ?string
    {
        return preg_match('~<dialog[^>]*data-enroll-dialog.*?</dialog>~s', $html, $m) ? $m[0] : null;
    }

    /** The sign-in pop-up on a page, or null when the page has none. */
    private function signInDialog(string $html): ?string
    {
        return preg_match('~<dialog[^>]*data-signin-dialog.*?</dialog>~s', $html, $m) ? $m[0] : null;
    }

    /** Signing up from the Enroll pop-up on a page. */
    private function signUpFromPopUp(string $page, array $form = [])
    {
        return $this->post(self::ENROLL, array_merge($this->signUpForm(), ['from' => $page, 'via' => 'dialog'], $form));
    }

    /** ENROLL-40 - Every Enroll button on the landing page opens the Enroll pop-up for a guest; signed in, there is none. */
    #[Test]
    public function every_enroll_button_opens_the_enroll_pop_up(): void
    {
        $html = $this->get(self::COURSE . '/')->assertOk()->getContent();

        preg_match_all('~<a[^>]*href="' . preg_quote(self::ENROLL, '~') . '"[^>]*>~', $this->main($html), $links);
        $this->assertCount(3, $links[0], 'the landing page does not have its three Enroll buttons: the top, under the numbered boxes (COURSE-27), the closing panel');
        foreach ($links[0] as $link) {
            $this->assertStringContainsString('data-enroll-open', $link, 'an Enroll button does not open the pop-up');
        }
        $this->assertNotNull($this->enrollDialog($html), 'no Enroll pop-up on the landing page');

        $signedIn = $this->actingAs(User::factory()->create())->get(self::COURSE . '/')->assertOk()->getContent();
        $this->assertNull($this->enrollDialog($signedIn), 'an Enroll pop-up for someone signed in');
        $this->assertStringContainsString(e(__('course.go_to_my_course')), $signedIn);
    }

    /** ENROLL-41 - The Enroll pop-up's order. */
    #[Test]
    public function the_enroll_pop_ups_order(): void
    {
        $dialog = $this->enrollDialog($this->get(self::COURSE . '/')->assertOk()->getContent());
        $this->assertNotNull($dialog, 'no Enroll pop-up');

        $this->assertMatchesRegularExpression('~<dialog[^>]*aria-labelledby="([^"]+)"~', $dialog);
        preg_match('~aria-labelledby="([^"]+)"~', $dialog, $id);
        $heading = $this->part('~<h2[^>]*id="' . preg_quote($id[1], '~') . '"[^>]*>(.*?)</h2>~s', $dialog, 'the pop-up\'s heading');
        $this->assertSame(__('course.enroll_heading'), trim(strip_tags($heading)));
        $this->assertMatchesRegularExpression('~<button[^>]*data-dialog-close~', $dialog, 'no close button');
        $this->assertStringNotContainsString(e(__('course.enroll_welcome')), $dialog, 'the pop-up has a welcome line');

        $order = [
            'Already have an account? Sign in' => strpos($dialog, e(__('course.have_account'))),
            'Continue with Google' => strpos($dialog, self::GOOGLE_FROM_ENROLL),
            'or sign up with your email' => strpos($dialog, e(__('course.or_email'))),
            'the name box' => strpos($dialog, $this->box($dialog, 'name')),
            'the confirm box' => strpos($dialog, $this->box($dialog, 'password_confirmation')),
            'the Enroll button' => strpos($dialog, $this->part('~<button[^>]*type="submit"[^>]*>~', $dialog, 'Enroll button')),
            'the data line' => strpos($dialog, e(__('course.data_line'))),
        ];
        $previous = -1;
        foreach ($order as $what => $at) {
            $this->assertNotFalse($at, "$what is missing from the pop-up");
            $this->assertGreaterThan($previous, $at, "$what is out of order");
            $previous = $at;
        }
        $this->assertMatchesRegularExpression('~<a[^>]*data-signin-open[^>]*>~', $dialog, 'Sign in at the top does not switch');
    }

    /** ENROLL-43 - Signing up from the pop-up leads to my course. */
    #[Test]
    public function signing_up_from_the_pop_up_leads_to_my_course(): void
    {
        $this->get(self::COURSE . '/')->assertOk();
        $this->signUpFromPopUp('/')->assertRedirect(self::MY_COURSE);

        $user = User::where('email', 'new-student@example.test')->first();
        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->enrollment);
    }

    /** ENROLL-43 - Signing in by way of Enroll leads to my course. */
    #[Test]
    public function signing_in_by_way_of_enroll_leads_to_my_course(): void
    {
        $user = $this->accountHolder();

        // The switch sends my course as the page to return to.
        $this->post(self::SIGN_IN, ['email' => $user->email, 'password' => 'a-good-password', 'from' => '/my-course', 'via' => 'dialog'])
            ->assertRedirect(self::MY_COURSE);
        $this->get(self::MY_COURSE)->assertOk();
        $this->assertNotNull($user->fresh()->enrollment);
    }

    /** ENROLL-44 - A refused sign-up keeps me in the pop-up, with the messages in it and the first problem focused. */
    #[Test]
    public function a_refused_sign_up_keeps_me_in_the_pop_up(): void
    {
        $users = User::count();

        $this->signUpFromPopUp('/', ['password_confirmation' => 'another-password'])->assertRedirect(self::COURSE);
        $html = $this->get(self::COURSE . '/')->assertOk()->getContent();

        $dialog = $this->enrollDialog($html);
        $this->assertNotNull($dialog, 'no Enroll pop-up');
        $this->assertMatchesRegularExpression('~<dialog[^>]*data-open-on-load~', $dialog, 'the pop-up is not opened again');
        $this->assertStringContainsString(e(__('course.passwords_differ')), $dialog, 'the message is not in the pop-up');
        $alert = $this->part('~<[a-z]+[^>]*role="alert"[^>]*>~', $dialog, 'message');
        $this->assertStringContainsString('bg-wash', $alert);
        $this->assertStringContainsString('border-ruling', $alert);
        $this->assertStringContainsString('autofocus', $this->box($dialog, 'password'), 'the first box with a problem is not focused');
        $this->assertSame(1, substr_count($html, ' autofocus'), 'not exactly one box is focused');
        $this->assertStringContainsString('value="New Student"', $this->box($dialog, 'name'));
        $this->assertStringContainsString('value="new-student@example.test"', $this->box($dialog, 'email'));
        $this->assertDoesNotMatchRegularExpression('~<input[^>]*type="password"[^>]*value="[^"]+"~', $dialog, 'a password box is not empty');

        $this->assertStringNotContainsString(e(__('course.passwords_differ')), $this->signInDialog($html) ?? '', 'the sign-in pop-up shows the message');
        $this->assertStringNotContainsString(e(__('course.passwords_differ')), $this->main($html), 'the message shows on the page behind');
        $this->assertSame($users, User::count());
        $this->assertGuest();

        // On a page with no Enroll button the pop-up opens again there too.
        $this->signUpFromPopUp('/privacy', ['name' => ''])->assertRedirect(self::COURSE . '/privacy');
        $this->assertMatchesRegularExpression('~<dialog[^>]*data-open-on-load~', $this->enrollDialog($this->get(self::COURSE . '/privacy')->getContent()) ?? '');
    }

    /** ENROLL-45 - Google from the Enroll pop-up goes by way of the enroll page. */
    #[Test]
    public function google_from_the_enroll_pop_up_goes_by_way_of_the_enroll_page(): void
    {
        $dialog = $this->enrollDialog($this->get(self::COURSE . '/')->assertOk()->getContent());
        $this->assertNotNull($dialog, 'no Enroll pop-up');
        $google = html_entity_decode($this->part('~<a[^>]*href="([^"]*/sign-in/google[^"]*)"~', $dialog, 'Google in the pop-up'));
        $this->assertSame(self::GOOGLE_FROM_ENROLL, $google);
    }

    /** ENROLL-46 - Without a script, Enroll reaches the enroll page, and signing up there leads to my course. */
    #[Test]
    public function without_a_script_enroll_reaches_the_enroll_page(): void
    {
        $main = $this->main($this->get(self::COURSE . '/')->assertOk()->getContent());
        $this->assertMatchesRegularExpression('~<a[^>]*href="' . preg_quote(self::ENROLL, '~') . '"~', $main);

        $this->get(self::ENROLL)->assertOk();
        $this->post(self::ENROLL, $this->signUpForm())->assertRedirect(self::MY_COURSE);
    }

    /** ENROLL-47 - No Enroll pop-up on the enroll page, the sign-in page, for someone signed in, or on the click-through. */
    #[Test]
    public function where_the_enroll_pop_up_is_not(): void
    {
        $enroll = $this->get(self::ENROLL)->assertOk()->getContent();
        $this->assertNull($this->enrollDialog($enroll), 'an Enroll pop-up on the enroll page');
        $signIn = $this->signInDialog($enroll);
        $this->assertNotNull($signIn, 'no sign-in pop-up on the enroll page');
        $this->assertMatchesRegularExpression('~<a[^>]*data-enroll-open[^>]*>~', $signIn, '"Enroll for free" does not act in the pop-up');

        $page = $this->get(self::SIGN_IN)->assertOk()->getContent();
        $this->assertNull($this->enrollDialog($page), 'an Enroll pop-up on the sign-in page');
        $this->assertMatchesRegularExpression('~<a[^>]*href="' . preg_quote(self::ENROLL, '~') . '"[^>]*>\s*' . preg_quote(e(__('course.enroll_for_free')), '~') . '~', $page);

        config()->set('course.screens', true);
        foreach (['/screens', '/screens/my-course/in-progress', '/screens/lesson/intro'] as $screen) {
            $this->assertNull($this->enrollDialog($this->get(self::COURSE . $screen)->assertOk()->getContent()), "an Enroll pop-up on $screen");
        }

        $this->actingAs(User::factory()->create());
        foreach (['/', '/privacy'] as $path) {
            $this->assertNull($this->enrollDialog($this->get(self::COURSE . $path)->assertOk()->getContent()), "an Enroll pop-up on $path for someone signed in");
        }
    }

    /** ENROLL-49 - An email that already has an account, in the Enroll pop-up: refused there, told to sign in. */
    #[Test]
    public function an_email_that_already_has_an_account_in_the_enroll_pop_up(): void
    {
        $this->accountHolder(['email' => 'taken@example.test']);
        $users = User::count();

        $this->signUpFromPopUp('/', ['email' => 'taken@example.test'])->assertRedirect(self::COURSE);
        $dialog = $this->enrollDialog($this->get(self::COURSE . '/')->assertOk()->getContent());

        $this->assertNotNull($dialog, 'no Enroll pop-up');
        $this->assertMatchesRegularExpression('~<dialog[^>]*data-open-on-load~', $dialog);
        $this->assertStringContainsString(e(__('course.email_taken')), $dialog, 'the message is not in the pop-up');
        $this->assertStringContainsString('value="taken@example.test"', $this->box($dialog, 'email'), 'the email typed is not kept');
        $this->assertSame($users, User::count());
    }

    /** ENROLL-51 - A Show switch on the password, on the page and in the pop-up, hidden until a script shows it. */
    #[Test]
    public function a_show_switch_on_the_password(): void
    {
        $landing = $this->get(self::COURSE . '/')->assertOk()->getContent();
        $page = $this->main($this->get(self::ENROLL)->assertOk()->getContent());

        foreach (['the pop-up' => $this->enrollDialog($landing) ?? '', 'the page' => $page] as $where => $html) {
            $switch = $this->part('~<button[^>]*data-password-toggle[^>]*>.*?</button>~s', $html, "Show switch in $where");
            $this->assertStringContainsString('type="button"', $switch, "the switch in $where would send the form");
            $this->assertMatchesRegularExpression('~\shidden[\s>]~', $switch, "the switch in $where shows without a script");
            $this->assertStringContainsString('aria-pressed="false"', $switch);
            $this->assertStringContainsString('aria-label="' . e(__('course.password_show_label')) . '"', $switch);
            $this->assertSame(__('course.password_show'), trim(strip_tags($switch)));

            // It names both boxes it shows.
            preg_match('~aria-controls="([^"]+)"~', $switch, $controls);
            $this->assertNotEmpty($controls, "the switch in $where names no box");
            foreach (['password', 'password_confirmation'] as $box) {
                preg_match('~\bid="([^"]+)"~', $this->box($html, $box), $id);
                $this->assertContains($id[1], explode(' ', $controls[1]), "the switch in $where does not name the $box box");
            }
            $this->assertStringContainsString(e(__('course.password_label_short')), $html, "the shorter password label is missing in $where");
        }
        $this->assertSame('Password (8+ characters)', __('course.password_label_short'));
    }

    /** ENROLL-52 - The Enroll button is marked for dimming, and each box's message is ready for the browser to show, hidden. */
    #[Test]
    public function the_enroll_button_carries_its_messages_for_an_early_press(): void
    {
        $landing = $this->get(self::COURSE . '/')->assertOk()->getContent();
        $page = $this->main($this->get(self::ENROLL)->assertOk()->getContent());

        $messages = [
            'name' => 'course.name_required',
            'email' => 'course.email_invalid',
            'password' => 'course.password_too_short',
            'confirm' => 'course.passwords_differ',
        ];
        foreach (['the pop-up' => $this->enrollDialog($landing) ?? '', 'the page' => $page] as $where => $html) {
            $submit = $this->part('~<button[^>]*type="submit"[^>]*>~', $html, "Enroll button in $where");
            $this->assertStringContainsString('data-enroll-submit', $submit, "the Enroll button in $where is not marked");
            // Without a script it looks as before: the dimming is set by the script alone.
            $this->assertStringNotContainsString('data-ready', $submit, "the Enroll button in $where is dimmed without a script");

            foreach ($messages as $box => $key) {
                $message = $this->part('~<p[^>]*data-client-error="' . $box . '"[^>]*>(.*?)</p>~s', $html, "the $box message in $where");
                $this->assertSame(__($key), trim($message), "the $box message in $where has other words");
                $tag = $this->part('~<p[^>]*data-client-error="' . $box . '"[^>]*>~', $html, "the $box message in $where");
                $this->assertMatchesRegularExpression('~\shidden[\s>]~', $tag, "the $box message in $where shows before anything is pressed");
                $this->assertStringContainsString('role="alert"', $tag);
                $this->assertStringContainsString('bg-wash', $tag);
                $this->assertStringContainsString('border-ruling', $tag);
            }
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
