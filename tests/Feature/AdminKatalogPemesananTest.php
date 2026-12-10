<?php

namespace Tests\Feature;

use App\Models\Alat;
use App\Models\Makanan;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminKatalogPemesananTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'Admin',
            'password' => 'password',
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_manage_food_and_equipment_catalogs(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.katalog.index', 'makanan'))
            ->assertOk()
            ->assertSee('Pemesanan Makanan')
            ->assertSee(route('admin.pemesanan.dashboard'))
            ->assertDontSee('makanans');

        $this->post(route('admin.pemesanan.katalog.store', 'makanan'), [
            'nama' => 'Air Mineral',
            'deskripsi' => 'Air minum botol.',
            'harga_sewa' => 5000,
            'stok' => 10,
            'satuan' => 'botol',
            'aktif' => 1,
        ])->assertRedirect(route('admin.pemesanan.katalog.index', 'makanan'));

        $makanan = Makanan::where('nama', 'Air Mineral')->firstOrFail();
        $this->assertDatabaseHas('makanans', [
            'id_makanan' => $makanan->getKey(),
            'stok' => 10,
            'aktif' => 1,
        ]);

        $this->patch(route('admin.pemesanan.katalog.stock', ['makanan', $makanan->getKey()]), [
            'aksi' => 'kurangi',
            'jumlah' => 3,
        ])->assertRedirect(route('admin.pemesanan.katalog.index', 'makanan'));
        $this->assertDatabaseHas('makanans', ['id_makanan' => $makanan->getKey(), 'stok' => 7]);

        $this->from(route('admin.pemesanan.katalog.index', 'makanan'))
            ->patch(route('admin.pemesanan.katalog.stock', ['makanan', $makanan->getKey()]), [
                'aksi' => 'kurangi',
                'jumlah' => 8,
            ])
            ->assertRedirect(route('admin.pemesanan.katalog.index', 'makanan'))
            ->assertSessionHasErrors('jumlah');
        $this->assertDatabaseHas('makanans', ['id_makanan' => $makanan->getKey(), 'stok' => 7]);

        $this->patch(route('admin.pemesanan.katalog.update', ['makanan', $makanan->getKey()]), [
            'nama' => 'Air Mineral Dingin',
            'deskripsi' => 'Botol dingin.',
            'harga_sewa' => 6000,
            'stok' => 7,
            'satuan' => 'botol',
            'aktif' => 1,
        ])->assertRedirect(route('admin.pemesanan.katalog.index', 'makanan'));
        $this->assertDatabaseHas('makanans', [
            'id_makanan' => $makanan->getKey(),
            'nama' => 'Air Mineral Dingin',
            'harga_sewa' => 6000,
        ]);

        $this->delete(route('admin.pemesanan.katalog.destroy', ['makanan', $makanan->getKey()]))
            ->assertRedirect(route('admin.pemesanan.katalog.index', 'makanan'));
        $this->assertDatabaseMissing('makanans', ['id_makanan' => $makanan->getKey()]);

        $this->post(route('admin.pemesanan.katalog.store', 'alat'), [
            'nama' => 'Raket',
            'harga_sewa' => 10000,
            'stok' => 4,
            'satuan' => 'sesi',
            'aktif' => 1,
        ])->assertRedirect(route('admin.pemesanan.katalog.index', 'alat'));
        $this->assertDatabaseHas('alats', ['nama' => 'Raket', 'stok' => 4]);
        $alat = Alat::where('nama', 'Raket')->firstOrFail();
        $this->assertInstanceOf(Alat::class, $alat);

        $this->patch(route('admin.pemesanan.katalog.stock', ['alat', $alat->getKey()]), [
            'aksi' => 'kurangi',
            'jumlah' => 1,
        ])->assertRedirect(route('admin.pemesanan.katalog.index', 'alat'));
        $this->assertDatabaseHas('alats', ['id_alat' => $alat->getKey(), 'stok' => 3]);

        $this->patch(route('admin.pemesanan.katalog.update', ['alat', $alat->getKey()]), [
            'nama' => 'Raket Badminton',
            'harga_sewa' => 12000,
            'stok' => 3,
            'satuan' => 'sesi',
            'aktif' => 1,
        ])->assertRedirect(route('admin.pemesanan.katalog.index', 'alat'));
        $this->assertDatabaseHas('alats', ['id_alat' => $alat->getKey(), 'nama' => 'Raket Badminton']);

        $this->delete(route('admin.pemesanan.katalog.destroy', ['alat', $alat->getKey()]))
            ->assertRedirect(route('admin.pemesanan.katalog.index', 'alat'));
        $this->assertDatabaseMissing('alats', ['id_alat' => $alat->getKey()]);
    }

    public function test_alat_page_displays_the_saved_catalog_image(): void
    {
        Alat::create([
            'nama' => 'Raket Bergambar',
            'deskripsi' => 'Raket untuk tes gambar',
            'harga_sewa' => 15000,
            'stok' => 5,
            'satuan' => 'sesi',
            'gambar' => 'uploads/katalog/alat/raket-test.jpg',
            'aktif' => true,
        ]);

        $this->actingAs($this->admin)
            ->get(route('alat.create'))
            ->assertOk()
            ->assertSee('Gambar Raket Bergambar')
            ->assertSee(asset('uploads/katalog/alat/raket-test.jpg'), false);
    }

    public function test_catalog_pages_show_orders_for_only_their_own_category(): void
    {
        $customer = User::create([
            'username' => 'Pelanggan',
            'password' => 'password',
            'role' => 'user',
        ]);
        $alat = Alat::create([
            'nama' => 'Raket User',
            'harga_sewa' => 12000,
            'stok' => 4,
            'satuan' => 'sesi',
            'aktif' => true,
        ]);
        $makanan = Makanan::create([
            'nama' => 'Minuman User',
            'harga_sewa' => 5000,
            'stok' => 8,
            'satuan' => 'sesi',
            'aktif' => true,
        ]);

        $alatOrderId = $this->createItemOrder($customer, $alat->getKey(), null, 'Raket User');
        DB::table('detail_items')->insert([
            'id_pesanan' => $alatOrderId,
            'id_alat' => null,
            'id_makanan' => $makanan->getKey(),
            'nama_item' => 'Minuman User',
            'jumlah' => 1,
            'harga_satuan' => 5000,
            'subtotal' => 5000,
        ]);
        Schema::create('pembayaran', function (Blueprint $table): void {
            $table->string('id_pembayaran')->primary();
            $table->string('status_pembayaran')->nullable();
            $table->string('bukti_transfer')->nullable();
        });
        DB::table('pembayaran')->insert([
            'id_pembayaran' => 'payment-1',
            'status_pembayaran' => 'Pending',
            'bukti_transfer' => 'receipt.jpg',
        ]);
        DB::table('detail_items')
            ->where('id_pesanan', $alatOrderId)
            ->whereNotNull('id_alat')
            ->update(['id_pembayaran' => 'payment-1']);

        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.katalog.index', 'alat'))
            ->assertOk()
            ->assertViewIs('admin.alat.index')
            ->assertSee('Daftar Pesanan Alat')
            ->assertSee('Raket User')
            ->assertSee('catalog-delete-form')
            ->assertDontSee('Item yang sudah memiliki riwayat pesanan harus dinonaktifkan, bukan dihapus.')
            ->assertSee('admin-catalog-page', false)
            ->assertSee('catalog-file-dropzone')
            ->assertSee('value="sesi"', false)
            ->assertDontSee('Kelola katalog, harga, dan stok alat.')
            ->assertDontSee('Data akan tersimpan di tabel')
            ->assertSee('Lihat bukti')
            ->assertDontSee('Minuman User');

        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.katalog.index', 'makanan'))
            ->assertOk()
            ->assertViewIs('admin.konsumsi.index')
            ->assertSee('Daftar Pesanan Makanan')
            ->assertSee('catalog-delete-form')
            ->assertDontSee('Item yang sudah memiliki riwayat pesanan harus dinonaktifkan, bukan dihapus.')
            ->assertSee('admin-catalog-page', false)
            ->assertSee('admin-food-page', false)
            ->assertSee('Minuman User')
            ->assertSee('value="porsi"', false)
            ->assertSee('8 porsi')
            ->assertSee('catalog-file-dropzone')
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertDontSee('Kelola katalog, harga, dan stok makanan.')
            ->assertDontSee('Data akan tersimpan di tabel')
            ->assertDontSee('Raket User');

        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.katalog.index', 'alat'))
            ->assertOk()
            ->assertDontSee('admin-food-page');
    }

    public function test_admin_can_upload_an_item_image(): void
    {
        $response = $this->actingAs($this->admin)->post(
            route('admin.pemesanan.katalog.store', 'makanan'),
            [
                'nama' => 'Nasi Goreng',
                'harga_sewa' => 15000,
                'stok' => 5,
                'satuan' => 'porsi',
                'aktif' => 1,
                'gambar' => UploadedFile::fake()->createWithContent(
                    'nasi-goreng.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=')
                ),
            ]
        )->assertRedirect(route('admin.pemesanan.katalog.index', 'makanan'));

        $gambar = Makanan::where('nama', 'Nasi Goreng')->value('gambar');
        $this->assertNotEmpty($gambar);
        $this->assertFileExists(public_path($gambar));
        $response->assertSessionHas('sukses');

        File::delete(public_path($gambar));
        $directory = dirname(public_path($gambar));
        if (is_dir($directory) && count(File::files($directory)) === 0) {
            rmdir($directory);
        }
    }

    public function test_admin_cannot_delete_an_item_with_order_history(): void
    {
        $makanan = Makanan::create([
            'nama' => 'Teh Botol',
            'harga_sewa' => 5000,
            'stok' => 8,
            'satuan' => 'botol',
            'aktif' => true,
        ]);
        $idPesanan = DB::table('pesanans')->insertGetId([
            'id_user' => $this->admin->getKey(),
            'status' => 'menunggu',
            'status_pembayaran' => 'pending',
            'subtotal' => 5000,
            'total' => 5000,
        ], 'id_pesanan');
        DB::table('detail_items')->insert([
            'id_pesanan' => $idPesanan,
            'id_alat' => null,
            'id_makanan' => $makanan->getKey(),
            'nama_item' => 'Teh Botol',
            'jumlah' => 1,
            'harga_satuan' => 5000,
            'subtotal' => 5000,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.pemesanan.katalog.destroy', ['makanan', $makanan->getKey()]))
            ->assertRedirect(route('admin.pemesanan.katalog.index', 'makanan'))
            ->assertSessionHas('galat');

        $this->assertDatabaseHas('makanans', ['id_makanan' => $makanan->getKey()]);
    }

    public function test_user_orders_continue_to_decrease_the_admin_managed_stock(): void
    {
        $user = User::create([
            'username' => 'Pelanggan',
            'password' => 'password',
            'role' => 'user',
        ]);
        $makanan = Makanan::create([
            'nama' => 'Jus Jeruk',
            'harga_sewa' => 8000,
            'stok' => 5,
            'satuan' => 'gelas',
            'aktif' => true,
        ]);

        $this->actingAs($user)
            ->get(route('makanan.create', ['id_makanan' => $makanan->getKey(), 'jumlah' => 2]))
            ->assertRedirect(route('makanan.create'));

        $this->post(route('makanan.confirm'))
            ->assertRedirect(route('makanan.create'));

        $this->assertDatabaseHas('makanans', [
            'id_makanan' => $makanan->getKey(),
            'stok' => 3,
        ]);
        $this->assertDatabaseHas('detail_items', [
            'id_makanan' => $makanan->getKey(),
            'jumlah' => 2,
        ]);
        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.katalog.index', 'makanan'))
            ->assertOk()
            ->assertSee('Jus Jeruk');

        $alat = Alat::create([
            'nama' => 'Raket Pesanan',
            'harga_sewa' => 12000,
            'stok' => 4,
            'satuan' => 'sesi',
            'aktif' => true,
        ]);
        $this->get(route('alat.create'))
            ->assertOk()
            ->assertSee('Raket Pesanan');
        $this->post(route('alat.add'), [
            'id_alat' => $alat->getKey(),
            'jumlah' => 1,
        ])->assertRedirect(route('alat.create'));
        $this->post(route('alat.confirm'))
            ->assertRedirect(route('alat.create'));

        $this->assertDatabaseHas('alats', [
            'id_alat' => $alat->getKey(),
            'stok' => 3,
        ]);
        $this->actingAs($this->admin)
            ->get(route('admin.pemesanan.katalog.index', 'alat'))
            ->assertOk()
            ->assertSee('Raket Pesanan');
    }

    private function createItemOrder(User $customer, ?int $alatId, ?int $makananId, string $itemName): int
    {
        $total = $alatId ? 12000 : 5000;
        $orderId = DB::table('pesanans')->insertGetId([
            'id_user' => $customer->getKey(),
            'status' => 'menunggu',
            'status_pembayaran' => 'pending',
            'subtotal' => $total,
            'total' => $total,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_pesanan');

        DB::table('detail_items')->insert([
            'id_pesanan' => $orderId,
            'id_alat' => $alatId,
            'id_makanan' => $makananId,
            'nama_item' => $itemName,
            'jumlah' => 1,
            'harga_satuan' => $total,
            'subtotal' => $total,
        ]);

        return $orderId;
    }
}
