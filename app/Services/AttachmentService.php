<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AttachmentModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

final class AttachmentService
{
    private const ALLOWED_MIME = [
        'image/jpeg', 'image/png', 'image/webp', 'application/pdf',
    ];
    private const MAX_BYTES = 10 * 1024 * 1024; // 10 MB

    public function store(string $entityType, int $entityId, UploadedFile $file, int $userId): int
    {
        if (! $file->isValid() || $file->hasMoved()) {
            throw new RuntimeException('File unggahan tidak valid.');
        }
        $mime = $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIME, true)) {
            throw new RuntimeException('Format lampiran harus JPG, PNG, WEBP, atau PDF.');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw new RuntimeException('Ukuran lampiran maksimal 10 MB.');
        }

        $subDir  = 'uploads/bukti/' . date('Y/m');
        $fullDir = WRITEPATH . $subDir;
        if (! is_dir($fullDir)) {
            mkdir($fullDir, 0755, true);
        }

        $ext      = strtolower($file->getExtension() ?: 'bin');
        $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
        $file->move($fullDir, $safeName);

        $fullPath = $fullDir . DIRECTORY_SEPARATOR . $safeName;
        $sha256   = hash_file('sha256', $fullPath) ?: null;

        return (int) (new AttachmentModel())->insert([
            'entity_type'   => $entityType,
            'entity_id'     => $entityId,
            'file_path'     => $subDir . '/' . $safeName,
            'original_name' => $file->getClientName(),
            'mime'          => $mime,
            'size_bytes'    => filesize($fullPath) ?: 0,
            'sha256'        => $sha256,
            'uploaded_by'   => $userId,
        ]);
    }
}
