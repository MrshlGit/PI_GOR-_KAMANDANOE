<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MenungguVerifikasiController extends Controller
{
    public static array $waitingStatuses = [
        'pending',
        'menunggu_verifikasi',
        'menunggu verifikasi',
        'menunggu konfirmasi',
        'menunggu_konfirmasi',
        'belum diverifikasi',
        'diproses',
    ];

    public static function cariMenungguVerifikasi(int|string $userId): ?object
    {
        return DB::table('pembayaran as p')
            ->leftJoin('detail_item_booking as dib', 'p.id_detail_item_booking', '=', 'dib.id_detail')
            ->leftJoin('booking as b', 'dib.id_booking', '=', 'b.id_booking')
            ->where('b.id_user', $userId)
            ->whereIn(DB::raw('LOWER(TRIM(COALESCE(p.status_pembayaran, \'\')))'), self::$waitingStatuses)
            ->orderByDesc('p.id_pembayaran')
            ->select('p.*', 'b.id_booking', 'b.id_user')
            ->first();
    }

    private function hitungNominalPembayaran(object $pembayaran): float
    {
        $pembayaranNominal = 0.0;
        if (Schema::hasColumn('pembayaran', 'nominal_bayar') && !is_null($pembayaran->nominal_bayar ?? null)) {
            $pembayaranNominal = (float) $pembayaran->nominal_bayar;
        } elseif (Schema::hasColumn('pembayaran', 'total_bayar') && !is_null($pembayaran->total_bayar ?? null)) {
            $pembayaranNominal = (float) $pembayaran->total_bayar;
        }

        if ($pembayaranNominal > 0) {
            return $pembayaranNominal;
        }

        $hargaDb = (float) ($pembayaran->subtotal ?? $pembayaran->total_bayar ?? 0);
        $hargaHitung = (float) ($pembayaran->harga_per_jam ?? 0) * max(1, (int) ($pembayaran->durasi ?? 1));

        if ($hargaDb > 0) {
            return $hargaDb;
        }

        $totalDetail = 0.0;
        if (!empty($pembayaran->id_booking) && Schema::hasTable('detail_items')) {
            $rawDetailItems = DB::table('detail_items as d')
                ->leftJoin('alats as a', 'd.id_alat', '=', 'a.id_alat')
                ->leftJoin('makanans as m', 'd.id_makanan', '=', 'm.id_makanan')
                ->select(
                    'd.jumlah',
                    'd.harga_satuan',
                    'd.subtotal',
                    'd.id_alat',
                    'd.id_makanan',
                    'a.harga_sewa as harga_alat',
                    'm.harga_sewa as harga_makanan'
                )
                ->where('d.id_pesanan', $pembayaran->id_booking)
                ->get();

            foreach ($rawDetailItems as $detail) {
                $jumlahItem  = max(1, (int) ($detail->jumlah ?? 1));
                $subtotalDb  = (float) ($detail->subtotal ?? 0);
                $hargaSatuan = (float) ($detail->harga_satuan ?? 0);
                $hargaRef    = !is_null($detail->id_makanan)
                    ? (float) ($detail->harga_makanan ?? 0)
                    : (float) ($detail->harga_alat ?? 0);

                $totalDetail += $subtotalDb > 0
                    ? $subtotalDb
                    : ($hargaSatuan > 0 ? $hargaSatuan * $jumlahItem : $hargaRef * $jumlahItem);
            }
        }

        return $hargaHitung + $totalDetail;
    }

    public function status(Request $request, $id)
    {
        $user = auth()->user();

        $pembayaran = DB::table('pembayaran')
            ->leftJoin('detail_item_booking', 'pembayaran.id_detail_item_booking', '=', 'detail_item_booking.id_detail')
            ->leftJoin('booking', 'detail_item_booking.id_booking', '=', 'booking.id_booking')
            ->where('pembayaran.id_pembayaran', $id)
            ->where(function ($query) use ($user) {
                $query->where('booking.id_user', $user->id)
                    ->orWhereNull('booking.id_user');
            })
            ->select('pembayaran.id_pembayaran', 'pembayaran.status_pembayaran')
            ->first();

        if (!$pembayaran) {
            return response()->json([
                'status' => 'not_found',
                'redirect_url' => route('pembayaran.riwayat'),
            ], 404);
        }

        $statusNormalized = strtolower(trim((string) ($pembayaran->status_pembayaran ?? '')));

        if ($statusNormalized === 'terverifikasi') {
            $request->session()->flash('success', 'Pembayaran Anda telah terverifikasi.');

            return response()->json([
                'status' => 'terverifikasi',
                'status_label' => 'Terverifikasi',
                'message' => 'Pembayaran Anda telah terverifikasi. Mengalihkan ke riwayat transaksi...',
                'redirect_url' => route('pembayaran.riwayat'),
            ]);
        }

        if (!in_array($statusNormalized, self::$waitingStatuses, true)) {
            return response()->json([
                'status' => $statusNormalized,
                'redirect_url' => route('pembayaran.riwayat'),
            ]);
        }

        return response()->json([
            'status' => 'waiting',
            'status_pembayaran' => $pembayaran->status_pembayaran,
            'redirect_url' => null,
        ]);
    }

    public function layananInformasi($id = null)
    {
        $user = auth()->user();

        $query = DB::table('pembayaran as p')
            ->leftJoin('detail_item_booking as dib', 'p.id_detail_item_booking', '=', 'dib.id_detail')
            ->leftJoin('booking as b', 'dib.id_booking', '=', 'b.id_booking')
            ->leftJoin('lapangan as l', 'b.id_lapangan', '=', 'l.id_lapangan')
            ->where(function ($q) use ($user) {
                $q->where('b.id_user', $user->id)
                    ->orWhereNull('b.id_user');
            })
            ->select(
                'p.*',
                'dib.id_booking',
                'dib.subtotal',
                'b.tgl_main',
                'b.jam_mulai',
                'b.durasi',
                'b.total_bayar',
                'l.nama_lapangan',
                'l.harga_per_jam'
            );

        if (!empty($id)) {
            $pembayaran = $query->where('p.id_pembayaran', $id)->first();
        } else {
            $pembayaran = $query->orderByDesc('p.tgl_bayar')->first();
        }

        if (!$pembayaran) {
            return redirect()->route('pembayaran.riwayat');
        }

        $statusNormalized = strtolower(trim((string) ($pembayaran->status_pembayaran ?? '')));
        $isTerverifikasi = in_array($statusNormalized, ['terverifikasi', 'lunas', 'paid'], true);

        $nominal = $this->hitungNominalPembayaran($pembayaran);
        $totalFormatted = 'Rp. ' . number_format($nominal, 0, ',', '.');

        return view('ViewLayananInformasi', compact(
            'pembayaran',
            'totalFormatted',
            'isTerverifikasi',
            'user'
        ));
    }

    public function index($id)
    {
        $user = auth()->user();

        $pembayaran = DB::table('pembayaran')
            ->leftJoin('detail_item_booking', 'pembayaran.id_detail_item_booking', '=', 'detail_item_booking.id_detail')
            ->leftJoin('booking', 'detail_item_booking.id_booking', '=', 'booking.id_booking')
            ->leftJoin('lapangan', 'booking.id_lapangan', '=', 'lapangan.id_lapangan')
            ->where('pembayaran.id_pembayaran', $id)
            ->where(function ($query) use ($user) {
                $query->where('booking.id_user', $user->id)
                    ->orWhereNull('booking.id_user');
            })
            ->select(
                'pembayaran.*',
                'detail_item_booking.id_booking',
                'detail_item_booking.subtotal',
                'booking.total_bayar',
                'booking.durasi',
                'lapangan.harga_per_jam'
            )
            ->first();

        if (!$pembayaran) {
            abort(404);
        }

        $statusNormalized = strtolower(trim((string) ($pembayaran->status_pembayaran ?? '')));

        if ($statusNormalized === 'terverifikasi') {
            return redirect()->route('pembayaran.riwayat')
                ->with('success', 'Pembayaran Anda telah terverifikasi.');
        }

        if (!in_array($statusNormalized, self::$waitingStatuses, true)) {
            return redirect()->route('pembayaran.riwayat');
        }

        $nominal = $this->hitungNominalPembayaran($pembayaran);
        $totalFormatted = 'Rp. ' . number_format($nominal, 0, ',', '.');

        return view('ViewMenungguVerifikasi', compact(
            'pembayaran',
            'totalFormatted',
            'user'
        ));
    }
}