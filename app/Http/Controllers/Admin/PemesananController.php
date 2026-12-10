<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingFilterRequest;
use App\Http\Requests\Admin\StoreOfflineBookingRequest;
use App\Http\Requests\Admin\UpdateBookingStatusRequest;
use App\Models\Admin\Booking;
use App\Models\Admin\Lapangan;
use App\Models\Admin\Pemesanan;
use App\Models\Admin\Turnamen;
use App\Services\Admin\BookingManagementService;
use App\Services\Admin\BookingPaymentProofService;
use App\Services\BookingPaymentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PemesananController extends Controller
{
    public function index(
        BookingFilterRequest $request,
        BookingPaymentProofService $paymentProofs
    ): View {
        $filter = $request->validated();
        $tab = $filter['tab'] ?? 'lapangan';
        unset($filter['tab']);

        if ($tab === 'lapangan') {
            $bookingQuery = Booking::daftarAdmin($filter);

            if (
                Schema::hasColumn('booking', 'created_at')
                && Schema::hasTable('pembayaran')
                && Schema::hasTable('detail_item_booking')
                && Schema::hasColumn('pembayaran', 'created_at')
            ) {
                $latestPayment = DB::table('pembayaran as payment')
                    ->join(
                        'detail_item_booking as booking_detail',
                        'booking_detail.id_detail',
                        '=',
                        'payment.id_detail_item_booking'
                    )
                    ->whereColumn('booking_detail.id_booking', 'booking.id_booking')
                    ->selectRaw('MAX(payment.created_at)');
                $hasPendingPayment = DB::table('pembayaran as payment')
                    ->join(
                        'detail_item_booking as booking_detail',
                        'booking_detail.id_detail',
                        '=',
                        'payment.id_detail_item_booking'
                    )
                    ->whereColumn('booking_detail.id_booking', 'booking.id_booking')
                    ->whereRaw('LOWER(payment.status_pembayaran) = ?', ['pending'])
                    ->selectRaw('1')
                    ->limit(1);

                $bookingQuery
                    ->select('booking.*')
                    ->selectSub($latestPayment, 'latest_payment_at')
                    ->selectSub($hasPendingPayment, 'has_pending_payment')
                    ->orderByRaw('COALESCE(latest_payment_at, booking.created_at) DESC')
                    ->orderByDesc('has_pending_payment')
                    ->orderByDesc('booking.id_booking');
            } elseif (Schema::hasColumn('booking', 'created_at')) {
                $bookingQuery
                    ->orderByDesc('booking.created_at')
                    ->orderByDesc('booking.id_booking');
            } else {
                $bookingQuery
                    ->orderByDesc('tgl_main')
                    ->orderByDesc('jam_mulai')
                    ->orderByDesc('id_booking');
            }

            $bookings = $bookingQuery->paginate(10)->withQueryString();
            $paymentProofs->attachTo($bookings);
        } else {
            $bookings = Booking::query()->whereRaw('1 = 0')->paginate(10)->withQueryString();
        }
        $turnamen = null;
        $orders = null;
        $orderItems = collect();

        if ($tab === 'turnamen') {
            $turnamen = Turnamen::query()
                ->with('penyelenggara:id,username')
                ->whereHas('penyelenggara', fn ($user) => $user->where('role', 'user'))
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [Turnamen::STATUS_PENDING])
                ->orderByDesc('id_turnamen')
                ->paginate(10)
                ->withQueryString();
        } elseif (in_array($tab, ['alat', 'makanan'], true)) {
            $orders = Pemesanan::paginateForCategory($tab);
            $orderItems = Pemesanan::detailsFor($orders, $tab);
        }

        $statusList = Booking::STATUS;
        array_splice($statusList, 1, 0, ['menunggu_verifikasi']);

        return view('admin.pemesanan.index', [
            'bookings' => $bookings,
            'lapangans' => $tab === 'lapangan' ? Lapangan::orderBy('nama_lapangan')->get() : collect(),
            'filter' => $filter,
            'tab' => $tab,
            'tabCounts' => [
                'lapangan' => Booking::count(),
                'turnamen' => Turnamen::where('status', Turnamen::STATUS_PENDING)
                    ->whereHas('penyelenggara', fn ($user) => $user->where('role', 'user'))
                    ->count(),
                'alat' => Pemesanan::countForCategory('alat'),
                'makanan' => Pemesanan::countForCategory('makanan'),
            ],
            'turnamen' => $turnamen,
            'orders' => $orders,
            'orderItems' => $orderItems,
            'statusList' => $statusList,
        ]);
    }

    public function store(
        StoreOfflineBookingRequest $request,
        BookingManagementService $bookingManagement
    ): RedirectResponse {
        $bookingManagement->createOffline($request->validated(), $request->user());

        return redirect()->route(
            $request->boolean('redirect_to_lapangan')
                ? 'admin.lapangan.index'
                : 'admin.pemesanan.index'
        )
            ->with('sukses', 'Pemesanan offline berhasil dicatat.');
    }

    public function updateStatus(
        UpdateBookingStatusRequest $request,
        Booking $booking,
        BookingPaymentVerificationService $paymentVerification
    ): RedirectResponse {
        $data = $request->validated();
        $routeParameters = $request->only(['q', 'status', 'tanggal', 'id_lapangan', 'tab']);

        $requiresPaymentVerification = strtolower((string) $booking->getAttribute('status_booking')) === 'menunggu_verifikasi'
            && $data['status_booking'] === 'dikonfirmasi';

        $verifiedCount = $requiresPaymentVerification
            ? $paymentVerification->verifyForBooking((string) $booking->getKey())
            : $paymentVerification->verifyPendingPaymentForConfirmation(
                (string) $booking->getKey(),
                $data['status_booking']
            );

        if ($requiresPaymentVerification && $verifiedCount === 0) {
            return redirect()->route('admin.pemesanan.index', $routeParameters)
                ->with('galat', 'Bukti pembayaran tidak tersedia atau pemesanan sudah diproses.');
        }

        if ($verifiedCount !== null) {
            if ($verifiedCount === 0) {
                return redirect()->route('admin.pemesanan.index', $routeParameters)
                    ->with('galat', 'Bukti pembayaran tidak tersedia atau pemesanan sudah diproses.');
            }

            return redirect()->route('admin.pemesanan.index', $routeParameters)
                ->with('sukses', $verifiedCount === 1
                    ? 'Pembayaran berhasil diverifikasi.'
                    : "Pembayaran untuk {$verifiedCount} pemesanan berhasil diverifikasi.");
        }

        $booking->update($data);

        return redirect()->route('admin.pemesanan.index', $routeParameters)
            ->with('sukses', 'Status pemesanan berhasil diperbarui.');
    }

    public function updateItemOrderStatus(Request $request, int $pesanan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['dikonfirmasi'])],
            'kembali_ke_katalog' => ['nullable', Rule::in(['alat', 'makanan'])],
        ]);

        $updated = Pemesanan::confirmEquipmentOrder($pesanan);

        if ($updated === 0) {
            if ($data['kembali_ke_katalog'] ?? null) {
                return redirect()->route('admin.pemesanan.katalog.index', $data['kembali_ke_katalog'])
                    ->with('galat', 'Pesanan alat tidak ditemukan atau sudah diproses.');
            }

            return redirect()->route('admin.pemesanan.index', ['tab' => 'alat'])
                ->with('galat', 'Pesanan alat tidak ditemukan atau sudah diproses.');
        }

        if ($data['kembali_ke_katalog'] ?? null) {
            return redirect()->route('admin.pemesanan.katalog.index', $data['kembali_ke_katalog'])
                ->with('sukses', 'Pesanan alat berhasil dikonfirmasi.');
        }

        return redirect()->route('admin.pemesanan.index', ['tab' => 'alat'])
            ->with('sukses', 'Pesanan alat berhasil dikonfirmasi.');
    }

    public function verifyItemPayment(
        Request $request,
        string $pembayaran,
        BookingPaymentVerificationService $paymentVerification
    ): RedirectResponse {
        $data = $request->validate([
            'kembali_ke_katalog' => ['nullable', Rule::in(['alat', 'makanan'])],
        ]);
        if (! Pemesanan::hasFoodPayment($pembayaran)) {
            abort(404);
        }

        $verifiedCount = $paymentVerification->verifyPayment($pembayaran);

        if ($verifiedCount === 0) {
            if ($data['kembali_ke_katalog'] ?? null) {
                return redirect()->route('admin.pemesanan.katalog.index', $data['kembali_ke_katalog'])
                    ->with('galat', 'Bukti pembayaran tidak tersedia atau sudah diproses.');
            }

            return redirect()->route('admin.pemesanan.index', ['tab' => 'makanan'])
                ->with('galat', 'Bukti pembayaran tidak tersedia atau sudah diproses.');
        }

        if ($data['kembali_ke_katalog'] ?? null) {
            return redirect()->route('admin.pemesanan.katalog.index', $data['kembali_ke_katalog'])
                ->with('sukses', 'Pembayaran berhasil diverifikasi dan pesanan makanan dikonfirmasi.');
        }

        return redirect()->route('admin.pemesanan.index', ['tab' => 'makanan'])
            ->with('sukses', 'Pembayaran berhasil diverifikasi dan pesanan makanan dikonfirmasi.');
    }

}
