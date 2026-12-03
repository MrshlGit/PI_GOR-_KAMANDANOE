<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DaftarTagihanController extends Controller
{
    private array $excludedStatuses = [
        'lunas',
        'selesai',
        'batal',
        'dibatalkan',
        'cancelled',
        'paid',
        'menunggu_verifikasi',
        'menunggu verifikasi',
        'pending',
        'terverifikasi',
    ];

    private array $activePaymentStatuses = [
        'pending',
        'menunggu_verifikasi',
        'menunggu verifikasi',
        'terverifikasi',
        'lunas',
        'paid',
    ];

    private function getPaidDetailItemIds($userId): array
    {
        $ids = Cache::get("paid_detail_items_user_{$userId}", []);
        return is_array($ids) ? array_values(array_unique(array_map('strval', $ids))) : [];
    }

    private function getPaidOrActiveBookingIds($userId): array
    {
        $activePaymentStatuses = $this->activePaymentStatuses;

        $fromPembayaran = DB::table('pembayaran as p')
            ->leftJoin('detail_item_booking as dib', 'p.id_detail_item_booking', '=', 'dib.id_detail')
            ->leftJoin('booking as b', 'dib.id_booking', '=', 'b.id_booking')
            ->where(function ($q) use ($userId) {
                $q->where('b.id_user', $userId)
                    ->orWhereNull('b.id_user');
            })
            ->whereIn(DB::raw('LOWER(TRIM(COALESCE(p.status_pembayaran, \'\')))'), $activePaymentStatuses)
            ->pluck('dib.id_booking')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $fromBookingStatus = DB::table('booking')
            ->where('id_user', $userId)
            ->whereIn(DB::raw('LOWER(TRIM(COALESCE(status_booking, \'\')))'), $this->excludedStatuses)
            ->pluck('id_booking')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return array_values(array_unique(array_merge($fromPembayaran, $fromBookingStatus)));
    }

    private function getActiveBookings($userId): Collection
    {
        $excludedStatuses = $this->excludedStatuses;
        $activePaymentStatuses = $this->activePaymentStatuses;

        return DB::table('booking as b')
            ->leftJoin('lapangan as l', 'b.id_lapangan', '=', 'l.id_lapangan')
            ->select(
                'b.id_booking',
                'b.id_user',
                'b.id_lapangan',
                'b.tgl_main',
                'b.jam_mulai',
                'b.status_booking',
                'b.total_bayar',
                'b.durasi',
                'l.nama_lapangan',
                'l.tipe_lantai',
                'l.harga_per_jam'
            )
            ->where('b.id_user', $userId)
            ->where(function ($query) use ($excludedStatuses) {
                $query->whereNull('b.status_booking')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(b.status_booking))'), $excludedStatuses);
            })
            ->whereNotExists(function ($query) use ($activePaymentStatuses) {
                $query->select(DB::raw(1))
                    ->from('pembayaran as p')
                    ->join('detail_item_booking as dib', 'p.id_detail_item_booking', '=', 'dib.id_detail')
                    ->whereColumn('dib.id_booking', 'b.id_booking')
                    ->whereIn(DB::raw('LOWER(TRIM(COALESCE(p.status_pembayaran, \'\')))'), $activePaymentStatuses);
            })
            ->orderBy('b.tgl_main', 'desc')
            ->orderBy('b.jam_mulai', 'desc')
            ->get();
    }

    private function getDaftarTagihanTable($userId, array $excludedBookingIds): Collection
    {
        if (!Schema::hasTable('daftar_tagihan')) {
            return collect();
        }

        $activePaymentStatuses = $this->activePaymentStatuses;

        $query = DB::table('daftar_tagihan as dt')
            ->leftJoin('booking as b', 'dt.id_booking', '=', 'b.id_booking')
            ->leftJoin('lapangan as l', 'b.id_lapangan', '=', 'l.id_lapangan')
            ->select(
                'dt.*',
                'b.id_user',
                'b.tgl_main',
                'b.jam_mulai',
                'b.durasi',
                'b.status_booking',
                'l.nama_lapangan',
                'l.tipe_lantai'
            )
            ->where(function ($q) use ($userId) {
                $q->where('b.id_user', $userId);
                if (Schema::hasColumn('daftar_tagihan', 'id_user')) {
                    $q->orWhere('dt.id_user', $userId);
                }
            });

        if (!empty($excludedBookingIds)) {
            $query->where(function ($q) use ($excludedBookingIds) {
                $q->whereNull('dt.id_booking')
                    ->orWhereNotIn('dt.id_booking', $excludedBookingIds);
            });
        }

        $query->whereNotExists(function ($sub) use ($activePaymentStatuses) {
            $sub->select(DB::raw(1))
                ->from('pembayaran as p')
                ->join('detail_item_booking as dib', 'p.id_detail_item_booking', '=', 'dib.id_detail')
                ->whereColumn('dib.id_booking', 'dt.id_booking')
                ->whereIn(DB::raw('LOWER(TRIM(COALESCE(p.status_pembayaran, \'\')))'), $activePaymentStatuses);
        });

        if (Schema::hasColumn('daftar_tagihan', 'status')) {
            $excludedStatuses = $this->excludedStatuses;
            $query->where(function ($q) use ($excludedStatuses) {
                $q->whereNull('dt.status')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(dt.status))'), $excludedStatuses);
            });
        }

        return $query->get();
    }

    private function getDetailItemsForUser($userId, array $bookingIds, array $excludedBookingIds): Collection
    {
        if (!Schema::hasTable('detail_items')) {
            return collect();
        }

        $hasPesanans = Schema::hasTable('pesanans');
        $hasPesananUserCol = $hasPesanans && Schema::hasColumn('pesanans', 'id_user');
        $hasPesananStatusCol = $hasPesanans && Schema::hasColumn('pesanans', 'status');
        $hasDetailStatusCol = Schema::hasColumn('detail_items', 'status');
        $activePaymentStatuses = $this->activePaymentStatuses;
        $paidDetailIds = $this->getPaidDetailItemIds($userId);

        $query = DB::table('detail_items as d')
            ->leftJoin('alats as a', 'd.id_alat', '=', 'a.id_alat')
            ->leftJoin('makanans as m', 'd.id_makanan', '=', 'm.id_makanan');

        if ($hasPesanans) {
            $query->leftJoin('pesanans as p', 'd.id_pesanan', '=', 'p.id_pesanan');
        }

        $selects = [
            'd.id_detail_item',
            'd.id_pesanan',
            'd.id_alat',
            'd.id_makanan',
            'd.nama_item',
            'd.jumlah',
            'd.harga_satuan',
            'd.subtotal',
            'a.nama as nama_alat',
            'a.harga_sewa as harga_alat',
            'm.nama as nama_makanan',
            'm.harga_sewa as harga_makanan',
        ];

        if ($hasPesananUserCol) {
            $selects[] = 'p.id_user as pesanan_id_user';
        }
        if ($hasPesananStatusCol) {
            $selects[] = 'p.status as pesanan_status';
        }

        $query->select($selects)
            ->where(function ($q) use ($bookingIds, $userId, $hasPesananUserCol) {
                $hasCondition = false;

                if (!empty($bookingIds)) {
                    $q->whereIn('d.id_pesanan', $bookingIds);
                    $hasCondition = true;
                }

                if ($hasPesananUserCol && !is_null($userId)) {
                    if ($hasCondition) {
                        $q->orWhere('p.id_user', $userId);
                    } else {
                        $q->where('p.id_user', $userId);
                    }
                    $hasCondition = true;
                }

                if (!$hasCondition) {
                    $q->whereRaw('1 = 0');
                }
            });

        if (!empty($paidDetailIds)) {
            $query->whereNotIn(DB::raw('CAST(d.id_detail_item AS CHAR)'), $paidDetailIds);
        }

        if (!empty($excludedBookingIds)) {
            $query->whereNotIn('d.id_pesanan', $excludedBookingIds);
        }

        $query->whereNotExists(function ($sub) use ($activePaymentStatuses) {
            $sub->select(DB::raw(1))
                ->from('pembayaran as p')
                ->join('detail_item_booking as dib', 'p.id_detail_item_booking', '=', 'dib.id_detail')
                ->whereColumn('dib.id_booking', 'd.id_pesanan')
                ->whereIn(DB::raw('LOWER(TRIM(COALESCE(p.status_pembayaran, \'\')))'), $activePaymentStatuses);
        });

        if ($hasDetailStatusCol) {
            $excludedStatuses = $this->excludedStatuses;
            $query->where(function ($q) use ($excludedStatuses) {
                $q->whereNull('d.status')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(d.status))'), $excludedStatuses);
            });
        }

        if ($hasPesananStatusCol) {
            $excludedStatuses = $this->excludedStatuses;
            $query->where(function ($q) use ($excludedStatuses) {
                $q->whereNull('p.status')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(p.status))'), $excludedStatuses);
            });
        }

        return $query->orderBy('d.id_detail_item', 'asc')->get();
    }

    private function hitungHargaBooking(object $item): float
    {
        $hargaPerJam   = (float) ($item->harga_per_jam ?? 0);
        $durasiBooking = max(1, (int) ($item->durasi ?? 1));
        $hargaHitung   = $hargaPerJam * $durasiBooking;
        $hargaDb       = (float) ($item->total_bayar ?? 0);

        if ($hargaHitung > 0) {
            return $hargaHitung;
        }

        if ($hargaDb > 0) {
            return $hargaDb;
        }

        return 0.0;
    }

    private function formatDetailItem(object $detail): array
    {
        if (!is_null($detail->id_makanan)) {
            $namaItem  = $detail->nama_makanan ?? $detail->nama_item ?? 'Makanan';
            $jenisItem = 'Makanan';
            $hargaRef  = (float) ($detail->harga_makanan ?? 0);
        } elseif (!is_null($detail->id_alat)) {
            $namaItem  = $detail->nama_alat ?? $detail->nama_item ?? 'Alat';
            $jenisItem = 'Alat';
            $hargaRef  = (float) ($detail->harga_alat ?? 0);
        } else {
            $namaItem  = $detail->nama_item ?? 'Item';
            $jenisItem = 'Lainnya';
            $hargaRef  = 0.0;
        }

        $jumlahItem  = max(1, (int) ($detail->jumlah ?? 1));
        $subtotalDb  = (float) ($detail->subtotal ?? 0);
        $hargaSatuan = (float) ($detail->harga_satuan ?? 0);

        $hargaItem = $subtotalDb > 0
            ? $subtotalDb
            : ($hargaSatuan > 0 ? $hargaSatuan * $jumlahItem : $hargaRef * $jumlahItem);

        return [
            'id_detail_item' => $detail->id_detail_item,
            'id_pesanan'     => $detail->id_pesanan,
            'nama'           => $namaItem,
            'jenis'          => $jenisItem,
            'jumlah'         => $jumlahItem,
            'subtotal'       => $hargaItem,
        ];
    }

    public function index()
    {
        $user = auth()->user();

        $customer = [
            'nama'    => $user->username ?? '-',
            'telepon' => $user->noHp ?? '-',
            'email'   => $user->email ?? '-',
        ];

        $excludedBookingIds = $this->getPaidOrActiveBookingIds($user->id);
        $excludedStrIds = array_map('strval', $excludedBookingIds);
        $bookings = $this->getActiveBookings($user->id);

        $tagihans = [];
        $totalKumulatif = 0.0;
        $bookingIds = [];
        $existingBookingKeys = [];

        foreach ($bookings as $item) {
            if (in_array((string) $item->id_booking, $excludedStrIds, true)) {
                continue;
            }

            $bookingIds[] = $item->id_booking;
            $existingBookingKeys[(string) $item->id_booking] = true;

            $namaLapangan  = $item->nama_lapangan ?? 'Lapangan';
            $tipeLantai    = $item->tipe_lantai ?? '-';
            $durasiBooking = max(1, (int) ($item->durasi ?? 1));
            $hargaBooking  = $this->hitungHargaBooking($item);

            $tagihans[] = [
                'id_booking' => $item->id_booking,
                'nama'       => $namaLapangan,
                'jenis'      => $tipeLantai,
                'jumlah'     => 1,
                'durasi'     => $durasiBooking,
                'harga'      => $hargaBooking,
                'tgl_main'   => $item->tgl_main,
                'jam_mulai'  => $item->jam_mulai,
            ];

            $totalKumulatif += $hargaBooking;
        }

        $rowsDaftarTagihan = $this->getDaftarTagihanTable($user->id, $excludedBookingIds);

        foreach ($rowsDaftarTagihan as $dt) {
            $idBookingDt = (string) ($dt->id_booking ?? '');

            if ($idBookingDt !== '' && in_array($idBookingDt, $excludedStrIds, true)) {
                continue;
            }

            if ($idBookingDt !== '' && isset($existingBookingKeys[$idBookingDt])) {
                continue;
            }

            if ($idBookingDt !== '') {
                $bookingIds[] = $dt->id_booking;
            }

            $hargaDt = (float) ($dt->total_tagihan ?? $dt->subtotal ?? $dt->harga ?? 0);
            $jumlahDt = max(1, (int) ($dt->jumlah ?? 1));
            $durasiDt = !empty($dt->durasi) ? max(1, (int) $dt->durasi) : '-';

            $tagihans[] = [
                'id_booking' => $dt->id_booking ?? null,
                'nama'       => $dt->nama_item ?? $dt->nama_lapangan ?? 'Tagihan',
                'jenis'      => $dt->jenis ?? $dt->tipe_lantai ?? 'Tagihan',
                'jumlah'     => $jumlahDt,
                'durasi'     => $durasiDt,
                'harga'      => $hargaDt,
                'tgl_main'   => $dt->tgl_main ?? null,
                'jam_mulai'  => $dt->jam_mulai ?? null,
            ];

            $totalKumulatif += $hargaDt;
        }

        $bookingIds = array_values(array_unique(array_filter(
            $bookingIds,
            fn ($id) => !in_array((string) $id, $excludedStrIds, true)
        )));

        $detailItems = $this->getDetailItemsForUser($user->id, $bookingIds, $excludedBookingIds);

        foreach ($detailItems as $detail) {
            $parsed = $this->formatDetailItem($detail);

            $tagihans[] = [
                'id_booking' => $parsed['id_pesanan'],
                'nama'       => $parsed['nama'],
                'jenis'      => $parsed['jenis'],
                'jumlah'     => $parsed['jumlah'],
                'durasi'     => '-',
                'harga'      => $parsed['subtotal'],
                'tgl_main'   => null,
                'jam_mulai'  => null,
            ];

            $totalKumulatif += $parsed['subtotal'];
        }

        $booking = $bookings->first();
        $menunggu = MenungguVerifikasiController::cariMenungguVerifikasi($user->id);

        return view('ViewDaftarTagihan', compact(
            'customer',
            'tagihans',
            'booking',
            'totalKumulatif',
            'menunggu'
        ));
    }
}