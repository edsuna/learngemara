<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** The table's own guarantees, which hold whatever the code above it does. */
class EnrollmentSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_user_can_have_only_one_enrollment(): void
    {
        $user = User::factory()->create();
        Enrollment::factory()->create(['user_id' => $user->id]);

        $this->expectException(QueryException::class);

        Enrollment::factory()->create(['user_id' => $user->id]);
    }

    #[Test]
    public function an_enrollment_goes_when_its_user_goes(): void
    {
        $enrollment = Enrollment::factory()->create();

        $enrollment->user->delete();

        $this->assertDatabaseCount('enrollments', 0);
    }

    #[Test]
    public function a_user_reaches_their_enrollment(): void
    {
        $enrollment = Enrollment::factory()->create();

        $this->assertTrue($enrollment->user->enrollment->is($enrollment));
    }
}
