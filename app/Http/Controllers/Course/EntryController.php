<?php

namespace App\Http\Controllers\Course;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The doors into an account from the course. Login, Register and Google all honour
 * the intended URL, so setting it here is what brings a visitor back to the course
 * instead of the tool's home.
 */
class EntryController extends Controller
{
    public function enroll(Request $request): RedirectResponse
    {
        if (! Auth::check()) {
            return $this->toAccountPage('register', route('course.enroll.about'));
        }

        return redirect()->route($request->user()->enrollment ? 'course.my' : 'course.enroll.about');
    }

    public function signIn(): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('course.landing');
        }

        return $this->toAccountPage('login', route('course.landing'));
    }

    private function toAccountPage(string $route, string $thenTo): RedirectResponse
    {
        redirect()->setIntendedUrl($thenTo);

        return redirect()->route($route);
    }
}
