<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\KelasSeeder;
use Database\Seeders\PortalDemoDataSeeder;
use Database\Seeders\SiswaSeeder;
use Database\Seeders\TahunAjaranSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalDemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_can_be_run_repeatedly_without_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('units', 12);
        $this->assertDatabaseCount('kelas', 2);
        $this->assertDatabaseCount('siswas', 2);
        $this->assertDatabaseCount('stafs', 5);
        $this->assertDatabaseCount('tahun_ajarans', 1);
        $this->assertDatabaseCount('pelanggarans', 1);
        $this->assertDatabaseCount('tagihans', 2);
    }

    public function test_demo_data_seeder_populates_portal_tables_idempotently(): void
    {
        $this->seed([
            KelasSeeder::class,
            SiswaSeeder::class,
            UserSeeder::class,
            TahunAjaranSeeder::class,
        ]);

        $this->seed(PortalDemoDataSeeder::class);
        $this->seed(PortalDemoDataSeeder::class);

        $this->assertDatabaseCount('laporan_observasis', 1);
        $this->assertDatabaseCount('pelanggarans', 1);
        $this->assertDatabaseCount('surat_panggilans', 1);
        $this->assertDatabaseCount('laporan_perkembangans', 2);
        $this->assertDatabaseCount('prestasi_siswas', 2);
        $this->assertDatabaseCount('tagihans', 2);
        $this->assertDatabaseCount('pembayarans', 1);
        $this->assertDatabaseCount('wawancara_yayasans', 1);
    }

    public function test_tata_usaha_can_load_seeded_tagihan_data(): void
    {
        $this->seed([
            KelasSeeder::class,
            SiswaSeeder::class,
            UserSeeder::class,
            TahunAjaranSeeder::class,
        ]);
        $this->seed(PortalDemoDataSeeder::class);

        $yayasan = User::query()->where('username', 'yayasan')->firstOrFail();

        $this->actingAs($yayasan)
            ->get(route('tu.tagihan'))
            ->assertOk()
            ->assertJsonFragment([
                'nama_tagihan' => 'SPP November 2026',
                'nominal_formatted' => 'Rp 450.000',
            ]);
    }

    public function test_each_portal_can_load_its_seeded_data(): void
    {
        $this->seed([
            KelasSeeder::class,
            SiswaSeeder::class,
            UserSeeder::class,
            TahunAjaranSeeder::class,
        ]);
        $this->seed(PortalDemoDataSeeder::class);

        $this->actingAs(User::query()->where('username', 'admin')->firstOrFail())
            ->get(route('admin.dashboard'))
            ->assertOk();

        $guru = User::query()->where('username', 'guru_walikelas')->firstOrFail();
        $this->actingAs($guru)->get(route('guru.siswa'))->assertOk();
        $this->actingAs($guru)->get(route('guru.pelanggaran'))->assertOk();
        $this->actingAs($guru)->get(route('guru.surat-panggilan'))->assertOk();
        $this->actingAs($guru)->get(route('guru.laporan-perkembangan'))->assertOk();
        $this->actingAs($guru)->get(route('guru.prestasi'))->assertOk();

        $yayasan = User::query()->where('username', 'yayasan')->firstOrFail();
        $this->actingAs($yayasan)->get(route('tu.tagihan'))->assertOk();
        $this->actingAs($yayasan)->get(route('tu.pembayaran'))->assertOk();
        $this->actingAs($yayasan)->get(route('tu.wawancara'))->assertOk();

        $wali = User::query()->where('username', 'wali_fauzi')->firstOrFail();
        $this->actingAs($wali)->get(route('wali.tagihan'))->assertOk();
        $this->actingAs($wali)->get(route('wali.laporan-perkembangan'))->assertOk();
    }

    public function test_portal_pages_render_seeded_and_sample_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $guru = User::query()->where('username', 'guru_walikelas')->firstOrFail();
        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('profile.jpeg')
            ->assertSee('X RPL 1');
        $this->get(route('guru.profil-pengguna'))->assertOk()->assertSee('profile.jpeg');
        $this->get(route('guru.jadwal-mengajar'))->assertOk()->assertSee('Bahasa Indonesia');
        $this->get(route('guru.input-nilai'))->assertOk()->assertSee('Ahmad Fauzi');
        $this->get(route('guru.penilaian-sikap'))->assertOk()->assertSee('Gotong Royong');
        $this->get(route('guru.riwayat-jurnal'))->assertOk()->assertSee('Ahmad Fauzi');

        $yayasan = User::query()->where('username', 'yayasan')->firstOrFail();
        $this->actingAs($yayasan)
            ->get(route('tu.dashboard'))
            ->assertOk()
            ->assertSee('profile.jpeg')
            ->assertSee('TRX-DEMO-2026-001');
        $this->get(route('tu.profil-pengguna'))->assertOk()->assertSee('profile.jpeg');
        $this->get(route('tu.transaksi-pembayaran'))->assertOk()->assertSee('Ahmad Fauzi');
        $this->get(route('tu.rekapitulasi-keuangan'))->assertOk()->assertSee('SPP November 2026');

        $wali = User::query()->where('username', 'wali_fauzi')->firstOrFail();
        $this->actingAs($wali)
            ->get(route('wali.dashboard'))
            ->assertOk()
            ->assertSee('profile.jpeg')
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Pembayaran siswa telah berhasil dicatat.');
        $this->get(route('wali.profil-pengguna'))->assertOk()->assertSee('profile.jpeg');
        $this->get(route('wali.rapor-akademik'))->assertOk()->assertSee('Bahasa Indonesia');
        $this->get(route('wali.kbm-mingguan'))->assertOk()->assertSee('Teks informasi');
        $this->get(route('wali.jurnal-sikap'))->assertOk()->assertSee('Gotong Royong');
        $this->get(route('wali.tagihan-pembayaran'))->assertOk()->assertSee('SPP November 2026');
        $this->get(route('wali.profil-pengguna'))->assertOk()->assertSee('Wali Murid Ahmad Fauzi');
    }
}
