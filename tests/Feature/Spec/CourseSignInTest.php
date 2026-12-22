<?php

namespace Tests\Feature\Spec;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Livewire\Livewire;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * docs/spec/course-signin.md.
 *
 * Requests name the course address, because that is what selects the course
 * routes. Copy comes from lang keys. Google is faked in every test here: these
 * tests do not prove the real Google sign-in works.
 */
class CourseSignInTest extends TestCase
{
    use RefreshDatabase;

    private const COURSE = 'http://course.localhost';
    private const SIGN_IN = self::COURSE . '/sign-in';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function person(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['email' => 'student@example.test', 'password' => 'a-good-password'], $attributes));
    }

    private function signIn(array $form = []): \Illuminate\Testing\TestResponse
    {
        return $this->post(self::SIGN_IN, array_merge(['email' => 'student@example.test', 'password' => 'a-good-password'], $form));
    }

    private function fakeGoogle(string $email, string $id): void
    {
        $googleUser = new SocialiteUser();
        $googleUser->id = $id;
        $googleUser->name = 'Google Person';
        $googleUser->email = $email;

        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    /** The first match of a pattern, failing with a clear name when absent. */
    private function part(string $pattern, string $html, string $what): string
    {
        $this->assertMatchesRegularExpression($pattern, $html, "no $what found");
        preg_match($pattern, $html, $m);

        return $m[1] ?? $m[0];
    }

    /** The address of the top bar's Sign in link on a course page. */
    private function headerSignInLink(string $page): string
    {
        $html = $this->get(self::COURSE . $page)->assertOk()->getContent();
        $nav = $this->part('~<nav.*?</nav>~s', $html, "top bar on $page");

        return html_entity_decode($this->part('~<a[^>]*href="([^"]*/sign-in[^"]*)"~', $nav, "Sign in link on $page"));
    }

    private function assertCourseSignInPage(string $html): void
    {
        $h1 = $this->part('~<h1[^>]*>(.*?)</h1>~s', $html, 'heading');
        $this->assertSame(__('course.signin_heading'), trim(strip_tags($h1)), 'not the course sign-in page');
        $this->assertStringContainsString('data-course', $html);
    }

    /** SIGNIN-01 - The course has its own sign-in page. */
    #[Test]
    public function the_course_has_its_own_sign_in_page(): void
    {
        $html = $this->get(self::SIGN_IN)->assertOk()->getContent();

        $this->assertCourseSignInPage($html);
        $main = $this->part('~<main.*</main>~s', $html, 'main');
        foreach (['email', 'password', 'remember'] as $box) {
            $this->assertMatchesRegularExpression('~<input[^>]*\bname="' . $box . '"~', $main, "no $box box");
        }
        $this->assertStringContainsString('href="' . self::COURSE . '/auth/google"', $main);
        $this->assertStringContainsString(e(__('course.google_button')), $main);
        $this->assertStringContainsString(e(__('course.signin_welcome')), $main);
        $this->assertMatchesRegularExpression('~<a[^>]*href="' . preg_quote(self::COURSE, '~') . '/enroll"[^>]*>\s*' . preg_quote(e(__('course.enroll_for_free')), '~') . '~', $main, 'no "Enroll for free" link');
        $this->assertStringContainsString('href="' . self::COURSE . '/password/reset"', $main);
        // No data paragraph (Avigail, 2026-12-22).
        $this->assertStringNotContainsString(e(__('course.register_notice')), $main);
        $this->assertStringNotContainsString(e(__('course.data_line')), $main);
        $this->part('~<footer.*?</footer>~s', $html, 'footer');
        $submit = $this->part('~<main.*<button[^>]*type="submit"[^>]*>~s', $html, 'submit button');
        $this->assertStringContainsString('data-button', $submit);
    }

    /** SIGNIN-02 - Signing in from the top bar returns to that page. */
    #[Test]
    public function signing_in_from_the_top_bar_returns_to_that_page(): void
    {
        $this->person();

        foreach (['/privacy', '/enroll', '/'] as $page) {
            $link = $this->headerSignInLink($page);
            $this->assertStringStartsWith(self::SIGN_IN, $link, "the top bar on $page does not lead to the course sign-in page");

            $this->assertCourseSignInPage($this->get($link)->assertOk()->getContent());
            // The landing page's address is the course address itself, without a slash.
            $this->signIn()->assertRedirect(self::COURSE . ($page === '/' ? '' : $page));

            $this->post(self::COURSE . '/logout');
        }
    }

    /** SIGNIN-03 - My course, opened while signed out, leads to the course sign-in page and back. */
    #[Test]
    public function my_course_signed_out_leads_to_the_course_sign_in_page(): void
    {
        Enrollment::factory()->create(['user_id' => $this->person()->id]);

        $this->assertCourseSignInPage(
            $this->followingRedirects()->get(self::COURSE . '/my-course')->assertOk()->getContent()
        );

        $this->signIn()->assertRedirect(self::COURSE . '/my-course');
    }

    /** SIGNIN-04 - Nothing saved returns to the landing page. */
    #[Test]
    public function nothing_saved_returns_to_the_landing_page(): void
    {
        $this->person();

        $this->get(self::SIGN_IN)->assertOk();
        $this->signIn()->assertRedirect(self::COURSE);
        $this->assertAuthenticated();
    }

    /** SIGNIN-05 - Only a course page is a place to return to. */
    #[Test]
    #[DataProvider('foreignReturns')]
    public function only_a_course_page_is_a_place_to_return_to(string $from): void
    {
        $this->person();

        $this->get(self::SIGN_IN . '?from=' . urlencode($from))->assertOk();
        $this->signIn()->assertRedirect(self::COURSE);
    }

    public static function foreignReturns(): array
    {
        return [
            'another site' => ['https://elsewhere.example/page'],
            'another site, no scheme' => ['//elsewhere.example/page'],
            'the tool' => ['http://localhost/gemara_cases'],
            'backslash trick' => ['/\\elsewhere.example'],
        ];
    }

    /** SIGNIN-06 - Someone signed in is not asked again: they go where it would have returned them. */
    #[Test]
    public function someone_signed_in_is_not_asked_again(): void
    {
        $this->actingAs($this->person());

        $this->get(self::SIGN_IN . '?from=' . urlencode('/privacy'))->assertRedirect(self::COURSE . '/privacy');
        $this->get(self::SIGN_IN)->assertRedirect(self::COURSE);
    }

    /** SIGNIN-06 - From my course page, someone signed in goes back to it. */
    #[Test]
    public function someone_signed_in_from_my_course_goes_back_to_it(): void
    {
        $user = $this->person();
        Enrollment::factory()->create(['user_id' => $user->id]);

        $this->get(self::COURSE . '/my-course');
        $this->actingAs($user)->get(self::SIGN_IN)->assertRedirect(self::COURSE . '/my-course');
    }

    /** SIGNIN-07 - A wrong password and an unknown email look the same. */
    #[Test]
    public function a_wrong_password_and_an_unknown_email_look_the_same(): void
    {
        $this->person();

        foreach ([['password' => 'not-the-password'], ['email' => 'nobody@example.test']] as $form) {
            $html = $this->followingRedirects()->from(self::SIGN_IN)
                ->post(self::SIGN_IN, array_merge(['email' => 'student@example.test', 'password' => 'a-good-password'], $form))
                ->assertOk()
                ->assertSee(__('course.signin_failed'))
                ->getContent();

            $this->assertGuest();
            // The message is about the pair, so it stands above both boxes.
            $this->assertLessThan(
                strpos($html, $this->part('~<input[^>]*\bname="email"[^>]*>~', $html, 'email box')),
                strpos($html, e(__('course.signin_failed'))),
                'the message is not above the email box'
            );
            $email = $form['email'] ?? 'student@example.test';
            $this->assertStringContainsString('value="' . $email . '"', $html, 'the email was not kept');
            $this->assertDoesNotMatchRegularExpression('~<input[^>]*name="password"[^>]*value="[^"]+"~', $html, 'the password box is not empty');
        }
    }

    /** SIGNIN-08 - An account made through Google is told how to sign in. */
    #[Test]
    public function an_account_made_through_google_is_told_how_to_sign_in(): void
    {
        $this->person(['google_id' => 'google-123']);

        $this->followingRedirects()->from(self::SIGN_IN)
            ->post(self::SIGN_IN, ['email' => 'student@example.test', 'password' => 'any-password-at-all'])
            ->assertOk()
            ->assertSee(__('course.signin_google_account'));

        $this->assertGuest();
    }

    /** SIGNIN-09 - Missing or malformed answers are named. */
    #[Test]
    #[DataProvider('incompleteForms')]
    public function missing_or_malformed_answers_are_named(array $form, string $message): void
    {
        $this->person();

        $this->followingRedirects()->from(self::SIGN_IN)
            ->post(self::SIGN_IN, $form)
            ->assertOk()
            ->assertSee(__($message));

        $this->assertGuest();
    }

    public static function incompleteForms(): array
    {
        return [
            'no email' => [['email' => '', 'password' => 'a-good-password'], 'course.email_invalid'],
            'malformed email' => [['email' => 'not-an-address', 'password' => 'a-good-password'], 'course.email_invalid'],
            'no password' => [['email' => 'student@example.test', 'password' => ''], 'course.signin_password_required'],
        ];
    }

    /** SIGNIN-10 - Google's refusal shows on the course sign-in page. Google is faked. */
    #[Test]
    public function googles_refusal_shows_on_the_course_page(): void
    {
        $this->person(['email' => 'has-password@example.test']);
        $this->fakeGoogle('has-password@example.test', 'google-other');

        $this->get(self::SIGN_IN)->assertOk();
        $this->get(self::COURSE . '/auth/callback')->assertRedirect(self::COURSE . '/login');
        $this->get(self::COURSE . '/login')->assertRedirect(self::SIGN_IN);

        $html = $this->get(self::SIGN_IN)->assertOk()->assertSee(__('auth.google_email_taken'))->getContent();
        $this->assertCourseSignInPage($html);
        $this->assertGuest();
    }

    /** SIGNIN-10 - A failed Google sign-in shows on the course sign-in page. Google is faked. */
    #[Test]
    public function a_failed_google_sign_in_shows_on_the_course_page(): void
    {
        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('user')->andThrow(new RuntimeException('Google said no'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $html = $this->followingRedirects()
            ->get(self::COURSE . '/auth/callback')
            ->assertOk()
            ->assertSee(__('auth.google_failed'))
            ->getContent();

        $this->assertCourseSignInPage($html);
        $this->assertGuest();
    }

    /** SIGNIN-11 - The sign-in form limits attempts. */
    #[Test]
    public function the_sign_in_form_refuses_more_than_ten_a_minute(): void
    {
        $this->person();

        for ($i = 0; $i < 10; $i++) {
            $this->signIn(['password' => 'not-the-password'])->assertRedirect();
        }

        $this->signIn()->assertStatus(429);
        $this->assertGuest();
    }

    /** SIGNIN-12 - A forgotten password leads back to the course. */
    #[Test]
    public function a_forgotten_password_leads_back_to_the_course(): void
    {
        $user = $this->person();

        $this->get(self::SIGN_IN)->assertOk()->assertSee('href="' . self::COURSE . '/password/reset"', false);
        $this->get(self::COURSE . '/password/reset')->assertOk();

        $token = Str::random(16);
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make($token),
            'created_at' => Carbon::now(),
        ]);

        // The reset page builds its next address on the address it was opened on.
        URL::forceRootUrl(self::COURSE);
        Livewire::test('auth.passwords.reset', ['token' => $token])
            ->set('email', $user->email)
            ->set('password', 'a-new-password')
            ->set('passwordConfirmation', 'a-new-password')
            ->call('resetPassword')
            ->assertRedirect(self::COURSE);
        URL::forceRootUrl(null);

        $this->assertAuthenticatedAs($user);
        $this->get(self::COURSE . '/')->assertOk()->assertSee('data-course', false);
    }

    /** SIGNIN-13 - The tool's login page is unchanged. */
    #[Test]
    public function the_tools_login_page_is_unchanged(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in to your account')
            ->assertDontSee('data-course', false);
    }

    /** SIGNIN-14 - The sign-in page is ready for a second language. */
    #[Test]
    public function the_sign_in_template_is_ready_for_a_second_language(): void
    {
        $template = File::get(resource_path('views/course/sign-in.blade.php'));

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

        $html = $this->get(self::SIGN_IN)->assertOk()->getContent();
        foreach (['email', 'password'] as $box) {
            $tag = $this->part('~<input[^>]*\bname="' . $box . '"[^>]*>~', $html, "$box box");
            $this->assertStringContainsString('dir="ltr"', $tag, "the $box box is not left-to-right");
        }
    }

    /** SIGNIN-16 - A new person through Google gets an account and the page they were heading for, not an enrollment. */
    #[Test]
    public function a_new_person_through_google_gets_an_account_not_an_enrollment(): void
    {
        $this->fakeGoogle('newcomer@example.test', 'google-newcomer');

        $this->get(self::SIGN_IN . '?from=' . urlencode('/privacy'))->assertOk();
        $this->get(self::COURSE . '/auth/callback')->assertRedirect(self::COURSE . '/privacy');

        $user = User::where('email', 'newcomer@example.test')->first();
        $this->assertNotNull($user, 'no account was made');
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->enrollment, 'the person was enrolled');
    }

    /** SIGNIN-17 - No Sign in button in the top bar on the sign-in page. */
    #[Test]
    public function no_sign_in_button_on_the_sign_in_page(): void
    {
        $html = $this->get(self::SIGN_IN)->assertOk()->getContent();
        $nav = $this->part('~<nav.*?</nav>~s', $html, 'top bar');
        $this->assertDoesNotMatchRegularExpression('~href="[^"]*/sign-in~', $nav, 'the top bar offers Sign in on the sign-in page');

        $this->assertStringStartsWith(self::SIGN_IN, $this->headerSignInLink('/privacy'));
    }
}
