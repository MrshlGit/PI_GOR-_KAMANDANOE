<?php

namespace App\Models\Admin;

class Ringkasan
{
    public static function jumlahPemesanan(): array
    {
        return [
            'lapangan' => Booking::count(),
            'makanan' => Pemesanan::countForCategory('makanan'),
            'alat' => Pemesanan::countForCategory('alat'),
        ];
    }
}
