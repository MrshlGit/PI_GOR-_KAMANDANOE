<?php

namespace App\Models\Admin;

use App\Models\SaranKritik;
use App\Models\Admin\ManajemenAkun;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class Dashboard
{
    public static function data(bool $showAllFeedback = false): array
    {
        return [
            'statistik' => [
                'total_pengguna' => ManajemenAkun::query()->count(),
                'turnamen_aktif' => ManajemenTurnamen::jumlahMendatang(),
                'pendapatan_bulan_ini' => Booking::pendapatanBulanIni(),
                'pemesanan_baru' => Booking::jumlahMenunggu(),
            ],
            
            'booking' => Booking::terbaru(6),
            'lapangan' => Lapangan::denganStatus(),
            'grafik' => Booking::grafik('hari'),
            'saranKritik' => self::saranKritik($showAllFeedback),
            'jumlahSaranKritik' => SaranKritik::query()->count(),
            'tampilkanSemuaSaranKritik' => $showAllFeedback,
        ];
    }

    public static function grafik(string $periode): array
    {
        return Booking::grafik($periode);
    }

    private static function saranKritik(bool $showAll): Collection|LengthAwarePaginator
    {
        $query = SaranKritik::query()
            ->with('user:id,username')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        return $showAll
            ? $query->paginate(10)->withQueryString()
            : $query->limit(3)->get();
    }
}
