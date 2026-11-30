<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kelasX = Kelas::where('nama_kelas', 'X RPL 1')->first();
        $siswa1 = Siswa::where('nis', '2025001')->first();

        // Akun Admin
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator Sistem',
                'email' => 'admin@nurunalannur.sch.id',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        // Akun Guru / Wali Kelas 
        User::firstOrCreate(
            ['username' => 'guru_walikelas'],
            [
                'name' => 'Bapak Guru Wali',
                'email' => 'guru@nurunalannur.sch.id',
                'password' => Hash::make('password'),
                'role' => 'wali_kelas',
                'kelas_id' => $kelasX ? $kelasX->id : null,
            ]
        );

        // Akun Pihak Yayasan / Tata Usaha (TU)
        User::firstOrCreate(
            ['username' => 'yayasan'],
            [
                'name' => 'Pihak Yayasan Keuangan',
                'email' => 'yayasan@nurunalannur.sch.id',
                'password' => Hash::make('password'),
                'role' => 'pihak_yayasan',
            ]
        );

        // Akun Orang Tua / Wali Murid 
        User::firstOrCreate(
            ['username' => 'wali_fauzi'],
            [
                'name' => 'Wali Murid Ahmad Fauzi',
                'email' => 'wali@nurunalannur.sch.id',
                'password' => Hash::make('password'),
                'role' => 'orang_tua',
                'siswa_id' => $siswa1 ? $siswa1->id : null,
            ]
        );
    }
}
