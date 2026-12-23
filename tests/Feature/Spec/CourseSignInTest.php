<?php

namespace Tests\Feature\Spec;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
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
 * tests do not prove the real Google sign-in works. The pop-up's opening,
 * focus and phone layout live in the browser suite (SIGNIN-18, SIGNIN-20,
 * SIGNIN-22); here are its contents and what the server sends back to it.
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

    /** The sign-in pop-up on a page, or null when the page has none. */
    private function dialog(string $html): ?string
    {
        return preg_match('~<dialog[^>]*data-signin-dialog.*?</dialog>~s', $html, $m) ? $m[0] : null;
    }

    /** Signing in from the pop-up on a page: the form carries the page and says it came from the pop-up. */
    private function signInFromPopUp(string $page, array $form = []): \Illuminate\Testing\TestResponse
    {
        return $this->signIn(array_merge(['from' => $page, 'via' => 'dialog'], $form));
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
        $this->assertStringContainsString('href="' . self::COURSE . '/sign-in/google"', $main);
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

    /** SIGNIN-02 - Signing in from the top bar opens the pop-up, which returns to that page. */
    #[Test]
    public function signing_in_from_the_top_bar_returns_to_that_page(): void
    {
        $this->person();

        foreach (['/privacy', '/'] as $page) {
            $html = $this->get(self::COURSE . $page)->assertOk()->getContent();
            $nav = $this->part('~<nav.*?</nav>~s', $html, "top bar on $page");
            $this->assertMatchesRegularExpression('~<a[^>]*data-signin-open[^>]*>~', $nav, "Sign in on $page does not open the pop-up");

            $dialog = $this->dialog($html);
            $this->assertNotNull($dialog, "no sign-in pop-up on $page");
            $this->assertMatchesRegularExpression('~<form[^>]*action="' . preg_quote(self::SIGN_IN, '~') . '"~', $dialog);
            $this->assertMatchesRegularExpression('~<input[^>]*name="from"[^>]*value="' . preg_quote($page, '~') . '"~', $dialog, "the pop-up on $page does not carry the page");

            // The landing page's address is the course address itself, without a slash.
            $this->signInFromPopUp($page)->assertRedirect(self::COURSE . ($page === '/' ? '' : $page));
            $this->assertAuthenticated();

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
        $this->post(self::COURSE . '/logout');

        // The pop-up's own field is checked the same way.
        $this->signInFromPopUp($from)->assertRedirect(self::COURSE);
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

        // Half from the pop-up and half from the page: one limit for both.
        for ($i = 0; $i < 5; $i++) {
            $this->signIn(['password' => 'not-the-password'])->assertRedirect();
            $this->signInFromPopUp('/privacy', ['password' => 'not-the-password'])->assertRedirect();
        }

        $this->signInFromPopUp('/privacy')->assertStatus(429);
        $this->signIn()->assertStatus(429);
        $this->assertGuest();
    }

    /** SIGNIN-12 - A forgotten password leads to the course's reset screen, from the page and the pop-up. */
    #[Test]
    public function a_forgotten_password_leads_to_the_course_reset_screen(): void
    {
        $page = $this->part('~<main.*</main>~s', $this->get(self::SIGN_IN)->assertOk()->getContent(), 'main');
        $popUp = $this->dialog($this->get(self::COURSE . '/privacy')->assertOk()->getContent());
        $this->assertNotNull($popUp, 'no sign-in pop-up');

        foreach (['the sign-in page' => $page, 'the pop-up' => $popUp] as $where => $html) {
            $this->assertStringContainsString('href="' . self::COURSE . '/password/reset"', $html, "no forgotten-password link in $where");
        }

        $reset = $this->get(self::COURSE . '/password/reset')->assertOk()->getContent();
        $this->assertStringContainsString('data-course', $reset, 'the reset screen is not in the course look');
        $h1 = $this->part('~<h1[^>]*>(.*?)</h1>~s', $reset, 'heading');
        $this->assertSame(__('course.reset_heading'), trim(strip_tags($h1)));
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

    /** SIGNIN-14 - The sign-in page and pop-up are ready for a second language. */
    #[Test]
    #[DataProvider('signInTemplates')]
    public function the_sign_in_templates_are_ready_for_a_second_language(string $file): void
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

        $page = $this->get(self::SIGN_IN)->assertOk()->getContent();
        $popUp = $this->dialog($this->get(self::COURSE . '/privacy')->assertOk()->getContent()) ?? '';
        foreach (['the page' => $page, 'the pop-up' => $popUp] as $where => $html) {
            foreach (['email', 'password'] as $box) {
                $tag = $this->part('~<input[^>]*\bname="' . $box . '"[^>]*>~', $html, "$box box in $where");
                $this->assertStringContainsString('dir="ltr"', $tag, "the $box box in $where is not left-to-right");
            }
        }
    }

    public static function signInTemplates(): array
    {
        return [
            'the page' => ['views/course/sign-in.blade.php'],
            'the shared form' => ['views/components/course/signin-form.blade.php'],
            'the pop-up' => ['views/components/course/signin-dialog.blade.php'],
        ];
    }

    /** SIGNIN-16 - A new person through Google from the pop-up gets an account and an enrollment, on the page they were on. */
    #[Test]
    public function a_new_person_through_google_gets_an_account_and_an_enrollment(): void
    {
        $this->fakeGoogle('newcomer@example.test', 'google-newcomer');

        $popUp = $this->dialog($this->get(self::COURSE . '/privacy')->assertOk()->getContent());
        $this->assertNotNull($popUp, 'no sign-in pop-up');
        $google = html_entity_decode($this->part('~<a[^>]*href="([^"]*/sign-in/google[^"]*)"~', $popUp, 'Google in the pop-up'));
        $this->assertSame(self::COURSE . '/sign-in/google?from=%2Fprivacy', $google);

        $this->get($google)->assertRedirect(self::COURSE . '/auth/google');
        $this->get(self::COURSE . '/auth/callback')->assertRedirect(self::COURSE . '/privacy');
        $this->get(self::COURSE . '/privacy')->assertOk();

        $user = User::where('email', 'newcomer@example.test')->first();
        $this->assertNotNull($user, 'no account was made');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->enrollment, 'the person was not enrolled');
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

    /** SIGNIN-19 - A wrong password keeps me in the pop-up: the page comes back with it open and the message in it. */
    #[Test]
    public function a_wrong_password_keeps_me_in_the_pop_up(): void
    {
        $this->person();

        $this->signInFromPopUp('/privacy', ['password' => 'not-the-password'])->assertRedirect(self::COURSE . '/privacy');
        $this->assertGuest();

        $html = $this->get(self::COURSE . '/privacy')->assertOk()->getContent();
        $popUp = $this->dialog($html);
        $this->assertNotNull($popUp, 'no sign-in pop-up');
        $this->assertMatchesRegularExpression('~<dialog[^>]*data-open-on-load~', $popUp, 'the pop-up is not opened again');
        $this->assertStringContainsString(e(__('course.signin_failed')), $popUp, 'the message is not in the pop-up');
        $main = $this->part('~<main.*</main>~s', $html, 'main');
        $this->assertStringNotContainsString(e(__('course.signin_failed')), $main, 'the message shows on the page behind');

        $email = $this->part('~<input[^>]*\bname="email"[^>]*>~', $popUp, 'email box in the pop-up');
        $this->assertStringContainsString('value="student@example.test"', $email, 'the email was not kept');
        $this->assertStringContainsString('autofocus', $email, 'the cursor is not put in the email box');
        $this->assertDoesNotMatchRegularExpression('~<input[^>]*name="password"[^>]*value="[^"]+"~', $popUp, 'the password box is not empty');

        // An empty password: the pop-up is open again, with that message.
        $this->signInFromPopUp('/privacy', ['password' => ''])->assertRedirect(self::COURSE . '/privacy');
        $popUp = $this->dialog($this->get(self::COURSE . '/privacy')->assertOk()->getContent());
        $this->assertMatchesRegularExpression('~<dialog[^>]*data-open-on-load~', $popUp);
        $this->assertStringContainsString(e(__('course.signin_password_required')), $popUp);

        // A page opened afterwards does not open the pop-up by itself.
        $this->assertDoesNotMatchRegularExpression('~data-open-on-load~', $this->get(self::COURSE . '/contact')->getContent());
    }

    /** SIGNIN-21 - No pop-up on the sign-in page, for someone signed in, or on the click-through; its top bar is unchanged. */
    #[Test]
    public function where_the_pop_up_is_not(): void
    {
        $this->assertNull($this->dialog($this->get(self::SIGN_IN)->assertOk()->getContent()), 'a pop-up on the sign-in page');

        config()->set('course.screens', true);
        foreach (['/screens', '/screens/my-course/in-progress', '/screens/lesson/intro'] as $screen) {
            $html = $this->get(self::COURSE . $screen)->assertOk()->getContent();
            $this->assertNull($this->dialog($html), "a pop-up on $screen");
            $this->assertDoesNotMatchRegularExpression('~data-signin-open~', $html, "Sign in opens a pop-up on $screen");
        }
        $nav = $this->part('~<nav.*?</nav>~s', $this->get(self::COURSE . '/screens/my-course/in-progress')->getContent(), 'click-through top bar');
        $this->assertStringContainsString('data-preview-student', $nav, 'the sample name is gone');
        $this->assertStringContainsString('data-preview-my-course', $nav, 'My course is gone');
        $this->assertMatchesRegularExpression('~<button[^>]*data-preview-sign-out~', $nav, 'the Sign out that sends nothing is gone');

        $this->actingAs($this->person());
        foreach (['/', '/privacy', '/my-course'] as $page) {
            $this->assertNull($this->dialog($this->get(self::COURSE . $page)->assertOk()->getContent()), "a pop-up on $page for someone signed in");
        }
    }
}
