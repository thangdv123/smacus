<?php

namespace App\Filament\RelationManagers;

use App\Filament\Resources\Faqs\Schemas\FaqForm;
use App\Filament\Resources\Faqs\Tables\FaqsTable;
use App\Filament\Support\Bilingual;
use App\Models\Faq;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Khu "FAQ" trong trang sửa sản phẩm / danh mục sản phẩm / trang: thêm, sửa, sắp xếp FAQ gắn vào mục đó.
 */
class FaqsRelationManager extends RelationManager
{
    protected static string $relationship = 'faqs';

    protected static ?string $title = 'FAQ (câu hỏi thường gặp)';

    protected static ?string $modelLabel = 'FAQ';

    protected static ?string $pluralModelLabel = 'FAQ';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(FaqForm::components(withTarget: false));
    }

    public function table(Table $table): Table
    {
        $table = FaqsTable::configure($table, withTarget: false)
            ->emptyStateHeading('Chưa có FAQ')
            ->emptyStateDescription('FAQ hiện cuối trang và được đánh dấu FAQPage cho Google / AI.')
            ->headerActions([
                CreateAction::make()
                    ->label('Thêm FAQ')
                    ->using(function (array $data): Model {
                        $translations = Arr::pull($data, Bilingual::STATE_KEY, []);
                        $faq = new Faq(Arr::only($data, ['sort_order', 'is_active']));
                        $faq->faqable()->associate($this->getOwnerRecord());
                        Bilingual::fill($faq, $translations);
                        $faq->save();
                        Bilingual::warnIfMissingTranslation($faq);

                        return $faq;
                    }),
            ]);

        return $table->recordActions([
            EditAction::make()
                ->fillForm(fn (Faq $record): array => [
                    ...Arr::only($record->attributesToArray(), ['sort_order', 'is_active']),
                    Bilingual::STATE_KEY => Bilingual::extract($record),
                ])
                ->using(function (Faq $record, array $data): Model {
                    $translations = Arr::pull($data, Bilingual::STATE_KEY, []);
                    $record->fill(Arr::only($data, ['sort_order', 'is_active']));
                    Bilingual::fill($record, $translations);
                    $record->save();
                    Bilingual::warnIfMissingTranslation($record);

                    return $record;
                }),
            DeleteAction::make(),
        ]);
    }
}
