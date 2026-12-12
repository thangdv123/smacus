<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Field;

/**
 * Trình soạn thảo CKEditor 5 (HTML). JS: resources/js/ckeditor.js (Vite).
 * Có nút "Chèn ảnh từ thư viện" dùng popup thư viện media chung.
 *
 * CkEditor::make('content')->label('Nội dung')
 */
class CkEditor extends Field
{
    protected string $view = 'filament.forms.components.ckeditor';

    protected string|null $placeholderText = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Lưu HTML; nội dung rỗng ("<p>&nbsp;</p>") coi như trống.
        $this->dehydrateStateUsing(static function (?string $state): ?string {
            if ($state === null) {
                return null;
            }

            $text = trim(str_replace(["\u{00A0}", '&nbsp;'], ' ', strip_tags($state)));

            return $text === '' && ! preg_match('/<(img|table|iframe|hr)\b/i', $state) ? null : $state;
        });
    }

    public function placeholder(?string $text): static
    {
        $this->placeholderText = $text;

        return $this;
    }

    public function getPlaceholder(): ?string
    {
        return $this->placeholderText;
    }
}
