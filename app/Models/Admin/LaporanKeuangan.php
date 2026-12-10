<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class LaporanKeuangan

{
    private const BOOKING_PAID_STATUSES = ['dikonfirmasi', 'lunas', 'selesai'];

    private const ORDER_CONFIRMED_STATUSES = ['dikonfirmasi', 'lunas', 'selesai'];

    private const PAYMENT_PAID_STATUSES = [
        'lunas', 'terverifikasi', 'disetujui', 'approved', 'paid', 'success', 'berhasil',
    ];

    private const CANCELLED_STATUSES = ['batal', 'dibatalkan', 'cancelled'];

    private const CHART_COLORS = ['#f98a2e', '#3b82f6', '#22a06b', '#8b5cf6'];

    private const PRODUCT_CHART_COLORS = ['#ef6f6c', '#22a06b'];

    public function build(string $periode): array
    {
        $pendapatanBooking = (float) $this->paidBookings()->sum('booking.total_bayar');
        $lapangans = Lapangan::query()->orderBy('id_lapangan')->get();

        return [
            'periode' => $periode,
            'grafik' => $this->grafikPenjualan($periode, $lapangans),
            'kategoriPenjualan' => $this->kategoriPenjualan($pendapatanBooking),
            'topPelanggan' => $this->topPelanggan(),
            'topMakanan' => $this->topItems('makanan'),
            'topAlat' => $this->topItems('alat'),
        ];
    }

    public function summary(): array
    {
        $pendapatanBooking = (float) $this->paidBookings()->sum('booking.total_bayar');
        $pendapatanPesanan = (float) $this->reportableOrders()->sum('pesanans.total');
        $customerIds = $this->customerIds();

        return [
            'jumlahPendapatan' => $pendapatanBooking + $pendapatanPesanan,
            'jumlahTransaksi' => $this->paidBookings()->count() + $this->reportableOrders()->count(),
            'jumlahPelanggan' => ManajemenAkun::query()
                ->where('role', 'user')
                ->whereIn('id', $customerIds)
                ->count(),
        ];
    }

    private function paidBookings(): Builder
    {
        return DB::table('booking')
            ->whereNotIn(DB::raw('LOWER(booking.status_booking)'), self::CANCELLED_STATUSES)
            ->where(function (Builder $query): void {
                $query->whereIn(
                    DB::raw('LOWER(booking.status_booking)'),
                    self::BOOKING_PAID_STATUSES
                )->orWhereExists(function (Builder $payments): void {
                    $payments->selectRaw('1')
                        ->from('detail_item_booking as booking_detail')
                        ->join(
                            'pembayaran as payment',
                            'payment.id_detail_item_booking',
                            '=',
                            'booking_detail.id_detail'
                        )
                        ->whereColumn('booking_detail.id_booking', 'booking.id_booking')
                        ->whereIn(
                            DB::raw('LOWER(payment.status_pembayaran)'),
                            self::PAYMENT_PAID_STATUSES
                        );
                });
            });
    }

    private function reportableOrders(): Builder
    {
        return DB::table('pesanans')
            ->whereNotIn(DB::raw('LOWER(pesanans.status)'), self::CANCELLED_STATUSES)
            ->where(function (Builder $query): void {
                $query->whereIn(
                    DB::raw('LOWER(pesanans.status)'),
                    self::ORDER_CONFIRMED_STATUSES
                )->orWhereIn(
                    DB::raw('LOWER(pesanans.status_pembayaran)'),
                    self::PAYMENT_PAID_STATUSES
                );
            });
    }

    private function customerIds(): array
    {
        $bookingCustomers = DB::table('booking')
            ->whereNotIn(DB::raw('LOWER(status_booking)'), self::CANCELLED_STATUSES)
            ->whereNotNull('id_user')
            ->pluck('id_user');
        $orderCustomers = DB::table('pesanans')
            ->whereNotIn(DB::raw('LOWER(status)'), self::CANCELLED_STATUSES)
            ->whereNotNull('id_user')
            ->pluck('id_user');

        return $bookingCustomers
            ->merge($orderCustomers)
            ->unique()
            ->values()
            ->all();
    }

    private function topPelanggan(): array
    {
        $totalByUser = [];
        $bookingTotals = $this->paidBookings()
            ->whereNotNull('booking.id_user')
            ->select('booking.id_user')
            ->selectRaw('SUM(booking.total_bayar) as total')
            ->groupBy('booking.id_user')
            ->get();
        $orderTotals = $this->reportableOrders()
            ->whereNotNull('pesanans.id_user')
            ->select('pesanans.id_user')
            ->selectRaw('SUM(pesanans.total) as total')
            ->groupBy('pesanans.id_user')
            ->get();

        foreach ($bookingTotals->concat($orderTotals) as $row) {
            $id = (int) $row->id_user;
            $totalByUser[$id] = ($totalByUser[$id] ?? 0) + (float) $row->total;
        }

        $users = ManajemenAkun::query()
            ->where('role', 'user')
            ->whereIn('id', array_keys($totalByUser))
            ->get(['id', 'username'])
            ->keyBy('id');
        $ranking = [];

        foreach ($totalByUser as $id => $total) {
            if ($users->has($id)) {
                $ranking[] = [
                    'username' => $users->get($id)->username,
                    'total' => $total,
                ];
            }
        }

        usort($ranking, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        return array_slice($ranking, 0, 5);
    }

    private function topItems(string $category): array
    {
        [$itemColumn, $productTable] = match ($category) {
            'makanan' => ['id_makanan', 'makanans'],
            'alat' => ['id_alat', 'alats'],
            default => throw new \InvalidArgumentException('Kategori item tidak dikenal.'),
        };

        return $this->reportableOrders()
            ->join('detail_items as order_item', 'order_item.id_pesanan', '=', 'pesanans.id_pesanan')
            ->leftJoin(
                $productTable.' as product',
                'product.'.$itemColumn,
                '=',
                'order_item.'.$itemColumn
            )
            ->whereNotNull('order_item.'.$itemColumn)
            ->selectRaw('COALESCE(product.nama, order_item.nama_item) as nama')
            ->selectRaw("COALESCE(product.satuan, 'unit') as satuan")
            ->selectRaw('SUM(order_item.jumlah) as jumlah')
            ->groupBy(
                'order_item.'.$itemColumn,
                'product.nama',
                'product.satuan',
                'order_item.nama_item'
            )
            ->orderByDesc('jumlah')
            ->orderBy('nama')
            ->limit(5)
            ->get()
            ->map(fn (object $item): array => [
                'nama' => (string) $item->nama,
                'jumlah' => (int) $item->jumlah,
                'satuan' => (string) $item->satuan,
            ])
            ->all();
    }

    private function kategoriPenjualan(float $pendapatanBooking): array
    {
        $itemQuery = $this->reportableOrders()
            ->join('detail_items', 'detail_items.id_pesanan', '=', 'pesanans.id_pesanan');
        $makanan = (float) (clone $itemQuery)
            ->whereNotNull('detail_items.id_makanan')
            ->sum('detail_items.subtotal');
        $alat = (float) (clone $itemQuery)
            ->whereNotNull('detail_items.id_alat')
            ->sum('detail_items.subtotal');

        return [
            ['label' => 'Booking Lapangan', 'jumlah' => $pendapatanBooking, 'warna' => '#f98a2e'],
            ['label' => 'Pemesanan Konsumsi', 'jumlah' => $makanan, 'warna' => '#3b82f6'],
            ['label' => 'Penyewaan Alat', 'jumlah' => $alat, 'warna' => '#22a06b'],
        ];
    }

    private function grafikPenjualan(string $periode, Collection $lapangans): array
    {
        $rentang = $this->rentangGrafik($periode);
        $awal = $rentang[0]['awal'];
        $akhir = $rentang[count($rentang) - 1]['akhir'];
        $bookingBucket = $this->bucketExpression($periode, 'booking.tgl_main');
        $bookingTotals = $this->paidBookings()
            ->whereBetween('booking.tgl_main', [$awal->toDateString(), $akhir->toDateString()])
            ->select('booking.id_lapangan')
            ->selectRaw("{$bookingBucket} as bucket")
            ->selectRaw('SUM(booking.total_bayar) as total')
            ->groupBy('booking.id_lapangan')
            ->groupByRaw($bookingBucket)
            ->get();
        $totalPerSeries = [];

        foreach ($bookingTotals as $row) {
            $totalPerSeries[(string) $row->id_lapangan][(string) $row->bucket] = (float) $row->total;
        }

        foreach (['makanan' => 'id_makanan', 'alat' => 'id_alat'] as $category => $itemColumn) {
            $orderBucket = $this->bucketExpression($periode, 'pesanans.created_at');
            $orderTotals = $this->reportableOrders()
                ->join('detail_items as order_item', 'order_item.id_pesanan', '=', 'pesanans.id_pesanan')
                ->whereNotNull('order_item.'.$itemColumn)
                ->whereBetween(
                    'pesanans.created_at',
                    [$awal->toDateTimeString(), $akhir->toDateTimeString()]
                )
                ->selectRaw("{$orderBucket} as bucket")
                ->selectRaw('SUM(order_item.subtotal) as total')
                ->groupByRaw($orderBucket)
                ->get();

            foreach ($orderTotals as $row) {
                $totalPerSeries[$category][(string) $row->bucket] = (float) $row->total;
            }
        }

        $series = $lapangans->values()->map(
            function (Lapangan $lapangan, int $index): array {
                return [
                    'id' => (string) $lapangan->id_lapangan,
                    'nama' => $lapangan->nama_lapangan ?: 'Lapangan '.$lapangan->id_lapangan,
                    'warna' => self::CHART_COLORS[$index % count(self::CHART_COLORS)],
                ];
            }
        )->all();
        $series[] = [
            'id' => 'makanan',
            'nama' => 'Pemesanan Makanan',
            'warna' => self::PRODUCT_CHART_COLORS[0],
        ];
        $series[] = [
            'id' => 'alat',
            'nama' => 'Penyewaan Alat',
            'warna' => self::PRODUCT_CHART_COLORS[1],
        ];
        $dataPeriode = array_map(
            function (array $titik) use ($totalPerSeries, $series): array {
                return [
                    'label' => $titik['label'],
                    'values' => array_map(
                        fn (array $item): float => $totalPerSeries[$item['id']][$titik['key']] ?? 0.0,
                        $series
                    ),
                ];
            },
            $rentang
        );

        return [
            'periods' => $dataPeriode,
            'series' => $series,
        ];
    }

    private function bucketExpression(string $periode, string $column): string
    {
        $sqlite = DB::connection()->getDriverName() === 'sqlite';

        return match ($periode) {
            'hari' => "DATE({$column})",
            'bulan' => $sqlite
                ? "strftime('%Y-%m', {$column})"
                : "DATE_FORMAT({$column}, '%Y-%m')",
            'tahun' => $sqlite
                ? "strftime('%Y', {$column})"
                : "YEAR({$column})",
        };
    }

    private function rentangGrafik(string $periode): array
    {
        $rentang = [];
        $hari = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $sekarang = now();

        if ($periode === 'hari') {
            for ($offset = 6; $offset >= 0; $offset--) {
                $tanggal = $sekarang->copy()->subDays($offset);
                $rentang[] = [
                    'key' => $tanggal->toDateString(),
                    'label' => $hari[$tanggal->dayOfWeek].' '.$tanggal->day,
                    'awal' => $tanggal->copy()->startOfDay(),
                    'akhir' => $tanggal->copy()->endOfDay(),
                ];
            }
        } elseif ($periode === 'bulan') {
            for ($offset = 11; $offset >= 0; $offset--) {
                $tanggal = $sekarang->copy()->startOfMonth()->subMonths($offset);
                $rentang[] = [
                    'key' => $tanggal->format('Y-m'),
                    'label' => $bulan[$tanggal->month - 1].' '.$tanggal->year,
                    'awal' => $tanggal->copy()->startOfMonth(),
                    'akhir' => $tanggal->copy()->endOfMonth(),
                ];
            }
        } else {
            for ($offset = 4; $offset >= 0; $offset--) {
                $tanggal = $sekarang->copy()->startOfYear()->subYears($offset);
                $rentang[] = [
                    'key' => $tanggal->format('Y'),
                    'label' => $tanggal->format('Y'),
                    'awal' => $tanggal->copy()->startOfYear(),
                    'akhir' => $tanggal->copy()->endOfYear(),
                ];
            }
        }

        return $rentang;
    }
}
