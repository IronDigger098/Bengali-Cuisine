<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dish_id')->constrained()->cascadeOnDelete();
            // Extracted facts like "no garlic" — injected into every AI request.
            $table->json('constraints')->nullable();
            // Step-by-step cooking mode position (null = not in cooking mode).
            $table->unsignedSmallInteger('current_step')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            // One conversation per user per dish; reopening a recipe resumes it.
            $table->unique(['user_id', 'dish_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_sessions');
    }
};
