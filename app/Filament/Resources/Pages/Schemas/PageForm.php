<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Forms\Components\CkEditor;
use App\Filament\Support\Bilingual;
use App\Models\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Module 9 — Trang tĩnh. Trang hệ thống (có key) chỉ sửa nội dung, không đổi key / không xóa.
 */
class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make(fn (?Page $record): string => 'Trang hệ thống: '.$record?->key)
                    ->description(fn (?Page $record): ?string => trim(($record?->systemDescription() ?? '').' Trang này được website dùng cố định nên không xóa được; tên, slug và nội dung vẫn sửa được.'))
                    ->info()
                    ->visible(fn (?Page $record): bool => (bool) $record?->isSystem())
                    ->columnSpanFull(),

                Section::make('Thông tin chung')
                    ->columnSpanFull()
                    ->schema([
                        Bilingual::ogImage('Dùng chung cho bản Tiếng Việt và English. Nên dùng ảnh ngang, tối thiểu 1200 × 630 px.'),
                    ]),

                Bilingual::tabs(fn (string $locale): array => [
                    ...Bilingual::nameAndSlug(
                        locale: $locale,
                        translationTable: 'page_translations',
                        foreignKey: 'page_id',
                        otherFields: ['content', 'seo_title', 'seo_description', 'is_published'],
                        nameLabel: 'Tiêu đề trang',
                        nameField: 'title',
                    ),
                    CkEditor::make('content')
                        ->label('Nội dung')
                        ->helperText('Mở đầu nên trả lời thẳng nội dung chính; dùng tiêu đề H2/H3 dạng câu hỏi.'),
                    Bilingual::seo(withOgImage: false),
                    Bilingual::publishedToggle($locale),
                ]),
            ]);
    }
}
