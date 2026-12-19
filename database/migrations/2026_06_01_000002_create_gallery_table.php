<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('nama_makanan', 100);
            $table->string('daerah', 50);
            $table->string('kategori', 50);
            $table->string('file_foto', 100)->nullable();
            $table->text('deskripsi');
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('user_id', 'fk_gallery_user')
                ->references('id')->on('users')->onDelete('cascade');
            $table->index(['daerah', 'kategori'], 'idx_gallery_filter');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery');
    }
};
