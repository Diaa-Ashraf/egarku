<?php

declare(strict_types=1);

namespace App\Filament\Resources\AdReports\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    protected static ?string $title = 'سجل ملاحظات الفريق';

    protected static ?string $modelLabel = 'ملاحظة';

    protected static ?string $pluralModelLabel = 'ملاحظات الفريق';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('note')
                    ->label('ملاحظة المتابعة')
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),

                Toggle::make('is_internal')
                    ->label('ملاحظة داخلية للفريق فقط')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('adminUser.name')
                    ->label('عضو الفريق')
                    ->placeholder('الإدارة'),

                TextColumn::make('note')
                    ->label('الملاحظة')
                    ->wrap(),

                IconColumn::make('is_internal')
                    ->label('داخلية')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('إضافة ملاحظة متابعة')
                    ->mutateDataUsing(static function (array $data): array {
                        $data['admin_user_id'] = auth('admin')->id();

                        return $data;
                    }),
            ]);
    }
}
