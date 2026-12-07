<?php

namespace App\Filament\Resources\Anggotas\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AnggotaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('kode_anggota')
                    ->label('Kode Anggota')
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('nama')
                    ->label('Nama')
                    ->required(),
                Textarea::make('alamat')
                    ->label('Alamat'),
                TextInput::make('no_hp')
                    ->label('No. HP')
                    ->tel(),
            ]);
    }
}