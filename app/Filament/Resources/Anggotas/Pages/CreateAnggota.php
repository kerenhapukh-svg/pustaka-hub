<?php

namespace App\Filament\Resources\Anggotas\Pages;

use App\Filament\Resources\Anggotas\AnggotaResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateAnggota extends CreateRecord
{
    protected static string $resource = AnggotaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            if (! empty($data['buat_akun'])) {
                $user = User::create([
                    'name' => $data['nama'],
                    'email' => $data['email'],
                    'password' => $data['password'], // di-hash otomatis oleh cast 'hashed'
                    'role' => 'anggota',
                ]);

                $data['user_id'] = $user->id;
            }

            // Field bantu ini bukan kolom tabel anggotas.
            unset($data['buat_akun'], $data['email'], $data['password']);

            return parent::handleRecordCreation($data);
        });
    }
}
