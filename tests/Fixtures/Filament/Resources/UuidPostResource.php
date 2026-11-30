<?php

namespace F4nu\Fllock\Tests\Fixtures\Filament\Resources;

use F4nu\Fllock\Filament\Tables\Columns\RecordLockColumn;
use F4nu\Fllock\Tests\Fixtures\Filament\Resources\Pages\ManageUuidPosts;
use F4nu\Fllock\Tests\Fixtures\UuidPost;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * A resource with no edit page, so its rows edit in a modal.
 *
 * PostResource has an edit page, which makes its table's edit action a link,
 * and a link holds no modal lock. Without this the contract's row-modal tests
 * would skip every fixture and prove nothing.
 */
class UuidPostResource extends Resource {
    protected static ?string $model = UuidPost::class;

    public static function form(Schema $schema): Schema {
        return $schema->components([
            TextInput::make('title')->required(),
        ]);
    }

    public static function table(Table $table): Table {
        return $table
            ->columns([
                RecordLockColumn::make(),
                TextColumn::make('title'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array {
        return [
            'index' => ManageUuidPosts::route('/'),
        ];
    }
}
