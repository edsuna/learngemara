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
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The enroll page and the student's course page. See docs/spec/enrollment.md.
 *
 * Whoever presses Enroll meets this one page (Avigail, 2026-12-22). Not signed in,
 * its account part has two modes, "I'm new" and "I have an account"; Google sits
 * above both and carries the answers along.
 */
class EnrollmentController extends Controller
{
    /** Stage of life choices. A listed one is stored as its code; Other as the person's own words. */
    private const STAGES = ['student', 'working', 'retired', 'other'];

    /** The answers Google carries, kept in the session until the person comes back. */
    private const CARRIED = 'enroll.carried';

    /** The boxes in page order, so the first one with a problem is the one focused (ENROLL-20). */
    private const FOCUS_ORDER = ['name', 'email', 'password', 'signin', 'signin_email', 'signin_password', 'life_stage', 'life_stage_other', 'pledge'];

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $carried = $request->session()->pull(self::CARRIED);

        if ($user?->enrollment) {
            return redirect()->route('course.my');
        }

        // Back from Google with the pledge ticked: enrolled, on My course (ENROLL-17).
        if ($user && ! empty($carried['pledge'])) {
            $this->enroll($user, $carried);
            $request->session()->forget('url.intended');

            return redirect()->route('course.my');
        }

        // Otherwise what they chose before Google is still there (ENROLL-17, ENROLL-26).
        if ($carried) {
            $request->session()->flashInput($carried);
        }

        if (! $user) {
            // Google and Google's refusal both come back to the page saved here.
            redirect()->setIntendedUrl(route('course.enroll'));
        }

        // Google refusing an email with a password account brings the person back here
        // in "I have an account" mode (ENROLL-26).
        $mode = old('account_mode', session('error') === __('auth.google_email_taken') ? 'existing' : 'new');

        $errors = $request->session()->get('errors')?->getBag('default');
        $focus = collect(self::FOCUS_ORDER)->first(fn (string $box) => $errors?->has($box));

        return view('course.enroll', [
            'guest' => ! $user,
            'mode' => $mode === 'existing' ? 'existing' : 'new',
            'stages' => self::STAGES,
            'focus' => $focus === 'signin' ? 'signin_email' : $focus,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user?->enrollment) {
            return redirect()->route('course.my');
        }

        if ($user) {
            $answers = $request->validate($this->answerRules(), $this->answerMessages());
            $this->enroll($user, $answers);

            return $this->toMyCourse($request);
        }

        return $request->input('account_mode') === 'existing'
            ? $this->signInAndEnroll($request)
            : $this->createAndEnroll($request);
    }

    /** Google carries the answers (ENROLL-17): kept, checked by the same rules, then on to Google. */
    public function google(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('course.enroll');
        }

        $rules = $this->answerRules();
        $rules['pledge'] = ['nullable'];
        $answers = $request->validate($rules, $this->answerMessages());

        $request->session()->put(self::CARRIED, [
            'life_stage' => $answers['life_stage'] ?? null,
            'life_stage_other' => $answers['life_stage_other'] ?? null,
            'pledge' => $request->boolean('pledge') ? '1' : null,
        ]);
        redirect()->setIntendedUrl(route('course.enroll'));

        return redirect()->to(url('auth/google'));
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->user()->enrollment) {
            return redirect()->route('course.enroll');
        }

        // The template the click-through also draws (docs/spec/course-screens.md).
        // No lesson or unit exists yet, so there is nothing to start and no path:
        // the page says the first lesson opens here soon (MYCOURSE-01, MYCOURSE-04).
        // The goal is the first lesson's and the finished page's, never this page's
        // (MYCOURSE-05).
        return view('course.my-course', [
            'started' => false,
            'startUrl' => null,
            'units' => [],
            'streak' => null,
            'sample' => false,
        ]);
    }

    /** "I'm new": the account and the enrollment in one press (ENROLL-01). */
    private function createAndEnroll(Request $request): RedirectResponse
    {
        // The same account rules as the tool's register page (AUTH-11 to AUTH-16).
        // Everything is checked before anything is created (ENROLL-20).
        $answers = $request->validate($this->answerRules() + [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], $this->answerMessages() + [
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

        // The transaction covers what InnoDB can roll back; the users table is MyISAM on
        // the servers, which is why checking first matters.
        $user = DB::transaction(function () use ($answers) {
            $user = User::create([
                'name' => $answers['name'],
                'email' => $answers['email'],
                'password' => Hash::make($answers['password']),
            ]);
            $this->enroll($user, $answers);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user, true);
        $request->session()->regenerate();

        return $this->toMyCourse($request);
    }

    /**
     * "I have an account": signed in and enrolled in one press (ENROLL-28), with the
     * sign-in page's single message for a wrong password or unknown email (ENROLL-30).
     * Someone already enrolled is only signed in (ENROLL-29).
     */
    private function signInAndEnroll(Request $request): RedirectResponse
    {
        $request->validate([
            'signin_email' => ['required', 'email'],
            'signin_password' => ['required'],
            'life_stage' => $this->answerRules()['life_stage'],
            'life_stage_other' => $this->answerRules()['life_stage_other'],
        ], $this->answerMessages() + [
            'signin_email.required' => __('course.email_invalid'),
            'signin_email.email' => __('course.email_invalid'),
            'signin_password.required' => __('course.signin_password_required'),
        ]);

        $credentials = ['email' => $request->input('signin_email'), 'password' => $request->input('signin_password')];

        if (! Auth::attempt($credentials)) {
            $madeThroughGoogle = User::where('email', $credentials['email'])->whereNotNull('google_id')->exists();

            return back()
                ->withErrors(['signin' => __($madeThroughGoogle ? 'course.signin_google_account' : 'course.signin_failed')])
                ->withInput($request->except(['signin_password', 'password', 'password_confirmation']));
        }

        $request->session()->regenerate();
        $user = $request->user();

        if ($user->enrollment) {
            return $this->toMyCourse($request);
        }

        // Signed in now: a missing pledge brings them back to complete their enrollment.
        $answers = $request->validate($this->answerRules(), $this->answerMessages());
        $this->enroll($user, $answers);

        return $this->toMyCourse($request);
    }

    private function answerRules(): array
    {
        return [
            'life_stage' => ['nullable', Rule::in(self::STAGES)],
            'life_stage_other' => ['nullable', 'string', 'max:100'],
            'pledge' => ['accepted'],
        ];
    }

    private function answerMessages(): array
    {
        return [
            'life_stage.in' => __('course.stage_invalid'),
            'life_stage_other.max' => __('course.stage_too_long'),
            'pledge.accepted' => __('course.pledge_required'),
        ];
    }

    /** createOrFirst: a double submit meets the unique index and keeps the first answers. */
    private function enroll(User $user, array $answers): void
    {
        Enrollment::createOrFirst(['user_id' => $user->id], [
            'life_stage' => $this->stageOfLife($answers),
            'pledge_at' => now(),
        ]);
    }

    /** A listed choice as its code; Other as the person's own words, or "other" (ENROLL-07). */
    private function stageOfLife(array $answers): ?string
    {
        $choice = $answers['life_stage'] ?? null;

        if ($choice !== 'other') {
            return $choice;
        }

        $words = trim((string) ($answers['life_stage_other'] ?? ''));

        return $words !== '' ? $words : 'other';
    }

    private function toMyCourse(Request $request): RedirectResponse
    {
        // The page saved for Google has done its job.
        $request->session()->forget('url.intended');

        return redirect()->route('course.my');
    }
}
