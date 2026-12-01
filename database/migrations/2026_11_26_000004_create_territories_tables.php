<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('territories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->decimal('area', 12, 2);   // square metres
            $table->json('polygon');          // GeoJSON Polygon. Swap for a spatial column once the DB is chosen.
            $table->dateTime('claimed_at');
            $table->timestamps();
        });

        Schema::create('territory_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('activity_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('territory_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('area', 12, 2);
            $table->json('polygon');
            $table->string('status')->default('pending'); // pending | accepted | rejected
            $table->string('flag_reason')->nullable();     // why it was held for review
            $table->string('reject_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('territory_claims');
        Schema::dropIfExists('territories');
    }
};
