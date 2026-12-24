<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UploadService
{
    public static function usesDatabaseStorage(): bool
    {
        return !empty($_ENV['VERCEL']) || !empty($_SERVER['VERCEL']) || getenv('VERCEL') !== false;
    }

    private static function ensureTable(): void
    {
        DB::statement(
            'CREATE TABLE IF NOT EXISTS uploaded_files (
                path VARCHAR(140) PRIMARY KEY,
                mime VARCHAR(50) NOT NULL,
                content MEDIUMBLOB NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB'
        );
    }

    public static function check(Request $request, string $field, bool $required = false): array
    {
        if (!$request->hasFile($field)) {
            $rawErr = $_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($rawErr === UPLOAD_ERR_INI_SIZE || $rawErr === UPLOAD_ERR_FORM_SIZE) {
                return ['present' => true, 'error' => 'Ukuran foto maksimal 2 MB.', 'ext' => null];
            }
            return ['present' => false, 'error' => $required ? 'Foto wajib diunggah.' : null, 'ext' => null];
        }

        $file = $request->file($field);
        if (!$file->isValid()) {
            return ['present' => true, 'error' => 'Foto gagal diunggah, silakan coba lagi.', 'ext' => null];
        }

        $maxBytes = (int) config('nusantara.max_upload_bytes', 2 * 1024 * 1024);
        if ($file->getSize() > $maxBytes) {
            return ['present' => true, 'error' => 'Ukuran foto maksimal 2 MB.', 'ext' => null];
        }

        $tmpPath = $file->getRealPath();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmpPath);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
        $info = @getimagesize($tmpPath);
        if (!isset($allowed[$mime]) || !$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            return ['present' => true, 'error' => 'Format foto harus JPG atau PNG asli.', 'ext' => null];
        }

        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return ['present' => true, 'error' => 'Ekstensi file harus .jpg, .jpeg, atau .png.', 'ext' => null];
        }

        return ['present' => true, 'error' => null, 'ext' => $allowed[$mime]];
    }

    public static function store(Request $request, string $field, string $folder, string $ext): ?string
    {
        $name = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;

        if (self::usesDatabaseStorage()) {
            $file = $request->file($field);
            $bytes = @file_get_contents($file->getRealPath());
            if ($bytes === false) {
                return null;
            }
            $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';
            self::ensureTable();
            DB::statement(
                'REPLACE INTO uploaded_files (path, mime, content, created_at) VALUES (?, ?, ?, NOW())',
                ["$folder/$name", $mime, $bytes]
            );
            return $name;
        }

        $uploadRoot = public_path('uploads');
        $dir = $uploadRoot . DIRECTORY_SEPARATOR . $folder;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $htaccess = $uploadRoot . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh)$\">\n  Require all denied\n</FilesMatch>\n");
        }

        $request->file($field)->move($dir, $name);
        return is_file($dir . DIRECTORY_SEPARATOR . $name) ? $name : null;
    }

    public static function fetch(string $folder, string $file): ?object
    {
        if (!in_array($folder, ['artikel', 'galeri', 'profil'], true) || !preg_match('/^[\w.-]+$/', $file)) {
            return null;
        }
        try {
            return DB::selectOne('SELECT mime, content FROM uploaded_files WHERE path = ?', ["$folder/$file"]);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function delete(?string $file, string $folder): void
    {
        if (!$file || !preg_match('/^[\w.-]+$/', $file)) {
            return;
        }
        $path = public_path("uploads/$folder/$file");
        if (is_file($path)) {
            @unlink($path);
        }
        if (self::usesDatabaseStorage()) {
            try {
                DB::delete('DELETE FROM uploaded_files WHERE path = ?', ["$folder/$file"]);
            } catch (\Throwable) {
            }
        }
    }
}
