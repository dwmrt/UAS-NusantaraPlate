<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('article_id');
            $table->unsignedInteger('user_id');
            $table->text('isi');
            $table->tinyInteger('rating');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('article_id', 'fk_comments_article')
                ->references('id')->on('articles')->onDelete('cascade');
            $table->foreign('user_id', 'fk_comments_user')
                ->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
