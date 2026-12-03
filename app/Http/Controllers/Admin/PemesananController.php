<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingFilterRequest;
use App\Http\Requests\Admin\StoreOfflineBookingRequest;
use App\Http\Requests\Admin\UpdateBookingStatusRequest;
use App\Models\Admin\Booking;
use App\Models\Admin\Lapangan;
use App\Services\Admin\BookingManagementService;
use App\Services\Admin\BookingPaymentProofService;
use App\Services\Admin\FinanceReportService;
use App\Services\BookingPaymentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PemesananController extends Controller
{
    public function index(
        BookingFilterRequest $request,
        BookingPaymentProofService $paymentProofs,
        FinanceReportService $financeReports
    ): View {
        $filter = $request->validated();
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

        $statistik = [
            'total' => Booking::count(),
            'menunggu' => Booking::query()
                ->whereIn(DB::raw('LOWER(status_booking)'), ['menunggu', 'menunggu_verifikasi'])
                ->count(),
            'hari_ini' => Booking::query()
                ->whereDate('tgl_main', today())
                ->count(),
        ] + $financeReports->summary();

        $statusList = Booking::STATUS;
        array_splice($statusList, 1, 0, ['menunggu_verifikasi']);

        return view('admin.pemesanan.index', [
            'bookings' => $bookings,
            'lapangans' => Lapangan::orderBy('nama_lapangan')->get(),
            'filter' => $filter,
            'statistik' => $statistik,
            'statusList' => $statusList,
        ]);
    }

    public function store(
        StoreOfflineBookingRequest $request,
        BookingManagementService $bookingManagement
    ): RedirectResponse {
        $bookingManagement->createOffline($request->validated(), $request->user());

        return redirect()->route('admin.pemesanan.index')
            ->with('sukses', 'Pemesanan offline berhasil dicatat.');
    }

    public function updateStatus(
        UpdateBookingStatusRequest $request,
        Booking $booking,
        BookingPaymentVerificationService $paymentVerification
    ): RedirectResponse {
        $data = $request->validated();
        $routeParameters = $request->only(['q', 'status', 'tanggal', 'id_lapangan']);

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
}
