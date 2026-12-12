<?php

namespace App\Http\Controllers;

use App\Models\LeadAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tải file khách gửi kèm lead (route trong panel admin, bắt buộc đăng nhập).
 * Module 13 sẽ kiểm tra thêm quyền xem lead theo vai trò.
 */
class LeadAttachmentDownloadController extends Controller
{
    public function __invoke(LeadAttachment $attachment): StreamedResponse
    {
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name, [
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
