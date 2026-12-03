<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class RiwayatPembayaranController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $riwayat = DB::table('pembayaran as p')
            ->leftJoin('detail_item_booking as dib', 'p.id_detail_item_booking', '=', 'dib.id_detail')
            ->leftJoin('booking as b', 'dib.id_booking', '=', 'b.id_booking')
            ->leftJoin('lapangan as l', 'b.id_lapangan', '=', 'l.id_lapangan')
            ->where('b.id_user', $user->id)
            ->select(
                'p.id_pembayaran',
                'p.tgl_bayar',
                'p.id_detail_item_booking',
                'p.metode_bayar',
                'p.status_pembayaran',
                'p.bukti_transfer',
                'dib.id_booking',
                'dib.subtotal',
                'b.tgl_main',
                'b.jam_mulai',
                'b.durasi',
                'b.total_bayar',
                'l.nama_lapangan',
                'l.harga_per_jam'
            )
            ->orderByDesc('p.tgl_bayar')
            ->get();

        return view('ViewRiwayatPembayaran', compact('riwayat', 'user'));
    }
}