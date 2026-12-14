<?php

namespace App\Http\Controllers;

use App\Models\LeadAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tải file khách gửi kèm lead (route trong panel admin, bắt buộc đăng nhập).
 */
class LeadAttachmentDownloadController extends Controller
{
    public function __invoke(LeadAttachment $attachment): StreamedResponse
    {
        // Module 13: sale chỉ tải file của lead đúng ngôn ngữ.
        Gate::authorize('view', $attachment->lead);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name, [
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
