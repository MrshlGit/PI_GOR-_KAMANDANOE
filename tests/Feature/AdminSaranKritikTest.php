<?php

namespace Tests\Feature;

use App\Models\SaranKritik;
use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSaranKritikTest extends TestCase
{
    use RefreshDatabase;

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

        $html = view('admin.dashboard', [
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
            ->assertOk()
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
            ->get(route('admin.saran-kritik.index'))
            ->assertOk()
            ->assertSee('Saran & Kritik')
            ->assertSee('page=2');

        $this->assertCount(10, $response->viewData('saranKritik'));
    }
}
