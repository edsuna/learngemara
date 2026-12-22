<?php

namespace App\Http\Controllers\Course;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The course's sign-in page (docs/spec/course-signin.md). It signs into the same
 * accounts as the tool's login page, which stays as it is on the tool's address.
 * Login and Google both honour the intended URL, so the page saved here is where
 * a person returns.
 */
class EntryController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $this->rememberWhereToReturn($request);

        if (Auth::check()) {
            return redirect()->intended(route('course.landing'));
        }

        return view('course.sign-in');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => __('course.email_invalid'),
            'email.email' => __('course.email_invalid'),
            'password.required' => __('course.signin_password_required'),
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            // The same message for a wrong password and an unknown email (SIGNIN-07). An
            // account made through Google has no password that works, so its owner is
            // told what to do instead (SIGNIN-08, as AUTH-37 on the tool's page).
            $madeThroughGoogle = User::where('email', $credentials['email'])->whereNotNull('google_id')->exists();

            // About the pair, so it stands above both boxes (SIGNIN-07).
            return back()
                ->withErrors(['signin' => __($madeThroughGoogle ? 'course.signin_google_account' : 'course.signin_failed')])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('course.landing'));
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

    /**
     * A page asked for in the address wins; otherwise a page already saved on this
     * address is kept; otherwise the landing page. Only a plain path is accepted, and
     * it is always put on the course address (SIGNIN-05).
     */
    private function rememberWhereToReturn(Request $request): void
    {
        $from = $request->query('from');

        if (is_string($from) && preg_match('~^/([A-Za-z0-9_.-][A-Za-z0-9/_.-]*)?$~', $from)
            && ! in_array($from, ['/sign-in', '/login'], true)) {
            redirect()->setIntendedUrl(url($from));

            return;
        }

        $saved = $request->session()->get('url.intended');

        if (! is_string($saved) || parse_url($saved, PHP_URL_HOST) !== $request->getHost()) {
            redirect()->setIntendedUrl(route('course.landing'));
        }
    }
}
