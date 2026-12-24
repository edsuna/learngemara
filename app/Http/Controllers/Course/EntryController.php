<?php

namespace App\Http\Controllers\Course;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Signing in on the course (docs/spec/course-signin.md): the sign-in page, the pop-up
 * every course page carries, and Google. It signs into the same accounts as the tool's
 * login page, which stays as it is on the tool's address. Login and Google both honour
 * the intended URL, so the page saved here is where a person returns. The reading pages
 * then enroll them (ENROLL-33).
 */
class EntryController extends Controller
{
    /** The error bag of the sign-in form, so another form on the same page never shows its messages. */
    public const BAG = 'signin';

    public function create(Request $request): View|RedirectResponse
    {
        $this->rememberWhereToReturn($request, $request->query('from'));

        if (Auth::check()) {
            return redirect()->intended(route('course.landing'));
        }

        return view('course.sign-in');
    }

    /**
     * From the page or the pop-up. The pop-up sends the page it sits on as "from" and says
     * so with "via"; refused, the person goes back to that page with the pop-up open again
     * and the message in it (SIGNIN-19).
     */
    public function store(Request $request): RedirectResponse
    {
        $from = self::coursePath($request->input('from'));
        if ($from !== null) {
            redirect()->setIntendedUrl(url($from));
        }

        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => __('course.email_invalid'),
            'email.email' => __('course.email_invalid'),
            'password.required' => __('course.signin_password_required'),
        ]);

        if ($validator->fails()) {
            return $this->refused($request, $from, $validator->errors()->toArray());
        }

        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            // The same message for a wrong password and an unknown email (SIGNIN-07). An
            // account made through Google has no password that works, so its owner is
            // told what to do instead (SIGNIN-08, as AUTH-37 on the tool's page).
            $madeThroughGoogle = User::where('email', $credentials['email'])->whereNotNull('google_id')->exists();

            // About the pair, so it stands above both boxes (SIGNIN-07).
            return $this->refused($request, $from, ['signin' => __($madeThroughGoogle ? 'course.signin_google_account' : 'course.signin_failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('course.landing'));
    }

    /** Google, keeping the page to come back to (SIGNIN-16, ENROLL-36). */
    public function google(Request $request): RedirectResponse
    {
        $this->rememberWhereToReturn($request, $request->query('from'));

        return redirect()->to(url('auth/google'));
    }

    /**
     * On this address, every redirect to the tool's login page (the auth middleware,
     * Google's refusal and failure) builds /login and arrives here. Send it on to the
     * course sign-in page, or back to the enroll page when that is where the person
     * started, keeping the one-time message (SIGNIN-03, SIGNIN-10, ENROLL-26).
     */
    public function fromLogin(Request $request): RedirectResponse
    {
        $request->session()->reflash();

        // Started from the enroll page, the person stays on it (ENROLL-26).
        if ($request->session()->get('url.intended') === route('course.enroll')) {
            return redirect()->route('course.enroll');
        }

        return redirect()->route('course.signin');
    }

    /** Back to the pop-up's page with it open again, or back to the page. The password is never kept. */
    private function refused(Request $request, ?string $from, array $errors): RedirectResponse
    {
        $fromPopUp = $request->input('via') === 'dialog';
        // The pop-up's own page, even when signing in was to lead to My course (ENROLL-43).
        $page = self::coursePath($request->input('page')) ?? $from;
        $back = $fromPopUp ? redirect()->to(url($page ?? '/')) : back();

        return $back
            ->withErrors($errors, self::BAG)
            ->withInput($fromPopUp ? $request->only('email', 'remember', 'via') : $request->only('email', 'remember'));
    }

    /**
     * A page asked for wins; otherwise a page already saved on this address is kept;
     * otherwise the landing page (SIGNIN-05).
     */
    private function rememberWhereToReturn(Request $request, mixed $from): void
    {
        $path = self::coursePath($from);

        if ($path !== null) {
            redirect()->setIntendedUrl(url($path));

            return;
        }

        $saved = $request->session()->get('url.intended');

        if (! is_string($saved) || parse_url($saved, PHP_URL_HOST) !== $request->getHost()) {
            redirect()->setIntendedUrl(route('course.landing'));
        }
    }

    /**
     * Only a plain path is a place to return to, always on the course address (SIGNIN-05).
     * The Enroll pop-up's form uses the same check (ENROLL-44).
     */
    public static function coursePath(mixed $from): ?string
    {
        return is_string($from) && preg_match('~^/([A-Za-z0-9_.-][A-Za-z0-9/_.-]*)?$~', $from)
            && ! in_array($from, ['/sign-in', '/login'], true)
            ? $from
            : null;
    }
}
