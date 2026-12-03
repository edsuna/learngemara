<?php

namespace Tests\Feature\Spec;

use App\Models\Enrollment;
use App\Models\GemaraCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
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
 * in the browser suite.
 */
class EnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private const COURSE = 'http://course.localhost';
    private const INTAKE = self::COURSE . '/enroll/about-you';
    private const MY_COURSE = self::COURSE . '/my-course';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function answers(array $overrides = []): array
    {
        return array_merge(['goal' => 'To read a sugya with confidence', 'pledge' => '1'], $overrides);
    }

    private function submitAndFollow(array $answers)
    {
        return $this->followingRedirects()->from(self::INTAKE)->post(self::INTAKE, $answers);
    }

    /** ENROLL-01 - Enrolling as a guest creates an account, then asks the intake. */
    #[Test]
    public function a_guest_registers_and_then_gets_the_intake(): void
    {
        $this->get(self::COURSE . '/enroll')->assertRedirect(self::COURSE . '/register');

        Livewire::test('auth.register')
            ->set('name', 'New Student')
            ->set('email', 'new-student@example.test')
            ->set('password', 'a-good-password')
            ->set('passwordConfirmation', 'a-good-password')
            ->call('register')
            ->assertRedirect(self::INTAKE);

        $this->assertAuthenticated();
        $this->get(self::INTAKE)->assertOk()->assertSee(__('course.goal_label'));
    }

    /** ENROLL-02 - Enrolling while signed in goes straight to the intake. */
    #[Test]
    public function a_signed_in_user_goes_straight_to_the_intake(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(self::COURSE . '/enroll')
            ->assertRedirect(self::INTAKE);
    }

    /** ENROLL-03 - Completing the intake enrolls me. */
    #[Test]
    public function completing_the_intake_enrolls_me(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(self::INTAKE, $this->answers())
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
            ->post(self::INTAKE, ['goal' => '', 'pledge' => '1'])
            ->assertRedirect(self::MY_COURSE);

        $this->assertNull($user->fresh()->enrollment->goal_text);
    }

    /** ENROLL-04 - The form does not mark the goal as required. */
    #[Test]
    public function the_form_does_not_require_a_goal(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(self::INTAKE)->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('~<textarea[^>]*\brequired\b~', $html);
    }

    /** ENROLL-05 - The goal has a length limit. */
    #[Test]
    public function a_goal_over_the_limit_is_refused(): void
    {
        $this->actingAs(User::factory()->create());

        $this->submitAndFollow($this->answers(['goal' => str_repeat('a', 1001)]))
            ->assertSee(__('course.goal_too_long'));

        $this->assertDatabaseCount('enrollments', 0);
    }

    /** ENROLL-05 - A goal exactly at the limit is accepted. */
    #[Test]
    public function a_goal_at_the_limit_is_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(self::INTAKE, $this->answers(['goal' => str_repeat('a', 1000)]))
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

    /** ENROLL-07 - Age and stage of life may be left empty. */
    #[Test]
    public function age_and_stage_may_be_left_empty(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(self::INTAKE, $this->answers(['age' => '', 'life_stage' => '']))
            ->assertRedirect(self::MY_COURSE);

        $this->assertNull($user->fresh()->enrollment->age);
        $this->assertNull($user->fresh()->enrollment->life_stage);
    }

    /** ENROLL-07 - Age and stage of life are stored when given. */
    #[Test]
    public function age_and_stage_are_stored_when_given(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(self::INTAKE, $this->answers(['age' => '19', 'life_stage' => 'Gap year']))
            ->assertRedirect(self::MY_COURSE);

        $this->assertSame(19, $user->fresh()->enrollment->age);
        $this->assertSame('Gap year', $user->fresh()->enrollment->life_stage);
    }

    /** ENROLL-08 - The age must be a real age. */
    #[Test]
    #[DataProvider('notRealAges')]
    public function an_age_that_is_not_real_is_refused(string $age): void
    {
        $this->actingAs(User::factory()->create());

        $this->submitAndFollow($this->answers(['age' => $age]))
            ->assertSee(__('course.age_invalid'));

        $this->assertDatabaseCount('enrollments', 0);
    }

    public static function notRealAges(): array
    {
        return ['words' => ['nineteen'], 'too high' => ['121'], 'zero' => ['0'], 'negative' => ['-5'], 'decimal' => ['18.5']];
    }

    /** ENROLL-09 - The age box does not reveal the minimum age. */
    #[Test]
    public function the_age_box_does_not_reveal_the_minimum_age(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(self::INTAKE)->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<input[^>]*name="age"[^>]*type="number"|<input[^>]*type="number"[^>]*name="age"~', $html);
        $this->assertDoesNotMatchRegularExpression('~<input[^>]*name="age"[^>]*\bmin=~', $html);

        preg_match('~<main.*</main>~s', $html, $main);
        $this->assertDoesNotMatchRegularExpression('~\b13\b~', strip_tags($main[0]));
    }

    /** ENROLL-10 - Someone under 13 cannot enroll, and their account goes. */
    #[Test]
    public function someone_under_13_with_no_cases_is_removed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->submitAndFollow($this->answers(['age' => '12']))
            ->assertOk()
            ->assertSee(__('course.under_13'));

        $this->assertDatabaseCount('enrollments', 0);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertGuest();
    }

    /** ENROLL-10 - Thirteen is old enough. */
    #[Test]
    public function thirteen_can_enroll(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(self::INTAKE, $this->answers(['age' => '13']))
            ->assertRedirect(self::MY_COURSE);

        $this->assertDatabaseCount('enrollments', 1);
    }

    /** ENROLL-11 - Someone under 13 with cases keeps them for review. */
    #[Test]
    public function someone_under_13_with_cases_is_kept_for_review(): void
    {
        $user = User::factory()->create();
        $case = GemaraCase::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);
        Log::spy();

        $this->submitAndFollow($this->answers(['age' => '12']))
            ->assertOk()
            ->assertSee(__('course.under_13'));

        $this->assertDatabaseCount('enrollments', 0);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('gemara_cases', ['id' => $case->id]);
        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context) => $context['user_id'] === $user->id
        );
    }

    /** ENROLL-12 - An enrolled person is sent to their course page. */
    #[Test]
    public function an_enrolled_person_goes_to_their_course_page(): void
    {
        $this->actingAs(Enrollment::factory()->create()->user);

        $this->get(self::COURSE . '/enroll')->assertRedirect(self::MY_COURSE);
        $this->get(self::INTAKE)->assertRedirect(self::MY_COURSE);
    }

    /** ENROLL-12 - Submitting again changes nothing. */
    #[Test]
    public function submitting_twice_keeps_one_enrollment_and_the_first_answers(): void
    {
        $enrollment = Enrollment::factory()->create(['goal_text' => 'My first answer']);

        $this->actingAs($enrollment->user)
            ->post(self::INTAKE, $this->answers(['goal' => 'A different answer']))
            ->assertRedirect(self::MY_COURSE);

        $this->assertDatabaseCount('enrollments', 1);
        $this->assertSame('My first answer', $enrollment->fresh()->goal_text);
    }

    /** ENROLL-13 - The intake needs an account, and returns after sign-in. */
    #[Test]
    public function the_intake_needs_an_account_and_returns_after_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'a-good-password']);

        $this->get(self::INTAKE)->assertRedirect(self::COURSE . '/login');

        Livewire::test('auth.login')
            ->set('email', $user->email)
            ->set('password', 'a-good-password')
            ->call('authenticate')
            ->assertRedirect(self::INTAKE);
    }

    /** ENROLL-13 - A guest cannot submit the intake. */
    #[Test]
    public function a_guest_cannot_submit_the_intake(): void
    {
        $this->post(self::INTAKE, $this->answers())->assertRedirect(self::COURSE . '/login');

        $this->assertDatabaseCount('enrollments', 0);
    }

    /** ENROLL-14 - My course page needs an account, and returns after sign-in. */
    #[Test]
    public function my_course_needs_an_account_and_returns_after_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'a-good-password']);
        Enrollment::factory()->create(['user_id' => $user->id]);

        $this->get(self::MY_COURSE)->assertRedirect(self::COURSE . '/login');

        Livewire::test('auth.login')
            ->set('email', $user->email)
            ->set('password', 'a-good-password')
            ->call('authenticate')
            ->assertRedirect(self::MY_COURSE);
    }

    /** ENROLL-15 - My course page sends me to enroll if I have not. */
    #[Test]
    public function my_course_sends_someone_not_enrolled_to_the_intake(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(self::MY_COURSE)
            ->assertRedirect(self::INTAKE);
    }

    /** ENROLL-16 - The register page offers Google, from the course and from the tool. */
    #[Test]
    public function the_register_page_offers_google_on_both_addresses(): void
    {
        $this->get(self::COURSE . '/register')
            ->assertOk()
            ->assertSee('href="' . self::COURSE . '/auth/google"', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('/auth/google"', false);
    }

    /** ENROLL-17 - Google during enrolling returns to the intake. Google is faked here. */
    #[Test]
    public function google_during_enrolling_returns_to_the_intake(): void
    {
        $googleUser = new SocialiteUser();
        $googleUser->id = 'google-enrolling';
        $googleUser->name = 'Google Student';
        $googleUser->email = 'google-student@example.test';

        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(self::COURSE . '/enroll');

        $this->get(self::COURSE . '/auth/callback')->assertRedirect(self::INTAKE);

        $this->assertAuthenticated();
    }
}
