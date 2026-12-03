<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Core\Models\MediaAttachment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentDownloadController extends Controller
{
    public function __invoke(Request $request, string $uuid): StreamedResponse
    {
        $attachment = MediaAttachment::query()
            ->with('attachable')
            ->where('uuid', $uuid)
            ->firstOrFail();

        $this->authorize('view', $attachment);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->file_path), 404);

        $headers = [
            'Content-Type' => $attachment->mime_type,
            'Cache-Control' => 'private, max-age=86400',
        ];

        if ($request->boolean('download')) {
            return Storage::disk($attachment->disk)->download(
                $attachment->file_path,
                $attachment->original_name,
                $headers
            );
        }

        return Storage::disk($attachment->disk)->response(
            $attachment->file_path,
            $attachment->original_name,
            $headers
        );
    }
}
