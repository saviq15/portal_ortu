<?php

namespace Database\Seeders;

use App\Models\LaporanObservasi;
use App\Models\LaporanPerkembangan;
use App\Models\Pelanggaran;
use App\Models\Pembayaran;
use App\Models\PrestasiSiswa;
use App\Models\Siswa;
use App\Models\SuratPanggilan;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\WawancaraYayasan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PortalDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $ahmad = Siswa::query()->where('nis', '2025001')->firstOrFail();
        $siti = Siswa::query()->where('nis', '2025002')->firstOrFail();
        $waliKelas = User::query()->where('username', 'guru_walikelas')->firstOrFail();

        DB::transaction(function () use ($ahmad, $siti, $waliKelas): void {
            LaporanObservasi::firstOrCreate(
                [
                    'siswa_id' => $ahmad->id,
                    'tanggal_observasi' => '2026-11-18',
                    'aspek_pengamatan' => 'Kedisiplinan dan tanggung jawab',
                ],
                [
                    'catatan_perkembangan' => 'Ahmad hadir tepat waktu dan menyelesaikan tugas kelompok dengan baik.',
                    'guru_pencatat' => $waliKelas->name,
                ]
            );

            $pelanggaran = Pelanggaran::firstOrCreate(
                [
                    'siswa_id' => $siti->id,
                    'jenis_pelanggaran' => 'Terlambat masuk sekolah',
                    'tanggal_pelanggaran' => '2026-11-10',
                ],
                [
                    'poin' => 5,
                    'keterangan' => 'Siswa terlambat masuk kelas pada jam pertama.',
                ]
            );

            SuratPanggilan::firstOrCreate(
                ['nomor_surat' => 'SP-DEMO-2026-001'],
                [
                    'siswa_id' => $siti->id,
                    'pelanggaran_id' => $pelanggaran->id,
                    'tanggal_panggilan' => '2026-11-20',
                    'waktu_panggilan' => '09:00:00',
                    'keperluan' => 'Pertemuan dengan wali murid terkait kedisiplinan siswa.',
                    'status' => 'pending',
                ]
            );

            foreach ([
                [
                    'siswa_id' => $ahmad->id,
                    'periode' => 'Semester Ganjil 2026/2027',
                    'tanggal_laporan' => '2026-11-30',
                    'perkembangan_akademik' => 'Menunjukkan kemajuan baik pada literasi dan numerasi.',
                    'perkembangan_karakter' => 'Aktif bekerja sama dan bertanggung jawab.',
                ],
                [
                    'siswa_id' => $siti->id,
                    'periode' => 'Semester Ganjil 2026/2027',
                    'tanggal_laporan' => '2026-11-30',
                    'perkembangan_akademik' => 'Perlu meningkatkan konsistensi dalam mengumpulkan tugas.',
                    'perkembangan_karakter' => 'Ramah dan mampu bekerja sama dengan teman sekelas.',
                ],
            ] as $laporan) {
                LaporanPerkembangan::firstOrCreate(
                    [
                        'siswa_id' => $laporan['siswa_id'],
                        'periode' => $laporan['periode'],
                        'tanggal_laporan' => $laporan['tanggal_laporan'],
                    ],
                    [
                        'perkembangan_akademik' => $laporan['perkembangan_akademik'],
                        'perkembangan_karakter' => $laporan['perkembangan_karakter'],
                        'wali_kelas' => $waliKelas->name,
                    ]
                );
            }

            PrestasiSiswa::firstOrCreate(
                [
                    'siswa_id' => $ahmad->id,
                    'nama_prestasi' => 'Juara Lomba Cerdas Cermat',
                    'tanggal_dicapai' => '2026-10-15',
                ],
                [
                    'kategori' => 'akademik',
                    'tingkat' => 'kecamatan',
                    'peringkat' => 'Juara 1',
                    'keterangan' => 'Lomba tingkat kecamatan tahun 2026.',
                ]
            );

            PrestasiSiswa::firstOrCreate(
                [
                    'siswa_id' => $siti->id,
                    'nama_prestasi' => 'Juara Lomba Kaligrafi',
                    'tanggal_dicapai' => '2026-10-20',
                ],
                [
                    'kategori' => 'non_akademik',
                    'tingkat' => 'sekolah',
                    'peringkat' => 'Juara 2',
                    'keterangan' => 'Lomba kaligrafi dalam kegiatan sekolah.',
                ]
            );

            $tagihanLunas = Tagihan::firstOrCreate(
                [
                    'siswa_id' => $ahmad->id,
                    'jenis_tagihan' => 'SPP November 2026',
                    'jatuh_tempo' => '2026-11-10',
                ],
                [
                    'jumlah_tagihan' => 450000,
                    'status' => 'lunas',
                ]
            );

            Tagihan::firstOrCreate(
                [
                    'siswa_id' => $siti->id,
                    'jenis_tagihan' => 'SPP November 2026',
                    'jatuh_tempo' => '2026-11-10',
                ],
                [
                    'jumlah_tagihan' => 450000,
                    'status' => 'belum_lunas',
                ]
            );

            Pembayaran::firstOrCreate(
                ['nomor_transaksi' => 'TRX-DEMO-2026-001'],
                [
                    'tagihan_id' => $tagihanLunas->id,
                    'tanggal_payaran' => '2026-11-05',
                    'jumlah_bayar' => 450000,
                    'metode_pembayaran' => 'Transfer',
                    'bukti_pembayaran' => null,
                    'petugas_penerima' => 'Tata Usaha',
                ]
            );

            WawancaraYayasan::firstOrCreate(
                [
                    'siswa_id' => $ahmad->id,
                    'tanggal_wawancara' => '2026-10-28',
                    'pemberi_wawancara' => 'Pihak Yayasan',
                ],
                [
                    'hasil_wawancara' => 'Wali murid menyampaikan dukungan terhadap kegiatan belajar siswa.',
                    'tindak_lanjut' => 'Menjadwalkan evaluasi perkembangan pada akhir semester.',
                ]
            );
        });
    }
}
