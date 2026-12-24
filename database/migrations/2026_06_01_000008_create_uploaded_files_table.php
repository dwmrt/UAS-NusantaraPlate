<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('uploaded_files')) {
            DB::statement(
                'CREATE TABLE uploaded_files (
                    path VARCHAR(140) PRIMARY KEY,
                    mime VARCHAR(50) NOT NULL,
                    content MEDIUMBLOB NOT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('uploaded_files');
    }
};
