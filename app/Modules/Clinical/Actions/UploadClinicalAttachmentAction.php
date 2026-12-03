<?php

namespace App\Modules\Clinical\Actions;

use App\Core\Models\MediaAttachment;
use App\Core\Services\AuditLogger;
use App\Core\Services\MediaOptimizerService;
use App\Modules\Clinical\Models\ClinicalRecord;
use Illuminate\Http\UploadedFile;

class UploadClinicalAttachmentAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly MediaOptimizerService $optimizer
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(ClinicalRecord $record, UploadedFile $file, array $data): MediaAttachment
    {
        $directory = "clinics/{$record->clinic_id}/clinical/{$record->uuid}";
        $stored = $this->optimizer->storeOptimized($file, $directory, 'private');

        $shared = (bool) ($data['is_shared_with_owner'] ?? false);

        $attachment = $record->attachments()->create([
            'clinic_id' => $record->clinic_id,
            'category' => (string) $data['category'],
            'title' => ! empty($data['title']) ? trim((string) $data['title']) : pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'original_name' => $stored['original_name'],
            'disk' => 'private',
            'file_path' => $stored['file_path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'is_shared_with_owner' => $shared,
            'shared_at' => $shared ? now() : null,
        ]);

        $this->auditLogger->log('clinical_attachment.uploaded', $attachment, newValues: [
            'clinical_record_id' => $record->id,
            'original_name' => $attachment->original_name,
            'category' => $attachment->category,
            'optimized_webp' => $stored['optimized'],
            'is_shared_with_owner' => $shared,
        ]);

        return $attachment;
    }
}
