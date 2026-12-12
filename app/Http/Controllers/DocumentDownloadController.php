<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Tải tài liệu: đếm lượt tải rồi trả file (tên file đẹp theo tiêu đề).
 */
class DocumentDownloadController extends Controller
{
    public function __invoke(Document $document): BinaryFileResponse
    {
        abort_unless($document->is_active && $document->hasFile(), 404);

        $document->increment('download_count');

        $media = $document->media;
        $extension = pathinfo($media->filename, PATHINFO_EXTENSION) ?: 'pdf';
        $name = (Str::slug($document->title) ?: 'tai-lieu').'.'.$extension;

        return response()->download(Storage::disk($media->disk)->path($media->path()), $name, [
            'Content-Type' => $media->mime_type,
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
