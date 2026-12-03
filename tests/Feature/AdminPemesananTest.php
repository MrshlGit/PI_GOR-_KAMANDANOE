<?php

namespace Tests\Feature;

use App\Models\Admin\Booking;
use App\Models\Admin\Lapangan;
use App\Models\User\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminPemesananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('lapangan', function (Blueprint $table) {
            $table->string('id_lapangan', 11)->primary();
            $table->string('tipe_lantai', 100)->nullable();
            $table->decimal('harga_per_jam', 12, 2)->nullable();
            $table->string('status_lapangan', 100)->nullable();
            $table->string('nama_lapangan', 20)->nullable();
            $table->unsignedTinyInteger('kapasitas')->default(4);
        });

        Schema::create('booking', function (Blueprint $table) {
            $table->string('id_booking', 20)->primary();
            $table->unsignedInteger('id_user');
            $table->string('id_lapangan', 11);
            $table->string('nama_pemesan', 100)->nullable();
            $table->string('no_hp_pemesan', 20)->nullable();
            $table->date('tgl_main');
            $table->time('jam_mulai');
            $table->unsignedTinyInteger('durasi')->default(1);
            $table->string('status_booking', 20);
            $table->decimal('total_bayar', 10, 2);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('detail_item_booking', function (Blueprint $table) {
            $table->string('id_detail', 36)->primary();
            $table->string('id_booking', 20);
            $table->decimal('subtotal', 10, 2);
            $table->string('id_produk')->nullable();
            $table->unsignedInteger('kuantitas');
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->string('id_pembayaran', 36)->primary();
            $table->date('tgl_bayar');
            $table->string('id_detail_item_booking', 36);
            $table->string('metode_bayar');
            $table->string('status_pembayaran');
            $table->string('bukti_transfer')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        $this->admin = User::create([
            'username' => 'Admin',
            'password' => 'password',
            'role' => 'admin',
        ]);

        Lapangan::create([
            'id_lapangan' => '1',
            'nama_lapangan' => 'Lapangan A',
            'tipe_lantai' => 'Vinyl',
            'harga_per_jam' => 50000,
            'kapasitas' => 4,
            'status_lapangan' => 'Aktif',
        ]);
    }

    public function test_admin_can_view_bookings_and_filter_by_status(): void
    {
        Booking::create([
            'id_booking' => 'BOOKING-1',
            'id_user' => $this->admin->id,
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '09:00:00',
            'durasi' => 1,
            'status_booking' => 'menunggu',
            'total_bayar' => 50000,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.index', ['status' => 'menunggu']))
            ->assertOk()
            ->assertSee('Manajemen Pemesanan')
            ->assertSee('BOOKING-1')
            ->assertSee('Konfirmasi')
            ->assertSeeInOrder([
                'KODE',
                'PEMESAN',
                'LAPANGAN',
                'JADWAL',
                'TOTAL',
                'STATUS',
                'BUKTI BAYAR',
                'AKSI',
            ]);
    }

    public function test_booking_stats_show_total_pending_today_and_financial_summary(): void
    {
        $customer = User::create([
            'username' => 'Pelanggan',
            'password' => 'password',
            'role' => 'user',
        ]);

        Booking::create([
            'id_booking' => 'BOOKING-PAID',
            'id_user' => $customer->id,
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '09:00:00',
            'durasi' => 1,
            'status_booking' => 'lunas',
            'total_bayar' => 50000,
        ]);
        Booking::create([
            'id_booking' => 'BOOKING-CANCELLED',
            'id_user' => $customer->id,
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '10:00:00',
            'durasi' => 1,
            'status_booking' => 'batal',
            'total_bayar' => 50000,
        ]);
        Booking::create([
            'id_booking' => 'BOOKING-WAITING',
            'id_user' => $customer->id,
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '11:00:00',
            'durasi' => 1,
            'status_booking' => 'menunggu',
            'total_bayar' => 50000,
        ]);
        DB::table('pesanans')->insert([
            'id_user' => $customer->id,
            'status' => 'selesai',
            'status_pembayaran' => 'Lunas',
            'subtotal' => 25000,
            'total' => 25000,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'Input Pemesanan Offline',
                'Total Booking',
                'Menunggu',
                'Hari Ini',
                'Pendapatan',
                'Semua Pemesanan',
            ]);

        $response->assertViewHas('statistik', fn (array $statistik): bool =>
            $statistik['total'] === 3
            && $statistik['menunggu'] === 1
            && $statistik['hari_ini'] === 3
            && (float) $statistik['jumlahPendapatan'] === 75000.0
            && $statistik['jumlahTransaksi'] === 2
            && $statistik['jumlahPelanggan'] === 1
        );
    }

    public function test_admin_can_create_offline_booking_and_cannot_double_book(): void
    {
        $payload = [
            'nama_pemesan' => 'Pelanggan Loket',
            'no_hp_pemesan' => '08123456789',
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '09:00',
            'durasi' => 2,
        ];

        $this->actingAs($this->admin)
            ->post(route('admin.pemesanan.store'), $payload)
            ->assertRedirect(route('admin.pemesanan.index'));

        $this->assertDatabaseHas('booking', [
            'nama_pemesan' => 'Pelanggan Loket',
            'no_hp_pemesan' => '08123456789',
            'durasi' => 2,
            'status_booking' => 'dikonfirmasi',
            'total_bayar' => 100000,
        ]);

        $this->actingAs($this->admin)
            ->from(route('admin.pemesanan.index'))
            ->post(route('admin.pemesanan.store'), [...$payload, 'jam_mulai' => '10:00'])
            ->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseCount('booking', 1);
    }

    public function test_admin_can_confirm_a_pending_booking(): void
    {
        $booking = Booking::create([
            'id_booking' => 'BOOKING-2',
            'id_user' => $this->admin->id,
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '09:00:00',
            'durasi' => 1,
            'status_booking' => 'menunggu',
            'total_bayar' => 50000,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.pemesanan.status', $booking), ['status_booking' => 'dikonfirmasi'])
            ->assertRedirect(route('admin.pemesanan.index'));

        $this->assertDatabaseHas('booking', [
            'id_booking' => 'BOOKING-2',
            'status_booking' => 'dikonfirmasi',
        ]);
    }

    public function test_admin_can_verify_payment_for_booking_waiting_verification(): void
    {
        $olderBooking = Booking::create([
            'id_booking' => 'BOOKING-OLDER',
            'id_user' => $this->admin->getKey(),
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '09:00:00',
            'durasi' => 1,
            'status_booking' => 'dikonfirmasi',
            'total_bayar' => 50000,
        ]);
        $sameTimeBooking = Booking::create([
            'id_booking' => 'BOOKING-TIED',
            'id_user' => $this->admin->getKey(),
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '09:00:00',
            'durasi' => 1,
            'status_booking' => 'dikonfirmasi',
            'total_bayar' => 50000,
        ]);
        $booking = Booking::create([
            'id_booking' => 'BOOKING-VERIFY',
            'id_user' => $this->admin->getKey(),
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '09:00:00',
            'durasi' => 1,
            'status_booking' => 'menunggu_verifikasi',
            'total_bayar' => 50000,
        ]);

        $proofDirectory = public_path('uploads/bukti_pembayaran');
        $createdDirectory = false;
        if (! is_dir($proofDirectory)) {
            $createdDirectory = mkdir($proofDirectory, 0777, true);
            $this->assertTrue($createdDirectory);
        }

        $proofFilename = 'test-'.bin2hex(random_bytes(8)).'.jpg';
        $proofPath = $proofDirectory.DIRECTORY_SEPARATOR.$proofFilename;
        $paymentCreatedAt = now()->toDateTimeString();

        try {
            $this->assertNotFalse(file_put_contents($proofPath, 'payment proof test fixture'));

            DB::table('detail_item_booking')->insert([
                'id_detail' => 'DETAIL-TIED',
                'id_booking' => $sameTimeBooking->getKey(),
                'subtotal' => 50000,
                'id_produk' => null,
                'kuantitas' => 1,
            ]);
            DB::table('detail_item_booking')->insert([
                'id_detail' => 'DETAIL-OLDER',
                'id_booking' => $olderBooking->getKey(),
                'subtotal' => 50000,
                'id_produk' => null,
                'kuantitas' => 1,
            ]);
            DB::table('detail_item_booking')->insert([
                'id_detail' => 'DETAIL-VERIFY',
                'id_booking' => $booking->getKey(),
                'subtotal' => 50000,
                'id_produk' => null,
                'kuantitas' => 1,
            ]);
            DB::table('pembayaran')->insert([
                'id_pembayaran' => 'PAYMENT-OLDER',
                'tgl_bayar' => today()->toDateString(),
                'id_detail_item_booking' => 'DETAIL-OLDER',
                'metode_bayar' => 'QRIS / Transfer Bank',
                'status_pembayaran' => 'Terverifikasi',
                'bukti_transfer' => $proofFilename,
                'created_at' => now()->subMinutes(5)->toDateTimeString(),
            ]);
            DB::table('pembayaran')->insert([
                'id_pembayaran' => 'PAYMENT-TIED',
                'tgl_bayar' => today()->toDateString(),
                'id_detail_item_booking' => 'DETAIL-TIED',
                'metode_bayar' => 'QRIS / Transfer Bank',
                'status_pembayaran' => 'Terverifikasi',
                'bukti_transfer' => $proofFilename,
                'created_at' => $paymentCreatedAt,
            ]);
            DB::table('pembayaran')->insert([
                'id_pembayaran' => 'PAYMENT-VERIFY',
                'tgl_bayar' => today()->toDateString(),
                'id_detail_item_booking' => 'DETAIL-VERIFY',
                'metode_bayar' => 'QRIS / Transfer Bank',
                'status_pembayaran' => 'Pending',
                'bukti_transfer' => $proofFilename,
                'created_at' => $paymentCreatedAt,
            ]);

            $this->actingAs($this->admin)
                ->get(route('admin.pemesanan.index'))
                ->assertOk()
                ->assertSeeInOrder(['BOOKING-VERIFY', 'BOOKING-TIED', 'BOOKING-OLDER'])
                ->assertSee('Menunggu Verifikasi')
                ->assertSee('Verifikasi');

            $this->actingAs($this->admin)
                ->get(route('admin.pemesanan.index', ['status' => 'menunggu_verifikasi']))
                ->assertOk()
                ->assertSee('BOOKING-VERIFY')
                ->assertDontSee('BOOKING-OLDER');

            $this->actingAs($this->admin)
                ->patch(route('admin.pemesanan.status', $booking), [
                    'status_booking' => 'dikonfirmasi',
                ])
                ->assertRedirect(route('admin.pemesanan.index'))
                ->assertSessionHas('sukses', 'Pembayaran berhasil diverifikasi.');

            $this->assertDatabaseHas('pembayaran', [
                'id_pembayaran' => 'PAYMENT-VERIFY',
                'status_pembayaran' => 'Terverifikasi',
            ]);
            $this->assertDatabaseHas('booking', [
                'id_booking' => 'BOOKING-VERIFY',
                'status_booking' => 'dikonfirmasi',
            ]);
        } finally {
            if (is_file($proofPath)) {
                unlink($proofPath);
            }

            if ($createdDirectory && array_diff(scandir($proofDirectory), ['.', '..']) === []) {
                rmdir($proofDirectory);
            }
        }
    }
}
