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
use Illuminate\View\View;

/** The enroll page and the student's course page. See docs/spec/enrollment.md. */
class EnrollmentController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user?->enrollment) {
            return redirect()->route('course.my');
        }

        if (! $user) {
            // Google and the sign-in link both return to the page saved here
            // (ENROLL-17, ENROLL-22, ENROLL-26).
            redirect()->setIntendedUrl(route('course.enroll'));
        }

        return view('course.enroll', ['guest' => ! $user]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user?->enrollment) {
            return redirect()->route('course.my');
        }

        $rules = [
            'goal' => ['nullable', 'string', 'max:1000'],
            'life_stage' => ['nullable', 'string', 'max:100'],
            'pledge' => ['accepted'],
        ];
        $messages = [
            'goal.max' => __('course.goal_too_long'),
            'life_stage.max' => __('course.stage_too_long'),
            'pledge.accepted' => __('course.pledge_required'),
        ];

        // The same rules as the tool's register page (AUTH-11 to AUTH-16).
        if (! $user) {
            $rules += [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ];
            $messages += [
                'name.required' => __('course.name_required'),
                'name.max' => __('course.name_too_long'),
                'email.required' => __('course.email_invalid'),
                'email.email' => __('course.email_invalid'),
                'email.max' => __('course.email_invalid'),
                'email.unique' => __('course.email_taken'),
                'password.required' => __('course.password_too_short'),
                'password.min' => __('course.password_too_short'),
                'password.confirmed' => __('course.passwords_differ'),
            ];
        }

        // Everything is checked before anything is created, so a refused form leaves
        // nothing behind (ENROLL-20). The transaction covers what InnoDB can roll back;
        // the users table is MyISAM on the servers, which is why checking first matters.
        $answers = $request->validate($rules, $messages);

        $newAccount = ! $user;

        $user = DB::transaction(function () use ($user, $answers) {
            $user ??= User::create([
                'name' => $answers['name'],
                'email' => $answers['email'],
                'password' => Hash::make($answers['password']),
            ]);

            // createOrFirst: a double submit meets the unique index and keeps the first answers.
            Enrollment::createOrFirst(['user_id' => $user->id], [
                'goal_text' => $answers['goal'] ?? null,
                'life_stage' => $answers['life_stage'] ?? null,
                'pledge_at' => now(),
            ]);

            return $user;
        });

        if ($newAccount) {
            event(new Registered($user));
            Auth::login($user, true);
            $request->session()->regenerate();
        }

        // The page saved for Google and sign-in has done its job.
        $request->session()->forget('url.intended');

        return redirect()->route('course.my');
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->user()->enrollment) {
            return redirect()->route('course.enroll');
        }

        // The template the click-through also draws (docs/spec/course-screens.md).
        // No lesson or unit exists yet, so there is nothing to start and no path:
        // the page says the first lesson opens here soon (MYCOURSE-01, MYCOURSE-04).
        return view('course.my-course', [
            'goal' => $request->user()->enrollment->goal_text,
            'started' => false,
            'startUrl' => null,
            'units' => [],
            'streak' => null,
            'sample' => false,
        ]);
    }
}
