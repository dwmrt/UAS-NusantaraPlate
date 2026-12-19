<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('article_id');
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['user_id', 'article_id'], 'uq_fav');
            $table->foreign('user_id', 'fk_fav_user')
                ->references('id')->on('users')->onDelete('cascade');
            $table->foreign('article_id', 'fk_fav_article')
                ->references('id')->on('articles')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
