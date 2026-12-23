<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Course\EnrollmentController;
use App\Http\Controllers\Course\EntryController;
use App\Http\Controllers\Course\CourseScreensController;
use App\Http\Controllers\Course\LandingController;
use App\Http\Controllers\Course\PasswordResetController;
use App\Http\Middleware\EnrollWhenSignedIn;
use App\Http\Controllers\Home;
use App\Http\Controllers\GemaraCaseController;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Passwords\Confirm;
use App\Livewire\Auth\Passwords\Email;
use App\Livewire\Auth\Passwords\Reset;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\Verify;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

// The course address. This group must stay first: the tool's routes below carry no
// domain, so they match on every host, including this one.
Route::domain(config('course.domain'))->name('course.')->group(function () {
    // The pages a person reads. Signed in here means enrolled (ENROLL-33): each of these
    // enrolls a signed-in person before it is drawn. The sign-in page, the reset screens
    // and the click-through do not (ENROLL-34).
    Route::middleware(EnrollWhenSignedIn::class)->group(function () {
        Route::get('/', LandingController::class)->name('landing');
        Route::get('enroll', [EnrollmentController::class, 'create'])->name('enroll');
        Route::view('privacy', 'course.privacy')->name('privacy');
        Route::view('contact', 'course.contact')->name('contact');
        Route::view('accessibility', 'course.accessibility')->name('accessibility');

        Route::middleware('auth')->group(function () {
            Route::get('my-course', [EnrollmentController::class, 'show'])->name('my');
        });
    });

    // Sign up. Open to guests, so the form is limited against bots (ENROLL-24).
    Route::post('enroll', [EnrollmentController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('enroll.store');
    // The course's own sign-in page and the pop-up's form (docs/spec/course-signin.md),
    // one limit for both. "login" here catches every redirect to the tool's login page
    // that is made on this address and sends it to the course page.
    Route::get('sign-in', [EntryController::class, 'create'])->name('signin');
    Route::post('sign-in', [EntryController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('signin.store');
    // Google, keeping the page to come back to (SIGNIN-16, ENROLL-36).
    Route::get('sign-in/google', [EntryController::class, 'google'])->name('signin.google');
    Route::get('login', [EntryController::class, 'fromLogin'])->name('login');

    // The course's reset screens (docs/spec/course-reset.md), at the paths the tool uses,
    // so the email's link reaches them when it was asked for on this address (RESET-03).
    Route::get('password/reset', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('password/reset', [PasswordResetController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('password.email');
    Route::get('password/reset/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('password/reset/{token}', [PasswordResetController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('password.update');

    // The course screens click-through (docs/spec/course-screens.md). Not found
    // unless the setting course.screens is on; it reads and writes no data.
    Route::prefix('screens')->name('screens.')->controller(CourseScreensController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('my-course/{state}', 'myCourse')->whereIn('state', ['not-started', 'in-progress', 'watched'])->name('my-course');
        // Layout one, or layout two before and at the end of the video (LESSON-09, LESSON-10).
        Route::get('lesson/{lesson}/{layout?}/{ended?}', 'lesson')->whereIn('lesson', ['intro', 'sample'])
            ->whereIn('layout', ['layout-two'])->whereIn('ended', ['ended'])->name('lesson');
        Route::get('lesson/{lesson}/exercise/{number}', 'exercise')->whereIn('lesson', ['intro', 'sample'])->whereNumber('number')->name('exercise');
        Route::match(['get', 'post'], 'lesson/{lesson}/feedback', 'feedback')->whereIn('lesson', ['intro', 'sample'])->name('feedback');
        Route::get('finished/{state?}', 'finished')->whereIn('state', ['no-goal'])->name('finished');
    });
});

Route::get('/', Home::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::get('login', Login::class)->name('login');
    Route::get('register', Register::class)->name('register');
});

Route::get('password/reset', Email::class)->name('password.request');
Route::get('password/reset/{token}', Reset::class)->name('password.reset');

Route::middleware('auth')->group(function () {
    Route::get('email/verify', Verify::class)
        ->middleware('throttle:6,1')
        ->name('verification.notice');

    Route::get('password/confirm', Confirm::class)->name('password.confirm');
});

Route::middleware('auth')->group(function () {
    Route::get('email/verify/{id}/{hash}', EmailVerificationController::class)
        ->middleware('signed')
        ->name('verification.verify');

    Route::post('logout', LogoutController::class)->name('logout');
});

Route::resource('gemara_cases', GemaraCaseController::class, ['only' => ['create', 'index', 'show']]);
Route::resource('gemara_cases', GemaraCaseController::class, ['except' => ['create', 'index', 'show']])->middleware('auth');

Route::get('/auth/google', function () {
    return Socialite::driver('google')->redirect();
});

Route::get('/auth/callback', function () {
    try {
        $user = Socialite::driver('google')->user();

        $finduser = User::where('google_id', $user->id)->first();

        if ($finduser) {
            Auth::login($finduser);
            return redirect()->intended('/');
        } elseif (User::where('email', $user->email)->exists()) {
            // Never link to an existing account. Registration does not verify
            // email, so someone could register another person's address with a
            // password, and linking would then let them into that person's
            // account. AUTH-38.
            return redirect()->route('login')->with('error', trans('auth.google_email_taken'));
        } else {
            $newUser = User::create([
                'name' => $user->name,
                'email' => $user->email,
                'google_id' => $user->id,
                // No usable password: this account signs in through Google.
                // The model's 'hashed' cast bcrypts whatever is set here, and
                // the plaintext is random and discarded, so nothing can match
                // it. AUTH-37 covers telling such a user what to do instead.
                'password' => Str::random(48),
            ]);

            Auth::login($newUser);
            return redirect()->intended('/');
        }
    } catch (Throwable $e) {
        // Was dd($e->getMessage()), which dumped a debug page carrying the
        // exception text straight to the visitor. Report it and hand the user
        // back somewhere they can act.
        report($e);

        return redirect()->route('login')
            ->with('error', trans('auth.google_failed'));
    }
});
