<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('route_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedInteger('sequence');
            $table->decimal('accuracy', 6, 2)->nullable(); // metres, for anti-cheat
            $table->decimal('speed', 6, 2)->nullable();    // m/s, for anti-cheat
            $table->dateTime('recorded_at');

            $table->unique(['activity_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('route_points');
    }
};
