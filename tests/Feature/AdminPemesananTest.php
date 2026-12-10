<?php

namespace Tests\Feature;

use App\Models\Admin\Booking;
use App\Models\Admin\Lapangan;
use App\Models\Alat;
use App\Models\Makanan;
use App\Models\User\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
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
            ->assertSee('Sewa Alat')
            ->assertSee('Pemesanan Makanan')
            ->assertSee(route('admin.pemesanan.dashboard'))
            ->assertSee(route('admin.pemesanan.index', ['tab' => 'alat']))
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

    public function test_pemesanan_dashboard_summarizes_and_links_all_three_categories(): void
    {
        $customer = User::create([
            'username' => 'Pelanggan',
            'password' => 'password',
            'role' => 'user',
        ]);
        Booking::create([
            'id_booking' => 'BOOKING-1',
            'id_user' => $customer->id,
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '09:00:00',
            'durasi' => 1,
            'status_booking' => 'menunggu',
            'total_bayar' => 50000,
        ]);
        $alat = Alat::create([
            'nama' => 'Raket',
            'harga_sewa' => 10000,
            'stok' => 2,
            'satuan' => 'sesi',
            'aktif' => true,
        ]);
        $makanan = Makanan::create([
            'nama' => 'Air Mineral',
            'harga_sewa' => 5000,
            'stok' => 4,
            'satuan' => 'botol',
            'aktif' => true,
        ]);
        $this->createItemOrder($customer, $alat->getKey(), null, 'Raket');
        $this->createItemOrder($customer, null, $makanan->getKey(), 'Air Mineral');

        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.dashboard'))
            ->assertOk()
            ->assertViewIs('admin.ringkasan.index')
            ->assertSee('Ringkasan seluruh pemesanan lapangan, konsumsi, dan alat.')
            ->assertSee('Pemesanan Lapangan')
            ->assertSee('Pemesanan Konsumsi')
            ->assertSee('Persewaan Alat')
            ->assertSee(route('admin.lapangan.index'), false)
            ->assertSee(route('admin.pemesanan.katalog.index', 'makanan'), false)
            ->assertSee(route('admin.pemesanan.katalog.index', 'alat'), false);
    }

    public function test_booking_page_no_longer_renders_the_four_statistic_cards(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.index'))
            ->assertOk()
            ->assertSee('Input Pemesanan Offline')
            ->assertSee('Semua Pemesanan')
            ->assertDontSee('booking-stats');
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

    public function test_offline_booking_created_from_lapangan_returns_to_that_page(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.pemesanan.store'), [
                'redirect_to_lapangan' => 1,
                'nama_pemesan' => 'Pelanggan Lapangan',
                'no_hp_pemesan' => '08123456789',
                'id_lapangan' => '1',
                'tgl_main' => today()->addDay()->toDateString(),
                'jam_mulai' => '09:00',
                'durasi' => 1,
            ])
            ->assertRedirect(route('admin.lapangan.index'));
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

    public function test_admin_sees_equipment_and_food_orders_in_separate_logs_and_confirms_equipment(): void
    {
        $customer = User::create([
            'username' => 'Pelanggan',
            'password' => 'password',
            'role' => 'user',
        ]);
        $alat = Alat::create([
            'nama' => 'Raket Pesanan',
            'harga_sewa' => 12000,
            'stok' => 4,
            'satuan' => 'sesi',
            'aktif' => true,
        ]);
        $makanan = Makanan::create([
            'nama' => 'Makanan Pesanan',
            'harga_sewa' => 8000,
            'stok' => 5,
            'satuan' => 'porsi',
            'aktif' => true,
        ]);

        $alatOrderId = $this->createItemOrder($customer, $alat->getKey(), null, 'Raket Pesanan');
        $makananOrderId = $this->createItemOrder($customer, null, $makanan->getKey(), 'Makanan Pesanan');

        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.index', ['tab' => 'alat']))
            ->assertOk()
            ->assertSee('Raket Pesanan')
            ->assertDontSee('Makanan Pesanan')
            ->assertSee('Konfirmasi');

        $this->actingAs($this->admin)
            ->patch(route('admin.pemesanan.order-status', $alatOrderId), ['status' => 'dikonfirmasi'])
            ->assertRedirect(route('admin.pemesanan.index', ['tab' => 'alat']));

        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => $alatOrderId,
            'status' => 'dikonfirmasi',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.index', ['tab' => 'makanan']))
            ->assertOk()
            ->assertSee('Makanan Pesanan')
            ->assertDontSee('Raket Pesanan');

        $this->assertDatabaseHas('pesanans', [
            'id_pesanan' => $makananOrderId,
            'status' => 'menunggu',
        ]);
    }

    public function test_food_order_is_auto_confirmed_only_after_payment_verification(): void
    {
        $customer = User::create([
            'username' => 'Pelanggan Makanan',
            'password' => 'password',
            'role' => 'user',
        ]);
        $makanan = Makanan::create([
            'nama' => 'Nasi Pesanan',
            'harga_sewa' => 15000,
            'stok' => 5,
            'satuan' => 'porsi',
            'aktif' => true,
        ]);
        Booking::create([
            'id_booking' => 'BOOKING-FOOD-PAYMENT',
            'id_user' => $customer->getKey(),
            'id_lapangan' => '1',
            'tgl_main' => today()->toDateString(),
            'jam_mulai' => '09:00:00',
            'durasi' => 1,
            'status_booking' => 'menunggu',
            'total_bayar' => 50000,
        ]);
        $orderId = $this->createItemOrder($customer, null, $makanan->getKey(), 'Nasi Pesanan');

        $proofDirectory = public_path('uploads/bukti_pembayaran');
        $createdDirectory = false;
        if (! is_dir($proofDirectory)) {
            $createdDirectory = mkdir($proofDirectory, 0777, true);
            $this->assertTrue($createdDirectory);
        }

        try {
            $this->actingAs($customer)
                ->post(route('pembayaran.store'), [
                    'bukti_bayar' => UploadedFile::fake()->createWithContent(
                        'bukti-makanan.png',
                        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=')
                    ),
                ])
                ->assertRedirect('/pembayaran');

            $payment = DB::table('pembayaran')->first();
            $this->assertNotNull($payment);
            $this->assertDatabaseHas('detail_items', [
                'id_pesanan' => $orderId,
                'id_pembayaran' => $payment->id_pembayaran,
            ]);
            $this->assertDatabaseHas('pesanans', [
                'id_pesanan' => $orderId,
                'status' => 'menunggu',
                'status_pembayaran' => 'pending',
            ]);

            $proofPath = public_path('uploads/bukti_pembayaran/'.$payment->bukti_transfer);
            $this->assertFileExists($proofPath);

            $this->actingAs($this->admin)
                ->patch(route('admin.pemesanan.order-payment', $payment->id_pembayaran))
                ->assertRedirect(route('admin.pemesanan.index', ['tab' => 'makanan']))
                ->assertSessionHas('sukses');

            $this->assertDatabaseHas('pesanans', [
                'id_pesanan' => $orderId,
                'status' => 'dikonfirmasi',
                'status_pembayaran' => 'Terverifikasi',
            ]);

            File::delete($proofPath);
        } finally {
            if (isset($proofPath) && is_file($proofPath)) {
                File::delete($proofPath);
            }

            if ($createdDirectory && array_diff(scandir($proofDirectory), ['.', '..']) === []) {
                rmdir($proofDirectory);
            }
        }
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

    private function createItemOrder(User $customer, ?int $alatId, ?int $makananId, string $name): int
    {
        $orderId = DB::table('pesanans')->insertGetId([
            'id_user' => $customer->getKey(),
            'status' => 'menunggu',
            'status_pembayaran' => 'pending',
            'subtotal' => 12000,
            'total' => 12000,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pesanan');

        DB::table('detail_items')->insert([
            'id_pesanan' => $orderId,
            'id_alat' => $alatId,
            'id_makanan' => $makananId,
            'nama_item' => $name,
            'jumlah' => 1,
            'harga_satuan' => 12000,
            'subtotal' => 12000,
        ]);

        return $orderId;
    }
}
