<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The enroll page no longer asks a person's age (meeting 2026-12-15), so the
 * column goes. It comes after the code that stopped using it: a column can only
 * be removed once nothing reads or writes it. Going back restores the column,
 * empty: ages already removed do not return.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn('age');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable()->after('goal_text');
        });
    }
};
