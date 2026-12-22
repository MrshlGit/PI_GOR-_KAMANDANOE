<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingFilterRequest;
use App\Http\Requests\Admin\ScheduleFilterRequest;
use App\Http\Requests\Admin\StoreLapanganRequest;
use App\Http\Requests\Admin\UpdateLapanganRequest;
use App\Http\Requests\Admin\UpdateScheduleBookingStatusRequest;
use App\Models\Admin\Booking;
use App\Models\Admin\Lapangan;
use App\Services\Admin\BookingManagementService;
use App\Services\Admin\BookingPaymentProofService;
use App\Services\BookingPaymentVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class LapanganController extends Controller
{
    public function index(
        ScheduleFilterRequest $request,
        BookingFilterRequest $bookingFilter,
        BookingPaymentProofService $paymentProofs
    ): View {
        $tanggal = $request->validated()['tanggal'] ?? today()->toDateString();
        $filter = $bookingFilter->validated();
        unset($filter['tab']);

        $lapangans = Lapangan::orderBy('id_lapangan')->get();
        $bookingQuery = Booking::daftarAdmin($filter);
        if (Schema::hasColumn('booking', 'created_at')) {
            $bookingQuery->orderByDesc('booking.created_at');
        } else {
            $bookingQuery->orderByDesc('tgl_main')->orderByDesc('jam_mulai');
        }
        $bookings = $bookingQuery
            ->orderByDesc('id_booking')
            ->paginate(10)
            ->withQueryString();
        $paymentProofs->attachTo($bookings);

        $statusList = Booking::STATUS;
        array_splice($statusList, 1, 0, ['menunggu_verifikasi']);

        $jam = range(8, 22);
        $jadwal = Lapangan::jadwalUntukTanggal($tanggal, $jam);
        $slotRows = [];

        foreach ($lapangans as $lapangan) {
            $slotRows[$lapangan->getKey()] = $this->susunBarisJadwal(
                $jadwal[$lapangan->getKey()] ?? [],
                $jam
            );
        }

        return view('admin.lapangan.index', compact(
            'tanggal',
            'jam',
            'jadwal',
            'slotRows',
            'lapangans',
            'bookings',
            'filter',
            'statusList'
        ));
    }

    private function susunBarisJadwal(array $jadwalLapangan, array $jam): array
    {
        $cells = [];

        foreach ($jam as $hour) {
            $bookings = $jadwalLapangan[$hour] ?? [];
            $pending = null;

            foreach ($bookings as $booking) {
                if (strtolower((string) $booking->status_booking) === 'menunggu') {
                    $pending = $booking;
                    break;
                }
            }

            $booking = $pending ?? ($bookings[0] ?? null);
            $status = $pending ? 'pending' : ($booking ? 'booked' : 'available');
            $namaPemesan = $booking
                ? ($booking->nama_pemesan ?: ($booking->user?->username ?? 'User #'.$booking->id_user))
                : '';
            $pesan = match ($status) {
                'pending' => 'Sedang dibooking oleh',
                'booked' => 'Lapangan ini sedang dibooking oleh',
                default => 'Lapangan ini belum dipesan.',
            };

            $cells[] = compact('hour', 'booking', 'status', 'namaPemesan', 'pesan');
        }

        $rows = [];
        for ($index = 0, $count = count($cells); $index < $count;) {
            $cell = $cells[$index];
            $span = 1;

            while (
                $cell['booking']
                && isset($cells[$index + $span])
                && $cells[$index + $span]['booking']
                && $cells[$index + $span]['booking']->getKey() === $cell['booking']->getKey()
                && $cells[$index + $span]['status'] === $cell['status']
            ) {
                $span++;
            }

            $cell['span'] = $span;
            $cell['jamSlot'] = sprintf('%02d:00 - %02d:00', $cell['hour'], $cell['hour'] + $span);
            $rows[] = $cell;
            $index += $span;
        }

        return $rows;
    }

    public function updateBookingStatus(
        UpdateScheduleBookingStatusRequest $request,
        Booking $booking,
        BookingPaymentVerificationService $paymentVerification,
        BookingManagementService $bookingManagement
    ): RedirectResponse {
        $data = $request->validated();

        $verifiedCount = $paymentVerification->verifyPendingPaymentForConfirmation(
            (string) $booking->getKey(),
            $data['status_booking']
        );
        if ($verifiedCount !== null) {
            if ($verifiedCount === 0) {
                return redirect()->route('admin.lapangan.index', ['tanggal' => $data['tanggal']])
                    ->with('galat', 'Bukti pembayaran tidak tersedia atau pemesanan sudah diproses.');
            }

            return redirect()->route('admin.lapangan.index', ['tanggal' => $data['tanggal']])
                ->with('sukses', $verifiedCount === 1
                    ? 'Pembayaran berhasil diverifikasi.'
                    : "Pembayaran untuk {$verifiedCount} pemesanan berhasil diverifikasi.");
        }

        $updated = $bookingManagement->updatePendingStatus($booking, $data['status_booking']);

        if (! $updated) {
            return redirect()->route('admin.lapangan.index', ['tanggal' => $data['tanggal']])
                ->with('galat', 'Pemesanan ini sudah diproses sebelumnya.');
        }

        $pesan = $data['status_booking'] === 'dikonfirmasi'
            ? 'Pemesanan berhasil dikonfirmasi.'
            : 'Pemesanan berhasil ditolak.';

        return redirect()->route('admin.lapangan.index', ['tanggal' => $data['tanggal']])
            ->with('sukses', $pesan);
    }

    public function store(StoreLapanganRequest $request): RedirectResponse
    {
        Lapangan::create($request->validated());

        return redirect()->route('admin.lapangan.index')
            ->with('sukses', 'Lapangan berhasil ditambahkan.');
    }

    public function update(UpdateLapanganRequest $request, Lapangan $lapangan): RedirectResponse
    {
        $lapangan->update($request->validated());

        return redirect()->route('admin.lapangan.index')
            ->with('sukses', 'Konfigurasi lapangan berhasil diperbarui.');
    }

    public function destroy(Lapangan $lapangan): RedirectResponse
    {
        if (Booking::where('id_lapangan', $lapangan->getKey())->exists()) {
            return redirect()->route('admin.lapangan.index')
                ->with('galat', 'Lapangan tidak dapat dihapus karena memiliki riwayat pemesanan. 
                Nonaktifkan lapangan jika tidak digunakan lagi.');
        }

        $lapangan->delete();

        return redirect()->route('admin.lapangan.index')
            ->with('sukses', 'Lapangan berhasil dihapus.');
    }
}
