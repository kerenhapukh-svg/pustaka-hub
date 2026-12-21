<?php

namespace App\Filament\Resources\Anggotas\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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

                Toggle::make('buat_akun')
                    ->label('Buatkan akun login')
                    ->helperText('Aktifkan agar anggota bisa login dan melihat riwayat peminjamannya.')
                    ->live()
                    ->visibleOn('create'),
                TextInput::make('email')
                    ->label('Email Akun')
                    ->email()
                    ->unique('users', 'email')
                    ->visible(fn ($get): bool => (bool) $get('buat_akun'))
                    ->required(fn ($get): bool => (bool) $get('buat_akun')),
                TextInput::make('password')
                    ->label('Password Awal')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->visible(fn ($get): bool => (bool) $get('buat_akun'))
                    ->required(fn ($get): bool => (bool) $get('buat_akun')),

                Select::make('user_id')
                    ->label('Akun Login')
                    ->relationship('user', 'name', fn ($query) => $query->where('role', 'anggota'))
                    ->searchable()
                    ->preload()
                    ->unique(ignoreRecord: true)
                    ->hidden(fn ($get): bool => (bool) $get('buat_akun'))
                    ->helperText('Opsional. Pilih akun yang sudah ada supaya anggota bisa login dan melihat riwayatnya.'),
            ]);
    }
}
