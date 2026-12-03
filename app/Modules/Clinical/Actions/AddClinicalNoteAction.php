<?php

namespace App\Modules\Clinical\Actions;

use App\Core\Services\AuditLogger;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Clinical\Models\ClinicalRecordNote;

class AddClinicalNoteAction
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(ClinicalRecord $record, array $data): ClinicalRecordNote
    {
        $shared = (bool) ($data['is_shared_with_owner'] ?? false);

        $note = ClinicalRecordNote::query()->create([
            'clinic_id' => $record->clinic_id,
            'clinical_record_id' => $record->id,
            'note_type' => (string) $data['note_type'],
            'title' => ! empty($data['title']) ? trim((string) $data['title']) : null,
            'body' => trim((string) $data['body']),
            'is_shared_with_owner' => $shared,
            'shared_at' => $shared ? now() : null,
        ]);

        $this->auditLogger->log('clinical_note.created', $note, newValues: [
            'clinical_record_id' => $record->id,
            'note_type' => $note->note_type,
            'is_shared_with_owner' => $shared,
        ]);

        return $note;
    }
}
