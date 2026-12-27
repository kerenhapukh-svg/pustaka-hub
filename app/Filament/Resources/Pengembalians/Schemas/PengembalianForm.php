<?php

namespace App\Filament\Resources\Pengembalians\Schemas;

use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PengembalianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('info_anggota')
                    ->label('Anggota')
                    ->disabled()
                    ->dehydrated(false)
                    ->afterStateHydrated(fn ($component, $record) => $component->state(
                        $record?->peminjaman?->anggota?->nama
                    )),
                TextInput::make('info_tanggal_pinjam')
                    ->label('Tanggal Pinjam')
                    ->disabled()
                    ->dehydrated(false)
                    ->afterStateHydrated(fn ($component, $record) => $component->state(
                        $record?->peminjaman
                            ? Carbon::parse($record->peminjaman->tanggal_pinjam)->format('d M Y')
                            : null
                    )),
                TextInput::make('info_jatuh_tempo')
                    ->label('Jatuh Tempo')
                    ->disabled()
                    ->dehydrated(false)
                    ->afterStateHydrated(fn ($component, $record) => $component->state(
                        $record?->peminjaman
                            ? Carbon::parse($record->peminjaman->tanggal_jatuh_tempo)->format('d M Y')
                            : null
                    )),
                DatePicker::make('tanggal_kembali')
                    ->label('Tanggal Kembali')
                    ->required()
                    ->maxDate(now())
                    ->afterStateHydrated(fn ($component, $state) => $component->state(
                        $state ?? now()->toDateString()
                    )),
                Repeater::make('details')
                    ->label('Kondisi Tiap Buku')
                    ->relationship()
                    ->schema([
                        Select::make('buku_id')
                            ->label('Buku')
                            ->relationship('buku', 'judul')
                            ->disabled()
                            ->dehydrated(false)
                            ->validatedWhenNotDehydrated(false),
                        TextInput::make('jumlah')
                            ->label('Jumlah')
                            ->numeric()
                            ->disabled()
                            ->dehydrated(false)
                            ->validatedWhenNotDehydrated(false),
                        Select::make('kondisi_kembali')
                            ->label('Kondisi saat kembali')
                            ->options([
                                'baik' => 'Baik',
                                'rusak' => 'Rusak',
                                'hilang' => 'Hilang',
                            ])
                            ->required()
                            ->afterStateHydrated(fn ($component, $state) => $component->state(
                                $state ?? 'baik'
                            )),
                    ])
                    ->columns(3)
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->columnSpanFull(),
            ]);
    }
}