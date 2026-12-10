<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Pemesanan extends Model
{
    protected $table = 'pesanans';

    protected $primaryKey = 'id_pesanan';

    public static function countForCategory(string $category): int
    {
        $itemColumn = self::itemColumn($category);

        return DB::table('pesanans as order_header')
            ->whereExists(function ($items) use ($itemColumn): void {
                $items->selectRaw('1')
                    ->from('detail_items as order_item')
                    ->whereColumn('order_item.id_pesanan', 'order_header.id_pesanan')
                    ->whereNotNull("order_item.{$itemColumn}");
            })
            ->count();
    }

    public static function paginateForCategory(
        string $category,
        string $pageName = 'page'
    ): LengthAwarePaginator {
        $itemColumn = self::itemColumn($category);

        return DB::table('pesanans as order_header')
            ->leftJoin('user as customer', 'customer.id', '=', 'order_header.id_user')
            ->whereExists(function ($items) use ($itemColumn): void {
                $items->selectRaw('1')
                    ->from('detail_items as order_item')
                    ->whereColumn('order_item.id_pesanan', 'order_header.id_pesanan')
                    ->whereNotNull("order_item.{$itemColumn}");
            })
            ->select([
                'order_header.id_pesanan',
                'order_header.id_user',
                'order_header.status',
                'order_header.status_pembayaran',
                'order_header.total',
                'order_header.created_at',
                'customer.username as nama_pemesan',
            ])
            ->orderByDesc('order_header.created_at')
            ->orderByDesc('order_header.id_pesanan')
            ->paginate(10, ['*'], $pageName)
            ->withQueryString();
    }

    public static function detailsFor(
        LengthAwarePaginator $orders,
        string $category
    ): Collection {
        if ($orders->isEmpty()) {
            return collect();
        }

        $itemColumn = self::itemColumn($category);
        $select = [
            'order_item.id_pesanan',
            'order_item.id_alat',
            'order_item.id_makanan',
            'order_item.nama_item',
            'order_item.jumlah',
            'order_item.subtotal',
        ];

        if (Schema::hasColumn('detail_items', 'id_pembayaran')) {
            $select[] = 'order_item.id_pembayaran';
        } else {
            $select[] = DB::raw('NULL as id_pembayaran');
        }

        $hasPaymentTable = Schema::hasTable('pembayaran')
            && Schema::hasColumn('detail_items', 'id_pembayaran');
        $select[] = DB::raw('NULL as payment_status');
        $select[] = DB::raw('NULL as bukti_transfer');

        $details = DB::table('detail_items as order_item')
            ->whereIn('order_item.id_pesanan', $orders->pluck('id_pesanan'))
            ->whereNotNull("order_item.{$itemColumn}")
            ->select($select)
            ->get();

        if ($hasPaymentTable && $details->isNotEmpty()) {
            $paymentIds = $details->pluck('id_pembayaran')->filter()->unique()->values();
            $payments = DB::table('pembayaran')
                ->whereIn('id_pembayaran', $paymentIds)
                ->get(['id_pembayaran', 'status_pembayaran', 'bukti_transfer'])
                ->keyBy('id_pembayaran');

            foreach ($details as $detail) {
                $payment = $payments->get($detail->id_pembayaran);
                $detail->payment_status = $payment ? $payment->status_pembayaran : null;
                $detail->bukti_transfer = $payment ? $payment->bukti_transfer : null;
            }
        }

        return $details->groupBy('id_pesanan');
    }

    public static function confirmEquipmentOrder(int $orderId): int
    {
        return DB::transaction(function () use ($orderId): int {
            $order = DB::table('pesanans')
                ->where('id_pesanan', $orderId)
                ->lockForUpdate()
                ->first();

            if (
                ! $order
                || strtolower((string) $order->status) !== 'menunggu'
                || ! DB::table('detail_items')
                    ->where('id_pesanan', $orderId)
                    ->whereNotNull('id_alat')
                    ->exists()
            ) {
                return 0;
            }

            return DB::table('pesanans')
                ->where('id_pesanan', $orderId)
                ->whereRaw('LOWER(status) = ?', ['menunggu'])
                ->update([
                    'status' => 'dikonfirmasi',
                    'updated_at' => now(),
                ]);
        });
    }

    public static function hasFoodPayment(string $paymentId): bool
    {
        return Schema::hasTable('detail_items')
            && Schema::hasColumn('detail_items', 'id_pembayaran')
            && DB::table('detail_items')
                ->where('id_pembayaran', $paymentId)
                ->whereNotNull('id_makanan')
                ->exists();
    }

    private static function itemColumn(string $category): string
    {
        return match ($category) {
            'alat' => 'id_alat',
            'makanan' => 'id_makanan',
            default => abort(404),
        };
    }
}
