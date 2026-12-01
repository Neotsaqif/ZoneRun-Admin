<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->decimal('distance', 10, 2)->default(0);      // metres
            $table->unsignedInteger('duration')->default(0);     // seconds
            $table->unsignedInteger('steps')->default(0);        // estimate
            $table->decimal('calories', 8, 2)->default(0);       // estimate
            $table->string('status')->default('recording');      // recording | completed
            $table->string('validation_status')->default('pending'); // pending | valid | flagged | rejected
            $table->string('flag_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'started_at']);
            $table->index('validation_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
