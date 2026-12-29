<?php

namespace Tests\Feature\Spec;

use App\Models\User;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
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
 * docs/spec/course-reset.md
 *
 * Mail goes to Laravel's "array" mailer in tests (phpunit.xml): the email is
 * really built, link and all, and kept in memory instead of being sent. These
 * tests prove what would be sent; they do not prove a real email arrives.
 * Google is faked. Phone layout lives in the browser suite (RESET-09).
 */
class CourseResetTest extends TestCase
{
    use RefreshDatabase;

    private const COURSE = 'http://course.localhost';
    private const ASK = self::COURSE . '/password/reset';
    private const MY_COURSE = self::COURSE . '/my-course';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function person(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['email' => 'student@example.test', 'password' => 'the-old-password'], $attributes));
    }

    /** The emails the array mailer kept, oldest first. */
    private function sentEmails(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()->all();
    }

    /** The reset link in the last email sent. */
    private function linkInLastEmail(): string
    {
        $emails = $this->sentEmails();
        $this->assertNotEmpty($emails, 'no email was sent');
        $body = end($emails)->getOriginalMessage()->getHtmlBody();

        return html_entity_decode($this->part('~href="([^"]*/password/reset/[^"]+)"~', $body, 'reset link in the email'));
    }

    /** A valid link, made the way the broker makes one, for a person. */
    private function tokenFor(User $user, ?Carbon $made = null): string
    {
        $token = Str::random(40);
        DB::table('password_reset_tokens')->updateOrInsert(['email' => $user->email], [
            'token' => Hash::make($token),
            'created_at' => $made ?? Carbon::now(),
        ]);

        return $token;
    }

    private function save(string $token, array $form = [])
    {
        return $this->post(self::ASK . '/' . $token, array_merge([
            'email' => 'student@example.test',
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ], $form));
    }

    private function heading(string $html): string
    {
        return trim(strip_tags($this->part('~<h1[^>]*>(.*?)</h1>~s', $html, 'heading')));
    }

    /** RESET-01 - The course has its own screen to ask for a link. */
    #[Test]
    public function the_course_has_its_own_screen_to_ask_for_a_link(): void
    {
        $html = $this->get(self::ASK)->assertOk()->getContent();

        $this->assertStringContainsString('data-course', $html, 'not the course look');
        $this->assertSame(__('course.reset_heading'), $this->heading($html));
        $main = $this->part('~<main.*</main>~s', $html, 'main');
        $this->assertMatchesRegularExpression('~<input[^>]*name="email"~', $main, 'no email box');
        $button = $this->part('~<button[^>]*type="submit"[^>]*>.*?</button>~s', $main, 'button');
        $this->assertStringContainsString('data-button', $button, 'not the shared course button');
        $this->assertSame(__('course.reset_send'), trim(strip_tags($button)));
        $this->part('~<footer.*?</footer>~s', $html, 'footer');
    }

    /** RESET-02 - Asking gives the same answer for every email, and only a real account gets an email. */
    #[Test]
    public function asking_gives_the_same_answer_for_every_email(): void
    {
        $this->person();

        foreach (['student@example.test', 'nobody@example.test', 'student@example.test'] as $email) {
            $this->followingRedirects()->from(self::ASK)->post(self::ASK, ['email' => $email])
                ->assertOk()
                ->assertSee(__('course.reset_sent'))
                ->assertDontSee(__('passwords.user'))
                ->assertDontSee(__('passwords.throttled'));
        }

        $emails = $this->sentEmails();
        $this->assertCount(1, $emails, 'not exactly one email: the account once, nobody else, no second within a minute');
        $this->assertSame('student@example.test', $emails[0]->getEnvelope()->getRecipients()[0]->getAddress());
        $this->assertStringContainsString('60 minutes', __('course.reset_sent'));
    }

    /**
     * RESET-11 - Asking takes the same time for every email: the answer is ready before the
     * link is made or the email is sent, and the email still goes out after the answer.
     * RequestHandled fires when the answer is ready, before the work that runs after it.
     * The time itself is measured by hand on the real site and listed in the PR.
     */
    #[Test]
    public function the_answer_is_ready_before_the_link_is_made_or_sent(): void
    {
        $this->person();
        $atAnswer = null;
        Event::listen(RequestHandled::class, function () use (&$atAnswer) {
            $atAnswer = [
                'emails' => count($this->sentEmails()),
                'links' => DB::table('password_reset_tokens')->count(),
            ];
        });

        $this->from(self::ASK)->post(self::ASK, ['email' => 'student@example.test'])
            ->assertRedirect(self::ASK)
            ->assertSessionHas('reset_sent', true);

        $this->assertSame(['emails' => 0, 'links' => 0], $atAnswer, 'the link was made or sent before the answer');
        $this->assertCount(1, $this->sentEmails(), 'the email was not sent after the answer');
        $this->assertSame(1, DB::table('password_reset_tokens')->where('email', 'student@example.test')->count());
    }

    /** RESET-11 - A failure while sending after the answer is logged, and the answer is the same. */
    #[Test]
    public function a_failure_while_sending_is_logged_and_the_answer_is_the_same(): void
    {
        Exceptions::fake();
        $this->person();
        Password::shouldReceive('sendResetLink')->once()->andThrow(new RuntimeException('the mail server refused'));

        $this->from(self::ASK)->post(self::ASK, ['email' => 'student@example.test'])
            ->assertRedirect(self::ASK)
            ->assertSessionHas('reset_sent', true);

        Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'the mail server refused');
    }

    /** RESET-03 - The email's link leads to the course screen, with my email filled in. */
    #[Test]
    public function the_emails_link_leads_to_the_course_screen(): void
    {
        $this->person();
        $this->post(self::ASK, ['email' => 'student@example.test']);

        $link = $this->linkInLastEmail();
        $this->assertStringStartsWith(self::ASK . '/', $link, 'the link is not on the course address');

        $html = $this->get($link)->assertOk()->getContent();
        $this->assertStringContainsString('data-course', $html);
        $this->assertSame(__('course.reset_new_heading'), $this->heading($html));
        $email = $this->part('~<input[^>]*name="email"[^>]*>~', $html, 'email box');
        $this->assertStringContainsString('value="student@example.test"', $email, 'my email is not filled in');
    }

    /** RESET-04 - A new password signs me in, enrolls me and takes me to my course. */
    #[Test]
    public function a_new_password_signs_me_in_and_takes_me_to_my_course(): void
    {
        $user = $this->person();
        $this->post(self::ASK, ['email' => 'student@example.test']);
        $link = $this->linkInLastEmail();

        $this->get($link)->assertOk();
        $before = session()->getId();
        $token = basename(parse_url($link, PHP_URL_PATH));

        $this->save($token)->assertRedirect(self::MY_COURSE);
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId(), 'the session was not renewed');
        $this->assertTrue(Hash::check('a-new-password', $user->fresh()->password));

        $this->get(self::MY_COURSE)->assertOk()->assertSee(__('course.reset_done'));
        $this->assertNotNull($user->fresh()->enrollment, 'not enrolled');

        $this->post(self::COURSE . '/logout');
        $this->post(self::COURSE . '/sign-in', ['email' => 'student@example.test', 'password' => 'a-new-password']);
        $this->assertAuthenticatedAs($user);
    }

    /** RESET-05 - A refused new password changes nothing. */
    #[Test]
    #[DataProvider('refusedPasswords')]
    public function a_refused_new_password_changes_nothing(array $form, string $message): void
    {
        $user = $this->person();
        $token = $this->tokenFor($user);

        $html = $this->followingRedirects()->from(self::ASK . '/' . $token)->post(self::ASK . '/' . $token, array_merge([
            'email' => 'student@example.test',
        ], $form))->assertOk()->assertSee(__($message))->getContent();

        $this->assertGuest();
        $this->assertTrue(Hash::check('the-old-password', $user->fresh()->password), 'the password changed');
        $this->assertDoesNotMatchRegularExpression('~<input[^>]*type="password"[^>]*value="[^"]+"~', $html, 'a password box is not empty');
    }

    public static function refusedPasswords(): array
    {
        return [
            'too short' => [['password' => 'Qz7kWp', 'password_confirmation' => 'Qz7kWp'], 'course.password_too_short'],
            'two different' => [['password' => 'a-new-password', 'password_confirmation' => 'another-password'], 'course.passwords_differ'],
        ];
    }

    /** RESET-06 - An expired, used or mismatched link says so, and changes nothing. */
    #[Test]
    public function an_expired_used_or_mismatched_link_says_so(): void
    {
        $user = $this->person();
        $this->person(['email' => 'someone-else@example.test']);

        $cases = [
            'expired' => [$this->tokenFor($user, Carbon::now()->subMinutes(61)), []],
            'another email' => [$this->tokenFor($user), ['email' => 'someone-else@example.test']],
        ];
        foreach ($cases as $what => [$token, $form]) {
            $html = $this->followingRedirects()->from(self::ASK . '/' . $token)->post(self::ASK . '/' . $token, array_merge([
                'email' => 'student@example.test',
                'password' => 'a-new-password',
                'password_confirmation' => 'a-new-password',
            ], $form))->assertOk()->assertSee(__('course.reset_link_invalid'))->getContent();

            $this->assertStringContainsString('href="' . self::ASK . '"', $html, "no way back to ask again ($what)");
            $this->assertGuest();
            $this->assertTrue(Hash::check('the-old-password', $user->fresh()->password), "the password changed ($what)");
        }

        // Used once, then again.
        $token = $this->tokenFor($user);
        $this->save($token)->assertRedirect(self::MY_COURSE);
        $this->post(self::COURSE . '/logout');
        $this->followingRedirects()->from(self::ASK . '/' . $token)->post(self::ASK . '/' . $token, [
            'email' => 'student@example.test',
            'password' => 'a-third-password',
            'password_confirmation' => 'a-third-password',
        ])->assertOk()->assertSee(__('course.reset_link_invalid'));
        $this->assertGuest();
        $this->assertTrue(Hash::check('a-new-password', $user->fresh()->password));
    }

    /** RESET-07 - The reset screens limit submissions. */
    #[Test]
    public function the_reset_screens_refuse_more_than_ten_a_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(self::ASK, ['email' => 'nobody@example.test'])->assertRedirect();
        }
        $this->post(self::ASK, ['email' => 'nobody@example.test'])->assertStatus(429);
    }

    /** RESET-07 - The screen that saves a new password has its own limit. */
    #[Test]
    public function saving_a_new_password_refuses_more_than_ten_a_minute(): void
    {
        $this->person();
        for ($i = 0; $i < 10; $i++) {
            $this->save('not-a-token')->assertRedirect();
        }
        $this->save('not-a-token')->assertStatus(429);
    }

    /** RESET-08 - The tool's reset screens are unchanged, and a link asked there stays on the tool's address. */
    #[Test]
    public function the_tools_reset_screens_are_unchanged(): void
    {
        $this->person();

        $this->get('/password/reset')->assertOk()->assertDontSee('data-course', false);

        Livewire::test('auth.passwords.email')
            ->set('email', 'student@example.test')
            ->call('sendResetPasswordLink')
            ->assertSet('emailSentMessage', __('passwords.sent'));

        $link = $this->linkInLastEmail();
        $this->assertStringStartsWith(config('app.url') . '/password/reset/', $link);
        $this->assertStringStartsNotWith(self::COURSE, $link);

        // The tool still names an unknown email, as David's screen always has.
        Livewire::test('auth.passwords.email')
            ->set('email', 'nobody@example.test')
            ->call('sendResetPasswordLink')
            ->assertHasErrors('email');
    }

    /** RESET-09 - The reset screens are ready for a second language. */
    #[Test]
    #[DataProvider('resetTemplates')]
    public function the_reset_templates_are_ready_for_a_second_language(string $file): void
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
    }

    public static function resetTemplates(): array
    {
        return [
            'ask for a link' => ['views/course/password-request.blade.php'],
            'set a new password' => ['views/course/password-reset.blade.php'],
        ];
    }

    /** RESET-09 - Their email and password boxes are left-to-right. */
    #[Test]
    public function the_reset_screens_boxes_are_left_to_right(): void
    {
        $token = $this->tokenFor($this->person());

        $ask = $this->get(self::ASK)->assertOk()->getContent();
        $save = $this->get(self::ASK . '/' . $token . '?email=student%40example.test')->assertOk()->getContent();

        $boxes = [[$ask, 'email'], [$save, 'email'], [$save, 'password'], [$save, 'password_confirmation']];
        foreach ($boxes as [$html, $box]) {
            $tag = $this->part('~<input[^>]*\bname="' . $box . '"[^>]*>~', $html, "$box box");
            $this->assertStringContainsString('dir="ltr"', $tag, "the $box box is not left-to-right");
        }
    }

    /** RESET-10 - An account made through Google can set a password, as on the tool, and keeps Google. Google is faked. */
    #[Test]
    public function an_account_made_through_google_can_set_a_password(): void
    {
        $user = $this->person(['name' => 'Google Person', 'google_id' => 'google-123']);
        $this->post(self::ASK, ['email' => 'student@example.test']);
        $token = basename(parse_url($this->linkInLastEmail(), PHP_URL_PATH));

        $this->save($token)->assertRedirect(self::MY_COURSE);
        $this->post(self::COURSE . '/logout');

        $this->post(self::COURSE . '/sign-in', ['email' => 'student@example.test', 'password' => 'a-new-password']);
        $this->assertAuthenticatedAs($user);
        $this->post(self::COURSE . '/logout');

        $fresh = $user->fresh();
        $this->assertSame('google-123', $fresh->google_id, 'the account lost its link to Google');
        $this->assertSame('Google Person', $fresh->name);
        $this->assertSame('student@example.test', $fresh->email);

        $googleUser = new SocialiteUser();
        $googleUser->id = 'google-123';
        $googleUser->name = 'Google Person';
        $googleUser->email = 'student@example.test';
        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('user')->andReturn($googleUser);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(self::COURSE . '/auth/callback')->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    /** The first match of a pattern, failing with a clear name when absent. */
    private function part(string $pattern, string $html, string $what): string
    {
        $this->assertMatchesRegularExpression($pattern, $html, "no $what found");
        preg_match($pattern, $html, $m);

        return $m[1] ?? $m[0];
    }
}
