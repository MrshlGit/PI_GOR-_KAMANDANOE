<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ManajemenAkunController;
use App\Http\Controllers\Admin\LapanganController;
use App\Http\Controllers\Admin\LaporanKeuanganController;
use App\Http\Controllers\Admin\KatalogController;
use App\Http\Controllers\Admin\RingkasanController;
use App\Http\Controllers\Admin\PemesananController;
use App\Http\Controllers\Admin\ManajemenTurnamenController as AdminTurnamenController;
use App\Http\Controllers\User\BookingController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\LoginController;
use App\Http\Controllers\User\RegisterController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PilihBookingController;
use App\Http\Controllers\User\AlatController;
use App\Http\Controllers\User\MakananController;
use App\Http\Controllers\User\NotificationController;
use App\Http\Controllers\User\LayananInformasiController;
use App\Http\Controllers\User\TurnamenController;
use App\Http\Controllers\User\ProfilController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\User\LupaPasswordController;

// Pembayaran
use App\Http\Controllers\User\MenungguVerifikasiController;
use App\Http\Controllers\User\RiwayatPembayaranController;
use App\Http\Controllers\User\RingkasanTagihanController;
use App\Http\Controllers\User\DaftarTagihanController; // <-- Tambahkan \User di sini

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/lupa-password', [LupaPasswordController::class, 'form'])->name('password.request');
Route::post('/lupa-password', [LupaPasswordController::class, 'kirim'])->middleware('throttle:5,1')->name('password.email');
Route::get('/reset-password/{token}', [LupaPasswordController::class, 'resetForm'])->name('password.reset');
Route::post('/reset-password', [LupaPasswordController::class, 'reset'])->name('password.update');
Route::view('/ketentuan', 'ketentuan_view')->name('ketentuan');

Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

Route::get('/register', fn() => view('register_view'))->name('register');
Route::post('/register', [RegisterController::class, 'register'])->name('register.submit');

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/grafik', [AdminDashboardController::class, 'grafik'])->name('grafik');

        Route::resource('akun', ManajemenAkunController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('lapangan', LapanganController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::patch('/lapangan/pemesanan/{booking}/status', [LapanganController::class, 'updateBookingStatus'])
            ->name('lapangan.booking-status');
        Route::get('/pemesanan/dashboard', [RingkasanController::class, 'index'])
            ->name('pemesanan.dashboard');
        Route::get('/pemesanan', [PemesananController::class, 'index'])->name('pemesanan.index');
        Route::post('/pemesanan', [PemesananController::class, 'store'])->name('pemesanan.store');
        Route::patch('/pemesanan/{booking}/status', [PemesananController::class, 'updateStatus'])
            ->name('pemesanan.status');
        Route::patch('/pemesanan/pesanan/{pesanan}/status', [PemesananController::class, 'updateItemOrderStatus'])
            ->name('pemesanan.order-status');
        Route::patch('/pemesanan/pembayaran/{pembayaran}/verifikasi', [PemesananController::class, 'verifyItemPayment'])
            ->name('pemesanan.order-payment');
        Route::get('/pemesanan/katalog/{kategori}', [KatalogController::class, 'index'])
            ->whereIn('kategori', ['makanan', 'alat'])
            ->name('pemesanan.katalog.index');
        Route::post('/pemesanan/katalog/{kategori}', [KatalogController::class, 'store'])
            ->whereIn('kategori', ['makanan', 'alat'])
            ->name('pemesanan.katalog.store');
        Route::patch('/pemesanan/katalog/{kategori}/{id}', [KatalogController::class, 'update'])
            ->whereIn('kategori', ['makanan', 'alat'])
            ->name('pemesanan.katalog.update');
        Route::patch('/pemesanan/katalog/{kategori}/{id}/stok', [KatalogController::class, 'updateStock'])
            ->whereIn('kategori', ['makanan', 'alat'])
            ->name('pemesanan.katalog.stock');
        Route::delete('/pemesanan/katalog/{kategori}/{id}', [KatalogController::class, 'destroy'])
            ->whereIn('kategori', ['makanan', 'alat'])
            ->name('pemesanan.katalog.destroy');
        Route::get('/saran-kritik', [AdminDashboardController::class, 'saranKritik'])
            ->name('saran-kritik.index');
        Route::get('/turnamen', [AdminTurnamenController::class, 'index'])->name('turnamen.index');
        Route::post('/turnamen', [AdminTurnamenController::class, 'store'])->name('turnamen.store');
        Route::patch('/turnamen/{id}/status', [AdminTurnamenController::class, 'updateStatus'])
            ->name('turnamen.status');
        Route::get('/laporan-keuangan', [LaporanKeuanganController::class, 'index'])
            ->name('laporan-keuangan.index');
        Route::get('/laporan-keuangan/bukti/{pembayaran}', [LaporanKeuanganController::class, 'buktiPembayaran'])
            ->name('laporan-keuangan.bukti');

    });

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/notifikasi/{notification}', [NotificationController::class, 'show'])
        ->name('notifications.show');

    Route::get('/layanan', [LayananInformasiController::class, 'index'])->name('layanan.index');
    Route::post('/layanan/saran', [LayananInformasiController::class, 'kirimSaran'])->name('layanan.saran');
    // Route::get('/booking', [BookingController::class, 'create'])
    //     ->name('booking.create');

    // Route::post('/booking', [BookingController::class, 'store'])
    //     ->name('booking.store');

    // ===== BAGIAN DAFTAR TAGIHAN / TRANSAKSI =====
    Route::get('/transaksi', [DaftarTagihanController::class, 'index'])
        ->name('tagihan.index');
    Route::get('/turnamen', [TurnamenController::class, 'index'])->name('turnamen.index');
    Route::post('/turnamen/booking-lapangan', [TurnamenController::class, 'mulaiBookingLapangan'])
        ->name('turnamen.booking-start');
    Route::post('/turnamen', [TurnamenController::class, 'store'])->name('turnamen.store');
    Route::post('/turnamen/{id}/daftar', [TurnamenController::class, 'daftar'])->name('turnamen.daftar');
    Route::delete('/turnamen/{id}/daftar', [TurnamenController::class, 'batalDaftar'])->name('turnamen.batal');
    Route::delete('/turnamen/{id}', [TurnamenController::class, 'destroy'])->name('turnamen.destroy');
    Route::get('/profil', [ProfilController::class, 'show'])->name('profil');
});

