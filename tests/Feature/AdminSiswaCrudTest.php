<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\KelasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSiswaCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_create_update_and_delete_students(): void
    {
        $admin = User::create([
            'name' => 'Admin Siswa',
            'username' => 'admin-siswa',
            'email' => 'admin-siswa@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        $this->seed(KelasSeeder::class);

        $this->actingAs($admin)
            ->get(route('admin.siswa.view'))
            ->assertOk()
            ->assertSee('Data Siswa')
            ->assertSee('Tambah Siswa');

        $this->actingAs($admin)
            ->post(route('admin.siswa.store'), [
                'nis' => '3001001',
                'nama_lengkap' => 'Siswa Contoh',
                'jenis_kelamin' => 'L',
                'kelas' => 'X RPL 1',
                'alamat' => 'Wonosobo',
                'nama_wali' => 'Wali Contoh',
                'no_hp_wali' => '081234567890',
                'status_aktif' => 'aktif',
            ])
            ->assertRedirect(route('admin.siswa.view'))
            ->assertSessionHas('success');

        $siswa = Siswa::query()->where('nis', '3001001')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.siswa.update', $siswa), [
                'nis' => '3001001',
                'nama_lengkap' => 'Siswa Contoh Diperbarui',
                'jenis_kelamin' => 'P',
                'kelas' => 'XI TKJ 1',
                'alamat' => 'Kalibeber',
                'nama_wali' => 'Wali Baru',
                'no_hp_wali' => '089876543210',
                'status_aktif' => 'nonaktif',
            ])
            ->assertRedirect(route('admin.siswa.view'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('siswas', [
            'id' => $siswa->id,
            'nama_lengkap' => 'Siswa Contoh Diperbarui',
            'jenis_kelamin' => 'P',
            'kelas' => 'XI TKJ 1',
            'status_aktif' => 'nonaktif',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.siswa.destroy', $siswa))
            ->assertRedirect(route('admin.siswa.view'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('siswas', ['id' => $siswa->id]);
    }

    public function test_student_creation_rejects_a_duplicate_nis(): void
    {
        $admin = User::create([
            'name' => 'Admin Siswa',
            'username' => 'admin-siswa',
            'email' => 'admin-siswa@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);
        Siswa::create([
            'nis' => '3001002',
            'nama_lengkap' => 'Siswa Pertama',
            'jenis_kelamin' => 'L',
            'kelas' => 'X RPL 1',
            'status_aktif' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.siswa.view'))
            ->post(route('admin.siswa.store'), [
                'nis' => '3001002',
                'nama_lengkap' => 'Siswa Duplikat',
                'jenis_kelamin' => 'P',
                'kelas' => 'X RPL 1',
                'status_aktif' => 'aktif',
            ])
            ->assertRedirect(route('admin.siswa.view'))
            ->assertSessionHasErrors('nis');

        $this->assertDatabaseMissing('siswas', ['nama_lengkap' => 'Siswa Duplikat']);
    }
}
