<?php

namespace App\Filament\Resources\Kategoris;

use App\Support\Peran;
use Illuminate\Database\Eloquent\Model;
use App\Filament\Resources\Kategoris\Pages\CreateKategori;
use App\Filament\Resources\Kategoris\Pages\EditKategori;
use App\Filament\Resources\Kategoris\Pages\ListKategoris;
use App\Filament\Resources\Kategoris\Schemas\KategoriForm;
use App\Filament\Resources\Kategoris\Tables\KategorisTable;
use App\Models\Kategori;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class KategoriResource extends Resource
{
    protected static ?string $model = Kategori::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $navigationLabel = 'Data Kategori';

    protected static ?string $modelLabel = 'Kategori';
    
    protected static ?string $pluralModelLabel = 'Kategori';
    

    public static function form(Schema $schema): Schema
    {
        return KategoriForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KategorisTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKategoris::route('/'),
            'create' => CreateKategori::route('/create'),
            'edit' => EditKategori::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return Peran::adalah('admin', 'petugas');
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
}