Route::get('/bookingLapangan', [pilihBookingController::class, 'create1'])
    ->name('lapangan_view');

Route::get('/bookingAlat', [AlatController::class, 'ambil'])
    ->name('alat_view');

Route::get('/bookingMakanan', [pilihBookingController::class, 'create3'])
    ->name('makanan_view');



Route::post('/pilih-booking', [pilihBookingController::class, 'store'])
    ->name('booking.pilih.store');

Route::get('/pilih-booking', [pilihBookingController::class, 'create'])
    ->name('pilihBook_view');



Route::get('/booking-lapangan', [BookingController::class, 'create'])
    ->name('booking.create');

Route::get('/booking-lapangan2', [BookingController::class, 'create2'])
    ->name('booking.create2');

Route::post('/booking-lapangan', [BookingController::class, 'store'])
    ->name('booking.store');

Route::post('/booking-lapangan2', [BookingController::class, 'store2'])
    ->name('booking.store2');

Route::get('/booking-alat', [AlatController::class, 'ambil'])
    ->name('alat.create');

Route::post('/booking-alat', [AlatController::class, 'ambil'])
    ->name('alat.add');

Route::post('/booking-alat/konfirmasi', [AlatController::class, 'konfirmasi'])
    ->name('alat.confirm');

Route::get('/booking-makanan', [MakananController::class, 'ambil'])
    ->name('makanan.create');
Route::post('/booking-makanan/konfirmasi', [MakananController::class, 'konfirmasi'])
    ->name('makanan.confirm');


// Ringkasan Pembayaran / Tagihan
Route::get('/pembayaran', [RingkasanTagihanController::class, 'index'])->name('pembayaran.index');
Route::get('/pembayaran', [RingkasanTagihanController::class, 'index'])->name('pembayaran.index');
Route::post('/pembayaran', [RingkasanTagihanController::class, 'store'])->name('pembayaran.store');

Route::middleware('auth')->group(function () {
    Route::get('/pembayaran/menunggu/{id}', [MenungguVerifikasiController::class, 'index'])
    ->name('pembayaran.menunggu');

Route::get('/pembayaran/menunggu/{id}/status', [MenungguVerifikasiController::class, 'status'])
    ->name('pembayaran.menunggu.status');

Route::get('/layanan-informasi/{id?}', [MenungguVerifikasiController::class, 'layananInformasi'])
    ->name('layanan.informasi');
});
