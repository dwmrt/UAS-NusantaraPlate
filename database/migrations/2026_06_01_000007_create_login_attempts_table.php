<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email', 120);
            $table->string('ip', 45);
            $table->dateTime('attempted_at')->useCurrent();

            $table->index(['email', 'ip', 'attempted_at'], 'idx_attempt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
