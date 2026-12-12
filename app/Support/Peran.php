<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

class Peran
{
    public static function adalah(string ...$peran): bool
    {
        return in_array(Auth::user()?->role, $peran, true);
    }
}