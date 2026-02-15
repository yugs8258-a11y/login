<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('ip_address');
            $table->integer('attempts')->default(1);
            $table->dateTime('first_attempt_at')->nullable();
            $table->dateTime('last_attempt_at')->nullable();
            $table->boolean('is_blocked')->default(false);
            $table->dateTime('blocked_until')->nullable();
            $table->timestamps();
            
            $table->index(['email', 'ip_address']);
            $table->index('blocked_until');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
