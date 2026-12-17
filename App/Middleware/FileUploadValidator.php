<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

class FileUploadValidator
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private int $maxBytes;

    public function __construct(int $maxSizeMb = 2)
    {
        $this->maxBytes = $maxSizeMb * 1024 * 1024;
    }

    /**
     * @param array<string, mixed> $file
     */
    public function validateAndStoreImage(array $file, string $destinationDir): string
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Format parameter unggahan tidak valid.');
        }
        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException($this->translateUploadError((int)$file['error']));
        }
        if ((int)($file['size'] ?? 0) <= 0 || (int)$file['size'] > $this->maxBytes) {
            $maxMb = round($this->maxBytes / (1024 * 1024), 1);
            throw new RuntimeException("Ukuran file tidak boleh melebihi {$maxMb} MB.");
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Sumber berkas unggahan tidak valid.');
        }

        $finfo    = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? finfo_file($finfo, $tmpPath) : false;
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!is_string($realMime) || !array_key_exists($realMime, self::ALLOWED_MIMES)) {
            throw new RuntimeException('Tipe file ditolak. Hanya gambar JPG, PNG, atau WEBP asli yang diizinkan.');
        }

        if (@getimagesize($tmpPath) === false) {
            throw new RuntimeException('Berkas gambar rusak atau bukan citra yang valid.');
        }

        if (!is_dir($destinationDir) && !mkdir($destinationDir, 0755, true) && !is_dir($destinationDir)) {
            throw new RuntimeException('Gagal menyiapkan direktori penyimpanan file.');
        }

        $extension   = self::ALLOWED_MIMES[$realMime];
        $safeNewName = bin2hex(random_bytes(16)) . '.' . $extension;
        $targetPath  = rtrim($destinationDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $safeNewName;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            throw new RuntimeException('Gagal menyimpan berkas ke server.');
        }

        @chmod($targetPath, 0644);
        return $safeNewName;
    }

    private function translateUploadError(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimal server.',
            UPLOAD_ERR_PARTIAL                        => 'File hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_FILE                        => 'Tidak ada file yang dipilih untuk diunggah.',
            default                                   => 'Terjadi kesalahan saat mengunggah berkas.',
        };
    }
}
