<?php

namespace App\Http\Middleware;

use App\Models\Enrollment;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signed in on the course address means enrolled (docs/spec/enrollment.md, ENROLL-33).
 *
 * It sits on the course pages a person reads only: never on the sign-in page, the reset
 * screens or the click-through, and never on the tool's address (ENROLL-34). The new
 * enrollment has no stage of life, goal or pledge date; the first lesson asks for them.
 *
 * Two pages loading at once: createOrFirst meets the unique index on user_id and takes
 * the row the other page made, instead of failing (ENROLL-37).
 */
class EnrollWhenSignedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->enrollment) {
            // Set on the user, so the page drawn now already shows My course.
            $user->setRelation('enrollment', Enrollment::createOrFirst(['user_id' => $user->id]));
        }

        return $next($request);
    }
}
