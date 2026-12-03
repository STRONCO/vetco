<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Models\ClinicalRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ClinicalRecord|null $record */
        $record = $this->route('record');

        return $record !== null && ($this->user()?->can('manageAttachments', $record) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['nullable', 'file', 'max:51200', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx'],
            'category' => ['required', Rule::in(['lab_result', 'xray', 'ultrasound', 'photo', 'consent', 'general'])],
            'title' => ['required', 'string', 'min:2', 'max:180'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Indica un título para el archivo.',
            'file.uploaded' => $this->resolvePhpUploadError(),
            'file.file' => 'El archivo de reemplazo no es válido.',
            'file.max' => 'El archivo de reemplazo no puede exceder 50 MB.',
            'file.mimes' => 'Formatos permitidos: PDF, JPG, PNG, WEBP, DOC o DOCX.',
        ];
    }

    private function resolvePhpUploadError(): string
    {
        $code = $_FILES['file']['error'] ?? null;

        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El archivo excede el límite permitido por PHP (upload_max_filesize: '.ini_get('upload_max_filesize').').',
            UPLOAD_ERR_PARTIAL => 'La carga del archivo se interrumpió antes de completarse. Intenta nuevamente.',
            UPLOAD_ERR_NO_TMP_DIR => 'El servidor no tiene configurada una carpeta temporal válida (upload_tmp_dir).',
            UPLOAD_ERR_CANT_WRITE => 'El servidor no tiene permisos de escritura en la carpeta temporal de cargas.',
            UPLOAD_ERR_EXTENSION => 'Una extensión de PHP bloqueó la subida del archivo.',
            default => 'No se pudo subir el archivo de reemplazo (código PHP: '.($code ?? 'desconocido').'). Verifica que no esté vacío ni exceda 50 MB.',
        };
    }
}
