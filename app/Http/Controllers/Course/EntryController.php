<?php

namespace App\Http\Controllers\Course;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * The course's Sign in door. Login and Google both honour the intended URL, so
 * setting it here is what brings a visitor back to the course instead of the
 * tool's home. Enrolling has its own page: see EnrollmentController.
 */
class EntryController extends Controller
{
    public function signIn(): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('course.landing');
        }

        redirect()->setIntendedUrl(route('course.landing'));

        return redirect()->route('login');
    }
}
