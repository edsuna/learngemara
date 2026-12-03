<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            // Unique: a person enrolls once, and that enrollment covers every course.
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('goal_text')->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('life_stage', 100)->nullable();
            $table->timestamp('pledge_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
