<?php
declare(strict_types=1);

final class Upload
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    public static function image(string $field): ?string
    {
        $file = $_FILES[$field] ?? null;

        if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (
            $file['error'] !== UPLOAD_ERR_OK ||
            $file['size'] > self::MAX_BYTES ||
            !is_uploaded_file($file['tmp_name'])
        ) {
            throw new RuntimeException('Gambar gagal diunggah. Ukuran maksimal 2 MB.');
        }

        $info = @getimagesize($file['tmp_name']);
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

        if (!$info || !in_array($mime, $allowed, true)) {
            throw new RuntimeException('Gunakan gambar JPG, PNG, atau WebP.');
        }

        if ($info[0] * $info[1] > 24_000_000) {
            throw new RuntimeException('Dimensi gambar terlalu besar (maksimal 24 megapiksel).');
        }

        if (!function_exists('imagecreatefromstring')) {
            throw new RuntimeException('Ekstensi GD PHP belum aktif.');
        }

        $image = @imagecreatefromstring(file_get_contents($file['tmp_name']));

        if (!$image) {
            throw new RuntimeException('Berkas gambar rusak.');
        }

        if (imagesx($image) > 1800) {
            $scaled = imagescale($image, 1800);

            if ($scaled !== false) {
                imagedestroy($image);
                $image = $scaled;
            }
        }

        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        $name = bin2hex(random_bytes(16)) . '.jpg';
        $destination = ROOT . "/storage/uploads/$name";

        $saved = imagejpeg($canvas, $destination, 85);

        imagedestroy($image);
        imagedestroy($canvas);

        if (!$saved) {
            throw new RuntimeException('Gambar tidak bisa disimpan. Periksa izin folder storage/uploads.');
        }

        return "upload:$name";
    }

    public static function delete(?string $path): void
    {
        if ($path && preg_match('/^upload:([a-f0-9]{32}\.jpg)$/', $path, $m)) {
            @unlink(ROOT . "/storage/uploads/{$m[1]}");
        }
    }
}
