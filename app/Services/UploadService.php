<?php

namespace App\Services;

use Illuminate\Http\Request;

class UploadService
{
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
        $uploadRoot = public_path('uploads');
        $dir = $uploadRoot . DIRECTORY_SEPARATOR . $folder;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $htaccess = $uploadRoot . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh)$\">\n  Require all denied\n</FilesMatch>\n");
        }

        $name = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $request->file($field)->move($dir, $name);
        return is_file($dir . DIRECTORY_SEPARATOR . $name) ? $name : null;
    }

    public static function delete(?string $file, string $folder): void
    {
        if ($file && preg_match('/^[\w.-]+$/', $file)) {
            $path = public_path("uploads/$folder/$file");
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
