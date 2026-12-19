<?php

declare(strict_types=1);

namespace App\Models;

class AttachmentModel extends BaseAppModel
{
    protected $table         = 'attachments';
    protected $allowedFields = ['entity_type', 'entity_id', 'file_path', 'original_name', 'mime', 'size_bytes', 'sha256', 'uploaded_by'];
}
