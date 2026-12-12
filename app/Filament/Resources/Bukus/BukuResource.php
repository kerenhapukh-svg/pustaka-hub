<?php

namespace App\Filament\Resources\Bukus;

use App\Support\Peran;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Resources\Bukus\Pages\CreateBuku;
use App\Filament\Resources\Bukus\Pages\EditBuku;
use App\Filament\Resources\Bukus\Pages\ListBukus;
use App\Filament\Resources\Bukus\Schemas\BukuForm;
use App\Filament\Resources\Bukus\Tables\BukusTable;
use App\Models\Buku;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BukuResource extends Resource
{
    protected static ?string $model = Buku::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Data Buku';

    protected static ?string $modelLabel = 'Buku';

    protected static ?string $pluralModelLabel = 'Buku';

    public static function form(Schema $schema): Schema
    {
        return BukuForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BukusTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function canViewAny(): bool
    {
        return Peran::adalah('admin', 'petugas', 'anggota');
    }

    public static function canCreate(): bool
    {
        return Peran::adalah('admin', 'petugas');
    }

    public static function canEdit(Model $record): bool
    {
        return Peran::adalah('admin', 'petugas');
    }

    public static function canDelete(Model $record): bool
    {
        return Peran::adalah('admin', 'petugas');
    }

    public static function canDeleteAny(): bool
    {
        return Peran::adalah('admin', 'petugas');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBukus::route('/'),
            'create' => CreateBuku::route('/create'),
            'edit' => EditBuku::route('/{record}/edit'),
        ];
    }
}
