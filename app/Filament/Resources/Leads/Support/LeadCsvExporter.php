<?php

namespace App\Filament\Resources\Leads\Support;

use App\Models\Faq;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Xuất lead ra CSV mở được bằng Excel: UTF-8 có BOM (đúng dấu tiếng Việt), số điện thoại giữ số 0 đầu,
 * chặn công thức độc hại (CSV injection).
 */
class LeadCsvExporter
{
    public static function download(Builder $query, ?string $filename = null): StreamedResponse
    {
        $filename ??= 'leads-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::headers());

            $query->clone()
                ->with(['assignee', 'product.translations'])
                ->chunkById(500, function ($leads) use ($out): void {
                    foreach ($leads as $lead) {
                        fputcsv($out, self::row($lead));
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return list<string> */
    public static function headers(): array
    {
        return [
            'ID', 'Ngày gửi', 'Ngôn ngữ', 'Loại', 'Trạng thái', 'Người phụ trách',
            'Họ tên', 'Công ty', 'Website', 'Số điện thoại', 'Email', 'Quốc gia', 'Tỉnh/Bang',
            'Sản phẩm', 'Sản phẩm quan tâm', 'Số lượng', 'Cảng đến', 'Incoterm', 'Nội dung',
            'Ghi chú nội bộ', 'Ngày gửi báo giá', 'Trang gửi form', 'UTM source', 'UTM medium', 'UTM campaign', 'gclid',
        ];
    }

    /** @return list<string> */
    public static function row(Lead $lead): array
    {
        $safe = fn (?string $value): string => self::safe($value);

        return [
            (string) $lead->getKey(),
            $lead->created_at?->format('d/m/Y H:i') ?? '',
            strtoupper($lead->locale),
            $lead->type->getLabel(),
            $lead->status->getLabel(),
            $safe($lead->assignee?->name),
            $safe($lead->name),
            $safe($lead->company),
            $safe($lead->company_website),
            self::phone($lead->phone),
            $safe($lead->email),
            $safe($lead->country),
            $safe($lead->province_state),
            $lead->product ? $safe(Faq::nameOf($lead->product)) : '',
            $safe($lead->product_interest),
            $safe($lead->quantity),
            $safe($lead->destination_port),
            $safe($lead->incoterm),
            $safe($lead->message),
            $safe($lead->notes),
            $lead->quoted_at?->format('d/m/Y H:i') ?? '',
            $safe($lead->source_url),
            $safe($lead->utm_source),
            $safe($lead->utm_medium),
            $safe($lead->utm_campaign),
            $safe($lead->gclid),
        ];
    }

    /** Ô bắt đầu bằng = + - @ (công thức) thì thêm dấu ' để Excel không chạy. */
    public static function safe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /** Số điện thoại: chỉ giữ ký tự hợp lệ, bọc ="…" để Excel không bỏ số 0 đầu / đổi +84 thành số. */
    public static function phone(?string $phone): string
    {
        $clean = preg_replace('/[^0-9+ ().-]/', '', (string) $phone);

        return $clean === '' ? '' : '="'.$clean.'"';
    }
}
