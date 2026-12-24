<?php

namespace App\Http\Controllers\Course;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * The enroll page and the student's course page. See docs/spec/enrollment.md.
 *
 * The enroll page holds only Continue with Google, sign up and sign in (meeting of
 * 2026-12-22 [01:01:48]). Signed in on the course address means enrolled: the reading
 * pages enroll a signed-in person (EnrollWhenSignedIn), so someone signed in never sees
 * this page. The questions and the pledge are the first lesson's.
 */
class EnrollmentController extends Controller
{
    /** The sign-up boxes in page order, so the first one with a problem is focused (ENROLL-20). */
    private const FOCUS_ORDER = ['name', 'email', 'password'];

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('course.my');
        }

        $errors = $request->session()->get('errors')?->getBag('default');

        return view('course.enroll', [
            'focus' => collect(self::FOCUS_ORDER)->first(fn (string $box) => $errors?->has($box)),
        ]);
    }

    /**
     * Sign up, from the enroll page or the Enroll pop-up: the account and the enrollment in one
     * press, then My course (ENROLL-01, ENROLL-43). Refused from the pop-up, the person goes back
     * to the page it sits on, with the pop-up open again and its own messages (ENROLL-44).
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('course.my');
        }

        // The same account rules as the tool's register page (AUTH-11 to AUTH-16).
        // Everything is checked before anything is created (ENROLL-20).
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => __('course.name_required'),
            'name.max' => __('course.name_too_long'),
            'email.required' => __('course.email_invalid'),
            'email.email' => __('course.email_invalid'),
            'email.max' => __('course.email_invalid'),
            'email.unique' => __('course.email_taken'),
            'password.required' => __('course.password_too_short'),
            'password.min' => __('course.password_too_short'),
            'password.confirmed' => __('course.passwords_differ'),
        ]);

        if ($validator->fails() && $request->input('via') === 'dialog') {
            return redirect()->to(url(EntryController::coursePath($request->input('from')) ?? '/'))
                ->withErrors($validator, 'enroll')
                ->withInput($request->only('name', 'email', 'via'));
        }

        $account = $validator->validate();

        // The transaction covers what InnoDB can roll back; the users table is MyISAM on
        // the servers, which is why checking first matters.
        $user = DB::transaction(function () use ($account) {
            $user = User::create([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => Hash::make($account['password']),
            ]);
            // No stage of life, goal or pledge date: the first lesson asks (ENROLL-01).
            Enrollment::createOrFirst(['user_id' => $user->id]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('course.my');
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->user()->enrollment) {
            return redirect()->route('course.enroll');
        }

        // The template the click-through also draws (docs/spec/course-screens.md).
        // No lesson exists yet, so there is nothing to start and no list: the page
        // says the first lesson opens here soon (MYCOURSE-01, MYCOURSE-04). The goal
        // is the first lesson's and the finished page's, never this page's
        // (MYCOURSE-05).
        return view('course.my-course', [
            'started' => false,
            'startUrl' => null,
            'lessons' => [],
            'streak' => null,
            'sample' => false,
        ]);
    }
}
