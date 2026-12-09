<?php

namespace Tests\Feature;

use App\Models\SaranKritik;
use App\Models\User\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminSaranKritikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('lapangan')) {
            Schema::create('lapangan', function (Blueprint $table): void {
                $table->string('id_lapangan', 11)->primary();
                $table->string('nama_lapangan', 100)->nullable();
            });
        }

        if (! Schema::hasTable('booking')) {
            Schema::create('booking', function (Blueprint $table): void {
                $table->string('id_booking', 20)->primary();
                $table->unsignedInteger('id_user')->nullable();
                $table->string('id_lapangan', 11)->nullable();
                $table->string('nama_pemesan', 100)->nullable();
                $table->date('tgl_main');
                $table->time('jam_mulai');
                $table->unsignedTinyInteger('durasi')->default(1);
                $table->string('status_booking', 20);
                $table->decimal('total_bayar', 10, 2);
            });
        }
    }

    public function test_dashboard_shows_feedback_and_removes_its_sidebar_item(): void
    {
        $admin = User::create([
            'username' => 'Admin',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $saran = SaranKritik::create([
            'id_user' => $admin->id,
            'nama' => 'Pemain Lapangan',
            'isi' => 'Mohon tambah tempat duduk di area tunggu.',
        ]);
        $this->actingAs($admin);

        $html = view('admin.dashboard.index', [
            'statistik' => [
                'total_pengguna' => 1,
                'turnamen_aktif' => 0,
                'pendapatan_bulan_ini' => 0,
                'pemesanan_baru' => 0,
            ],
            'booking' => collect(),
            'lapangan' => collect(),
            'grafik' => ['data' => []],
            'saranKritik' => collect([$saran->load('user:id,username')]),
            'jumlahSaranKritik' => 1,
            'tampilkanSemuaSaranKritik' => false,
        ])->render();

        $this->assertStringContainsString('Saran &amp; Kritik Terbaru', $html);
        $this->assertStringContainsString('Pemain Lapangan', $html);
        $this->assertStringContainsString('Mohon tambah tempat duduk di area tunggu.', $html);
        $this->assertStringContainsString(route('admin.saran-kritik.index'), $html);
        $this->assertStringNotContainsString('Cari aktivitas, pengguna...', $html);
        $this->assertStringNotContainsString('data-admin-section="saran-kritik"', $html);
        $this->assertStringNotContainsString('masukan diterima', $html);
        $this->assertStringNotContainsString('Masukan terbaru dari pengguna GOR Kamandanoe.', $html);
    }

    public function test_user_feedback_is_saved_and_visible_to_admin(): void
    {
        $user = User::create([
            'username' => 'Pemain',
            'password' => 'password',
            'role' => 'user',
        ]);
        $admin = User::create([
            'username' => 'Admin',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->actingAs($user)
            ->post(route('layanan.saran'), [
                'nama' => 'Pemain Lapangan',
                'isi' => 'Mohon tambah tempat duduk di area tunggu.',
            ])
            ->assertRedirect(route('layanan.index').'#saran');

        $this->assertDatabaseHas('saran_kritik', [
            'id_user' => $user->id,
            'nama' => 'Pemain Lapangan',
            'isi' => 'Mohon tambah tempat duduk di area tunggu.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.saran-kritik.index'))
            ->assertRedirect(route('admin.dashboard', ['section' => 'saran-kritik']));

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['section' => 'saran-kritik']))
            ->assertOk()
            ->assertViewIs('admin.dashboard.index')
            ->assertSee('Saran & Kritik')
            ->assertSee('Kembali ke Dashboard')
            ->assertSee(route('admin.dashboard'))
            ->assertSee('Pemain Lapangan')
            ->assertSee('Pemain')
            ->assertSee('Mohon tambah tempat duduk di area tunggu.')
            ->assertDontSee('Masukan yang dikirim pengguna untuk meningkatkan layanan.')
            ->assertDontSee('Baca masukan pelanggan untuk membantu meningkatkan layanan GOR.');
    }

    public function test_all_feedback_page_shows_ten_items_and_next_page(): void
    {
        $admin = User::create([
            'username' => 'Admin',
            'password' => 'password',
            'role' => 'admin',
        ]);

        foreach (range(1, 11) as $number) {
            SaranKritik::create([
                'id_user' => $admin->id,
                'nama' => 'Pemain '.$number,
                'isi' => 'Masukan '.$number,
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.dashboard', ['section' => 'saran-kritik']))
            ->assertOk()
            ->assertViewIs('admin.dashboard.index')
            ->assertSee('Semua Saran & Kritik')
            ->assertSee('page=2');

        $this->assertCount(10, $response->viewData('saranKritik'));
    }
}
