<?php

class Upload
{
    private const MAX_BYTES = 2097152; // 2 MB
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    // Tasveer save karke uska naya naam deta hai. Kuch upload na hua to null.
    public static function image(array $file, string $folder): ?string
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Upload failed. Please try again.');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new RuntimeException('Image must be 2 MB or smaller.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
            throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
        }

        $base = ROOT_PATH . '/public/uploads';
        $dir  = $base . '/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new RuntimeException('Could not prepare the upload folder.');
        }

        // Uploads folder mein kisi bhi PHP file ko chalne se rokna
        $guard = $base . '/.htaccess';
        if (!is_file($guard)) {
            file_put_contents($guard, "<FilesMatch \"\\.(php|phtml|phar)$\">\n    Require all denied\n</FilesMatch>\n");
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Could not save the image.');
        }

        return $name;
    }

    public static function delete(string $folder, ?string $name): void
    {
        if ($name === null || !preg_match('/^[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)$/', $name)) {
            return;
        }
        $path = ROOT_PATH . '/public/uploads/' . $folder . '/' . $name;
        if (is_file($path)) {
            unlink($path);
        }
    }
}