<?php

namespace App\Http\Controllers\Course;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\GemaraCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/** The intake form and the student's course page. See docs/spec/enrollment.md. */
class EnrollmentController extends Controller
{
    private const MINIMUM_AGE = 13;

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()->enrollment) {
            return redirect()->route('course.my');
        }

        return view('course.enroll');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->enrollment) {
            return redirect()->route('course.my');
        }

        // Before validation, so nothing a child typed is kept, even for a form
        // that would otherwise have come back with an error.
        $age = filter_var($request->input('age'), FILTER_VALIDATE_INT);
        if ($age !== false && $age >= 1 && $age < self::MINIMUM_AGE) {
            return $this->refuseUnderAge($request);
        }

        $answers = $request->validate([
            'goal' => ['nullable', 'string', 'max:1000'],
            'age' => ['nullable', 'integer', 'min:1', 'max:120'],
            'life_stage' => ['nullable', 'string', 'max:100'],
            'pledge' => ['accepted'],
        ], [
            'goal.max' => __('course.goal_too_long'),
            'age.integer' => __('course.age_invalid'),
            'age.min' => __('course.age_invalid'),
            'age.max' => __('course.age_invalid'),
            'life_stage.max' => __('course.stage_too_long'),
            'pledge.accepted' => __('course.pledge_required'),
        ]);

        // createOrFirst: a double submit meets the unique index and keeps the first answers.
        Enrollment::createOrFirst(['user_id' => $user->id], [
            'goal_text' => $answers['goal'] ?? null,
            'age' => $answers['age'] ?? null,
            'life_stage' => $answers['life_stage'] ?? null,
            'pledge_at' => now(),
        ]);

        return redirect()->route('course.my');
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->user()->enrollment) {
            return redirect()->route('course.enroll.about');
        }

        return view('course.my-course');
    }

    /**
     * Once we know a user is under 13 we may not keep their data without a
     * parent's consent. An account holding cases is left for a person to handle,
     * because deleting someone's work should not be automatic.
     */
    private function refuseUnderAge(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! GemaraCase::where('user_id', $user->id)->exists()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $user->delete();
        } else {
            Log::warning('An account holding cases entered an age under 13 and needs review.', ['user_id' => $user->id]);
        }

        return redirect()->route('course.landing')->with('status', __('course.under_13'));
    }
}
