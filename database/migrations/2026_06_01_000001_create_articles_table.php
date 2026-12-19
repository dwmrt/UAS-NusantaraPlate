<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('judul', 150);
            $table->string('daerah', 50);
            $table->string('kategori', 50);
            $table->string('ringkasan', 255)->default('');
            $table->text('asal_usul');
            $table->text('bahan');
            $table->text('langkah');
            $table->integer('porsi');
            $table->integer('waktu_masak')->comment('menit');
            $table->enum('kesulitan', ['mudah', 'sedang', 'sulit'])->default('sedang');
            $table->string('narasumber', 150);
            $table->string('gambar', 100)->nullable();
            $table->enum('status', ['pending', 'publish'])->default('publish');
            $table->integer('views')->default(0);
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('user_id', 'fk_articles_user')
                ->references('id')->on('users')->onDelete('cascade');
            $table->index(['status', 'daerah', 'kategori'], 'idx_articles_filter');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
