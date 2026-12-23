<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The pledge moves from the enroll page to the first lesson (Avigail, 2026-12-23), and
 * a person signed in on the course address is enrolled before they have taken it
 * (docs/spec/enrollment.md, ENROLL-39). An empty pledge date means "not yet pledged".
 *
 * Going back makes the date required again only when every enrollment has one. It
 * never fills a date in: that would record a pledge nobody made.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->timestamp('pledge_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('enrollments')->whereNull('pledge_at')->exists()) {
            throw new RuntimeException('Some enrollments have no pledge date; making it required again would need one invented. Fill or remove them first.');
        }

        Schema::table('enrollments', function (Blueprint $table) {
            $table->timestamp('pledge_at')->nullable(false)->change();
        });
    }
};
