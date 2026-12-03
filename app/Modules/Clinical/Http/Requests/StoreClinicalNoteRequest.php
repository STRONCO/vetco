<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Clinical\Models\ClinicalRecordNote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClinicalNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ClinicalRecord|null $record */
        $record = $this->route('record');

        return $record !== null && ($this->user()?->can('manageNotes', $record) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note_type' => ['required', Rule::in(array_keys(ClinicalRecordNote::TYPES))],
            'title' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'min:3', 'max:5000'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
        ];
    }
}
