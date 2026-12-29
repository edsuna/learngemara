<?php

namespace App\Http\Controllers\Course;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

use function Illuminate\Support\defer;

/**
 * The course's two reset screens (docs/spec/course-reset.md), on Laravel's own reset
 * system, as the tool's screens are. They sit at the tool's paths on the course address,
 * so the email's link, built on the address it was asked from, comes back here (RESET-03).
 *
 * Unlike the tool's screen, asking says the same thing for every email, so a stranger
 * cannot learn which emails have accounts (RESET-02). The tool's wording is David's and
 * stays.
 */
class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('course.password-request');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], [
            'email.required' => __('course.email_invalid'),
            'email.email' => __('course.email_invalid'),
        ]);

        // Sent, no such account, or asked again within a minute: one answer (RESET-02), in
        // the same time (RESET-11). The link is made and the email sent after the answer has
        // gone to the browser (PHP-FPM on the servers), so the wait for the mail server does
        // not show which emails have accounts. Within this request, so the link keeps the
        // address it was asked from. A failure there is logged, not lost.
        $email = $request->only('email');
        defer(function () use ($email) {
            try {
                Password::sendResetLink($email);
            } catch (Throwable $e) {
                report($e);
            }
        });

        return back()->with('reset_sent', true)->withInput($request->only('email'));
    }

    public function edit(Request $request, string $token): View
    {
        return view('course.password-reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request, string $token): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => __('course.email_invalid'),
            'email.email' => __('course.email_invalid'),
            'password.required' => __('course.password_too_short'),
            'password.min' => __('course.password_too_short'),
            'password.confirmed' => __('course.passwords_differ'),
        ]);

        // As the tool's reset does (app/Livewire/Auth/Passwords/Reset.php): only the
        // password and the remember token change, so an account made through Google keeps
        // its link to Google (RESET-10).
        $status = Password::reset(
            ['token' => $token] + $request->only('email', 'password', 'password_confirmation'),
            function (User $user, string $password) {
                $user->password = Hash::make($password);
                $user->setRememberToken(Str::random(60));
                $user->save();

                event(new PasswordReset($user));
                Auth::login($user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            // Expired, already used, or an email that does not match the link (RESET-06).
            return back()->withErrors(['token' => __('course.reset_link_invalid')])->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        // My course enrolls the person on arrival (ENROLL-33).
        return redirect()->route('course.my')->with('status', __('course.reset_done'));
    }
}
