<?php

namespace App\Filament\Resources\Anggotas\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;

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
                Select::make('user_id')
                    ->label('Akun Login')
                    ->relationship('user', 'name', fn ($query) => $query->where('role', 'anggota'))
                    ->searchable()
                    ->preload()
                    ->unique(ignoreRecord: true)
                    ->helperText('Opsional. Pilih akun supaya anggota bisa login dan melihat riwayatnya.'),
            ]);
    }
}