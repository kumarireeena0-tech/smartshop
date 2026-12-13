<?php

class Upload
{
    private const MAX_BYTES = 2097152; // 2 MB
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    // Product, category, banner ki tasveer: public/uploads mein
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

        // Uploads folder mein koi PHP file chal na sake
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

    // Payment receipt (JPG, PNG, WEBP ya PDF): private storage/receipts mein
    public static function receipt(array $file): ?array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Upload failed. Please try again.');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new RuntimeException('Receipt must be 2 MB or smaller.');
        }

        $types = self::TYPES + ['application/pdf' => 'pdf'];
        $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $valid = isset($types[$mime]) && ($mime === 'application/pdf'
            ? file_get_contents($file['tmp_name'], false, null, 0, 5) === '%PDF-'
            : @getimagesize($file['tmp_name']) !== false);

        if (!$valid) {
            throw new RuntimeException('Only JPG, PNG, WEBP or PDF files are allowed.');
        }

        $base = ROOT_PATH . '/storage';
        $dir  = $base . '/receipts';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new RuntimeException('Could not prepare the receipts folder.');
        }

        // Storage folder ko browser se seedha kholne se rokna
        if (!is_file($base . '/.htaccess')) {
            file_put_contents($base . '/.htaccess', "Require all denied\n");
        }

        $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Could not save the receipt.');
        }

        return [
            'name'     => $name,
            'original' => mb_substr(preg_replace('/[\x00-\x1F\\\\\/]+/', '', (string) $file['name']), 0, 200),
            'mime'     => $mime,
            'size'     => (int) $file['size'],
        ];
    }

    public static function delete(string $folder, ?string $name): void
    {
        if ($name === null || !preg_match('/^[A-Za-z0-9_-]+\.(jpg|png|webp)$/', $name)) {
            return;
        }
        $path = ROOT_PATH . '/public/uploads/' . $folder . '/' . $name;
        if (is_file($path)) {
            unlink($path);
        }
    }
}