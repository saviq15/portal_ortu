<?php

namespace App\Http\Controllers;

use App\Models\LaporanPerkembangan;
use App\Models\Pembayaran;
use App\Models\Pelanggaran;
use App\Models\Siswa;
use App\Models\Tagihan;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class PortalPageController extends Controller
{
    public function guruDashboard()
    {
        $context = $this->academicContext();
        $students = $this->activeStudents();
        $classes = $this->classOptions($students);
        $schedule = $this->weeklySchedule($classes);
        $today = $this->todayName();
        $todaySchedule = collect($schedule)->take(2)->map(function (array $item, int $index) use ($today): array {
            return array_merge($item, [
                'hari' => $today,
                'statusWaktu' => $index === 0 ? 'berlangsung' : 'menunggu',
                'bisaIsiJurnal' => $index === 0,
                'aksiUrl' => route('guru.riwayat-jurnal'),
            ]);
        });

        return view('guru.dashboard', $context + [
            'guruName' => $this->withoutHonorific(Auth::user()?->name ?? 'Guru'),
            'totalKelasDiajar' => \count($classes),
            'ringkasanKelas' => implode(', ', $classes) ?: 'Belum ada kelas',
            'bebanJam' => \count($schedule) * 2,
            'jurnalBelumDiisi' => $todaySchedule->count() > 0 ? 1 : 0,
            'pesanJurnal' => $todaySchedule->count() > 0 ? 'Lengkapi jurnal pembelajaran hari ini' : 'Tidak ada jadwal mengajar hari ini',
            'namaHariIni' => $today,
            'jadwalHariIni' => $todaySchedule->map(fn (array $item) => (object) $item)->all(),
        ]);
    }

    public function guruJadwal()
    {
        $schedule = $this->weeklySchedule($this->classOptions($this->activeStudents()));

        return view('guru.jadwal-mengajar', $this->academicContext() + [
            'jadwalMengajar' => $schedule,
            'totalSesiMengajar' => \count($schedule),
            'bebanJam' => \count($schedule) * 2,
            'jadwalTerverifikasi' => true,
            'hariOptions' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
        ]);
    }

    public function guruInputNilai()
    {
        $students = $this->activeStudents();
        $classes = $this->classOptions($students);
        $rosters = $students->groupBy('kelas')->map(fn (Collection $classStudents) => $classStudents
            ->values()
            ->map(fn (Siswa $student, int $index) => [
                'nis' => $student->nis,
                'nama' => $student->nama_lengkap,
                'kehadiran' => $index === 0 ? 96 : 92,
                'nilai' => $index === 0 ? 88 : 76,
                'status' => $index === 0 ? 'Tuntas' : 'Tuntas',
                'catatan' => $index === 0 ? 'Memahami materi dengan baik.' : 'Terus berlatih.',
            ])
            ->all())
            ->all();

        return view('guru.input-nilai', $this->academicContext() + [
            'kelasOptions' => $classes,
            'kelasNilaiTerpilih' => $classes[0] ?? '',
            'mataPelajaranOptions' => ['Bahasa Indonesia', 'Matematika', 'IPA Terpadu'],
            'mataPelajaranNilaiTerpilih' => 'Bahasa Indonesia',
            'nilaiSiswa' => $rosters,
            'kkmNilai' => 70,
            'statusNilaiOptions' => ['Tuntas', 'Belum Tuntas'],
        ]);
    }

    public function guruPenilaianSikap()
    {
        $students = $this->activeStudents();
        $classes = $this->classOptions($students);
        $records = $students->groupBy('kelas')->map(fn (Collection $classStudents) => $classStudents
            ->values()
            ->map(fn (Siswa $student, int $index) => [
                'nis' => $student->nis,
                'nama' => $student->nama_lengkap,
                'predikat' => $index === 0 ? 'SB' : 'B',
                'deskripsi' => $index === 0 ? 'Menunjukkan sikap tanggung jawab dan kerja sama.' : 'Berpartisipasi aktif dalam kegiatan kelas.',
            ])
            ->all())
            ->all();

        return view('guru.penilaian-sikap', $this->academicContext() + [
            'kelasOptions' => $classes,
            'kelasSikapTerpilih' => $classes[0] ?? '',
            'dimensiOptions' => ['Beriman, Bertakwa kepada Tuhan YME, dan Berakhlak Mulia', 'Gotong Royong'],
            'dimensiSikapTerpilih' => 'Gotong Royong',
            'predikatOptions' => [
                ['kode' => 'SB', 'label' => 'Sangat Baik'],
                ['kode' => 'B', 'label' => 'Baik'],
                ['kode' => 'C', 'label' => 'Cukup'],
                ['kode' => 'K', 'label' => 'Perlu Bimbingan'],
            ],
            'catatanSikap' => $records,
        ]);
    }

    public function guruRiwayatJurnal()
    {
        $students = $this->activeStudents();
        $classes = $this->classOptions($students);
        $selectedClass = $classes[0] ?? '';
        $roster = $students->where('kelas', $selectedClass)->values();

        return view('guru.riwayat-jurnal', $this->academicContext() + [
            'terakhirDisimpan' => '30 November 2026',
            'kkmJurnal' => 75,
            'tanggalJurnal' => Carbon::today()->toDateString(),
            'kelasOptions' => $classes,
            'kelasJurnalTerpilih' => $selectedClass,
            'mataPelajaranOptions' => ['Bahasa Indonesia', 'Matematika', 'IPA Terpadu'],
            'mataPelajaranJurnalTerpilih' => 'Bahasa Indonesia',
            'materiPokok' => 'Membaca dan memahami teks informasi',
            'siswaJurnal' => $roster->values()->map(fn (Siswa $student, int $index) => [
                'nis' => $student->nis,
                'nama' => $student->nama_lengkap,
                'presensi' => $index === 0 ? 'Hadir' : 'Izin',
                'status' => $index === 0 ? 'Tuntas' : 'Belum Dinilai',
                'nilai' => $index === 0 ? 88 : '',
                'catatan' => $index === 0 ? 'Aktif menjawab pertanyaan.' : '',
            ])->all(),
            'statusPresensiOptions' => ['Hadir', 'Sakit', 'Izin', 'Alpa'],
            'statusCapaianOptions' => ['Belum Dinilai', 'Tuntas', 'Perlu Bimbingan'],
        ]);
    }

    public function tuDashboard()
    {
        $payments = $this->payments();
        $latestDate = $payments->first()
            ? Carbon::parse($payments->first()->tanggal_payaran)->toDateString()
            : null;
        $latestPayments = $latestDate
            ? $payments->filter(fn (Pembayaran $payment) => Carbon::parse($payment->tanggal_payaran)->toDateString() === $latestDate)->take(5)
            : collect();
        $unpaidBills = Tagihan::query()->where('status', '!=', 'lunas');

        return view('tu.dashboard', $this->academicContext() + [
            'pemasukanHariIni' => $latestPayments->sum('jumlah_bayar'),
            'jumlahTransaksiHariIni' => $latestPayments->count(),
            'jumlahSiswaTertunggak' => (clone $unpaidBills)->distinct()->count('siswa_id'),
            'saldoTabunganMi' => $payments
                ->filter(fn (Pembayaran $payment) => str_contains(mb_strtolower((string) $payment->tagihan?->jenis_tagihan), 'tabungan')
                    && $this->schoolFor($payment->tagihan?->siswa) === 'MI Internasional')
                ->sum('jumlah_bayar'),
            'namaSekolah' => 'MI Internasional & SMK Nusantara',
            'waktuPembaruanTransaksi' => $latestDate ? Carbon::parse($latestDate)->format('d/m/Y') : 'Belum ada transaksi',
            'transaksiHariIni' => $latestPayments->values()->map(fn (Pembayaran $payment) => (object) $this->dashboardTransaction($payment))->all(),
            'jumlahTransaksiTerbaru' => $latestPayments->count(),
        ]);
    }

    public function tuTransaksiPembayaran()
    {
        $payments = $this->payments();

        return view('tu.transaksi-pembayaran', $this->financialContext() + [
            'siswaOptions' => $this->activeStudents()->map(fn (Siswa $student) => [
                'nis' => (string) $student->nis,
                'nama' => $student->nama_lengkap,
                'kelas' => $student->kelas,
                'unit' => $this->schoolFor($student),
            ])->all(),
            'jenisPembayaranOptions' => ['SPP Bulanan', 'Setor Tabungan', 'Seragam Olahraga', 'Uang Kegiatan'],
            'riwayatTransaksi' => $payments->values()->map(fn (Pembayaran $payment, int $index) => $this->paymentTransaction($payment, $index))->all(),
        ]);
    }

    public function tuRekapitulasi()
    {
        $payments = $this->payments();
        $rows = $payments->map(fn (Pembayaran $payment) => $this->financialRow($payment));
        $months = $rows->pluck('bulan')->unique()->values()->all();
        $selectedMonth = $months[0] ?? $this->monthName(Carbon::today()) . ' ' . Carbon::today()->year;
        $summaries = [];

        foreach ($months as $month) {
            $monthRows = $rows->where('bulan', $month);
            $summaries[$month] = [
                'pemasukan' => $monthRows->sum('nominal'),
                'piutang' => Tagihan::query()->where('status', '!=', 'lunas')->sum('jumlah_tagihan'),
                'siswa' => Tagihan::query()->where('status', '!=', 'lunas')->distinct()->count('siswa_id'),
            ];
        }

        if ($months === []) {
            $summaries[$selectedMonth] = ['pemasukan' => 0, 'piutang' => 0, 'siswa' => 0];
            $months = [$selectedMonth];
        }

        return view('tu.rekapitulasi-keuangan', $this->financialContext() + [
            'bulanOptions' => $months,
            'bulanTerpilih' => $selectedMonth,
            'ringkasanKeuangan' => $summaries,
            'transaksiKeuangan' => $rows->all(),
            'unitOptions' => ['MI Internasional', 'SMK Nusantara'],
            'jenisTransaksiOptions' => $payments->map(fn (Pembayaran $payment) => $payment->tagihan?->jenis_tagihan)
                ->filter()
                ->unique()
                ->values()
                ->all() ?: ['SPP Bulanan'],
        ]);
    }

    public function waliDashboard()
    {
        [$student, $studentProfile, $teacher] = $this->guardianContext();
        $bills = $this->studentBills($student);
        $sppBill = $bills->first(fn (Tagihan $bill) => str_contains(mb_strtolower($bill->jenis_tagihan), 'spp'));
        $payment = $sppBill?->pembayarans?->sortByDesc('tanggal_payaran')->first();
        $paid = $sppBill && mb_strtolower($sppBill->status) === 'lunas';
        $unpaidAmount = $bills->filter(fn (Tagihan $bill) => mb_strtolower($bill->status) !== 'lunas')
            ->sum('jumlah_tagihan');
        $latestReport = $student
            ? LaporanPerkembangan::query()->where('siswa_id', $student->id)->latest('tanggal_laporan')->first()
            : null;
        $warningCount = $student ? Pelanggaran::query()->where('siswa_id', $student->id)->count() : 0;
        $month = $payment ? $this->monthName(Carbon::parse($payment->tanggal_payaran)) : $this->monthName(Carbon::today());
        $ringkasanKeuangan = (object) [
            'statusSpp' => $paid ? 'LUNAS' : 'BELUM LUNAS',
            'statusVerifikasi' => $paid ? 'Terverifikasi' : 'Menunggu pembayaran',
            'periodeSpp' => $month,
            'pesanStatusSpp' => $paid ? 'Pembayaran telah tercatat.' : 'Silakan selesaikan pembayaran SPP.',
            'periodeBerikutnya' => $this->monthName(Carbon::today()->addMonth()),
            'jatuhTempo' => $sppBill ? Carbon::parse($sppBill->jatuh_tempo)->format('d/m/Y') : '-',
            'totalTagihanLainnya' => number_format($unpaidAmount, 0, ',', '.'),
            'pesanTagihanLainnya' => $unpaidAmount > 0 ? 'Terdapat tagihan yang belum dilunasi.' : 'Tidak ada tagihan tertunggak.',
            'biayaTambahanSemester' => 'Rp ' . number_format($unpaidAmount, 0, ',', '.'),
            'statusAdministrasi' => $unpaidAmount > 0 ? 'Perlu Perhatian' : 'Tertib Administrasi',
        ];

        $activities = [];
        if ($latestReport) {
            $activities[] = [
                'waktu' => Carbon::parse($latestReport->tanggal_laporan)->format('d/m/Y'),
                'ikon' => ['wadah' => 'border-sky-200 bg-sky-50 text-sky-600', 'svg' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.5 3.75h15v16.5h-15zM8 8h8M8 12h8M8 16h4"/>'],
                'tag' => ['kelas' => 'bg-sky-100 text-sky-700', 'teks' => 'Perkembangan'],
                'isi' => 'Laporan perkembangan siswa telah diperbarui.',
                'detail' => $latestReport->periode,
                'lencana' => ['kelas' => 'border-sky-200 bg-sky-50 text-sky-700', 'teks' => 'Akademik'],
            ];
        }
        if ($payment) {
            $activities[] = [
                'waktu' => Carbon::parse($payment->tanggal_payaran)->format('d/m/Y'),
                'ikon' => ['wadah' => 'border-emerald-200 bg-emerald-50 text-emerald-600', 'svg' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M4.5 5.25h15a2.25 2.25 0 012.25 2.25v9a2.25 2.25 0 01-2.25 2.25h-15A2.25 2.25 0 012.25 16.5v-9A2.25 2.25 0 014.5 5.25z"/>'],
                'tag' => ['kelas' => 'bg-emerald-100 text-emerald-700', 'teks' => 'Pembayaran'],
                'isi' => 'Pembayaran siswa telah berhasil dicatat.',
                'detail' => $payment->tagihan?->jenis_tagihan ?? 'Pembayaran sekolah',
                'lencana' => ['kelas' => 'border-emerald-200 bg-emerald-50 text-emerald-700', 'teks' => 'Lunas'],
            ];
        }

        return view('wali-murid.dashboard', $this->guardianPageContext($studentProfile, $teacher) + [
            'ringkasanKeuangan' => $ringkasanKeuangan,
            'persentaseKehadiran' => 96,
            'labelDisiplin' => 'Sangat Baik',
            'jumlahHadir' => 24,
            'jumlahSakitIzin' => 1,
            'peringatanAkademik' => (object) [
                'status' => $warningCount > 0 ? 'Perlu Perhatian' : 'Aman',
                'label' => $warningCount > 0 ? $warningCount . ' catatan' : 'Tidak ada peringatan',
                'keterangan' => $warningCount > 0 ? 'Silakan lihat catatan kedisiplinan siswa.' : 'Tidak ada catatan pelanggaran untuk siswa.',
                'sumberPantauan' => 'Data kedisiplinan sekolah',
            ],
            'agendaAkademik' => 'Pemantauan pembelajaran dan pengumpulan tugas berlangsung pekan ini.',
            'pesanPendampingan' => 'Dampingi siswa mengulang materi yang sudah dipelajari.',
            'undanganPertemuan' => $warningCount > 0 ? 'Silakan koordinasi dengan wali kelas.' : 'Belum ada undangan pertemuan.',
            'informasiPertemuan' => $warningCount > 0 ? 'Hubungi wali kelas untuk menentukan jadwal.' : 'Informasi pertemuan akan ditampilkan di sini.',
            'aktivitas' => $activities,
        ]);
    }

    public function waliRapor()
    {
        [, $studentProfile, $teacher] = $this->guardianContext();
        $context = $this->guardianPageContext($studentProfile, $teacher);
        $semester = 'Ganjil ' . $context['tahunAjaran'];

        return view('wali-murid.rapor-akademik', $context + [
            'semesterTerpilih' => $semester,
            'semesterOptions' => [$semester],
            'nilaiRapor' => [
                $semester => [
                    ['mapel' => 'Bahasa Indonesia', 'kkm' => 70, 'nilai' => 88, 'deskripsi' => 'Mampu memahami bacaan dan menyampaikan gagasan dengan baik.', 'titik' => 'bg-sky-500'],
                    ['mapel' => 'Matematika', 'kkm' => 70, 'nilai' => 82, 'deskripsi' => 'Menunjukkan kemajuan dalam menyelesaikan soal numerasi.', 'titik' => 'bg-amber-500'],
                    ['mapel' => 'Pendidikan Agama', 'kkm' => 70, 'nilai' => 91, 'deskripsi' => 'Menunjukkan pemahaman dan sikap baik dalam pembelajaran.', 'titik' => 'bg-emerald-500'],
                ],
            ],
            'unitPendidikan' => $studentProfile->sekolah,
            'waktuSinkronisasi' => Carbon::now()->format('d/m/Y H:i'),
        ]);
    }

    public function waliKbm()
    {
        [, $studentProfile, $teacher] = $this->guardianContext();
        $month = $this->monthName(Carbon::today());
        $week = '1';

        return view('wali-murid.kbm-mingguan', $this->guardianPageContext($studentProfile, $teacher) + [
            'bulanOptions' => [$month],
            'bulanTerpilih' => $month,
            'mingguOptions' => ['1', '2', '3', '4'],
            'mingguTerpilih' => $week,
            'jurnalKbm' => [
                $month . '|' . $week => [
                    'rentang' => '1 - 7 ' . $month,
                    'sesi' => 2,
                    'update' => Carbon::today()->format('d/m/Y'),
                    'baris' => [
                        ['id' => 1, 'hari' => 'Senin', 'tgl' => '02', 'bln' => $month, 'jam' => '08:00 - 09:30', 'mapel' => 'Bahasa Indonesia', 'guru' => 'Bapak Guru Wali', 'materi' => 'Teks informasi', 'status' => 'Tuntas', 'nilai' => 88, 'hadir' => 'Hadir', 'tanggapan' => false, 'sanggahan' => false],
                        ['id' => 2, 'hari' => 'Rabu', 'tgl' => '04', 'bln' => $month, 'jam' => '09:45 - 11:15', 'mapel' => 'Matematika', 'guru' => 'Bapak Guru Wali', 'materi' => 'Operasi bilangan', 'status' => 'Perlu Bimbingan', 'nilai' => 68, 'hadir' => 'Hadir', 'tanggapan' => false, 'sanggahan' => false],
                    ],
                ],
            ],
        ]);
    }

    public function waliSikap()
    {
        [, $studentProfile, $teacher] = $this->guardianContext();

        return view('wali-murid.jurnal-sikap', $this->guardianPageContext($studentProfile, $teacher) + [
            'profilWali' => $this->guardianProfile(),
            'dimensiP5' => [
                [
                    'nama' => 'Gotong Royong',
                    'svg' => '<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.742-.479 3 3 0 00-4.682-2.72m.94 3.2v-.003c0-1.113-.285-2.16-.786-3.07M6 18.72a9.094 9.094 0 01-3.742-.479 3 3 0 014.682-2.72M6 18.72v-.003c0-1.113.285-2.16.786-3.07m0 0a5.25 5.25 0 019.428 0"/>',
                    'predikat' => 'Sangat Berkembang',
                    'deskripsi' => 'Mampu bekerja sama dan membantu teman dalam kegiatan kelompok.',
                    'tgl' => '30 November 2026',
                    'status' => 'Terverifikasi',
                    'warna' => ['garis' => 'border-emerald-500', 'ikon' => 'bg-emerald-50 text-emerald-600', 'lencana' => 'border-emerald-200 bg-emerald-50 text-emerald-700', 'titik' => 'bg-emerald-500', 'kotak' => 'border-emerald-100 bg-emerald-50/60', 'status' => 'bg-emerald-50 text-emerald-700'],
                ],
                [
                    'nama' => 'Mandiri',
                    'svg' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>',
                    'predikat' => 'Berkembang Sesuai Harapan',
                    'deskripsi' => 'Menyelesaikan tugas harian dengan tanggung jawab dan arahan seperlunya.',
                    'tgl' => '28 November 2026',
                    'status' => 'Terverifikasi',
                    'warna' => ['garis' => 'border-sky-500', 'ikon' => 'bg-sky-50 text-sky-600', 'lencana' => 'border-sky-200 bg-sky-50 text-sky-700', 'titik' => 'bg-sky-500', 'kotak' => 'border-sky-100 bg-sky-50/60', 'status' => 'bg-sky-50 text-sky-700'],
                ],
            ],
            'semester' => $this->academicContext()['semester'],
            'namaSekolah' => $studentProfile->sekolah,
            'akreditasiSekolah' => 'Akreditasi A',
            'lokasiSekolah' => 'Wonosobo',
        ]);
    }

    public function waliTagihan()
    {
        [$student, $studentProfile, $teacher] = $this->guardianContext();
        $bills = $this->studentBills($student);
        $transactions = $bills->map(function (Tagihan $bill): array {
            $payment = $bill->pembayarans->sortByDesc('tanggal_payaran')->first();
            $date = $payment?->tanggal_payaran ?? $bill->jatuh_tempo;

            return [
                'kode' => $payment?->nomor_transaksi ?? 'TAG-' . str_pad((string) $bill->id, 3, '0', STR_PAD_LEFT),
                'tgl' => Carbon::parse($date)->format('d/m/Y'),
                'uraian' => $bill->jenis_tagihan,
                'nominal' => (int) $bill->jumlah_tagihan,
                'status' => mb_strtolower($bill->status) === 'lunas' ? 'Lunas' : 'Belum Lunas',
            ];
        });
        $years = $transactions->map(fn (array $transaction) => substr($transaction['tgl'], -4))->unique()->values()->all();
        $selectedYear = $years[0] ?? (string) Carbon::today()->year;
        $byYear = $transactions->groupBy(fn (array $transaction) => substr($transaction['tgl'], -4))
            ->map(fn ($yearRows) => $yearRows->values()->all())
            ->all();
        $latestSpp = $bills->first(fn (Tagihan $bill) => str_contains(mb_strtolower($bill->jenis_tagihan), 'spp'));
        $hasUnpaid = $bills->contains(fn (Tagihan $bill) => mb_strtolower($bill->status) !== 'lunas');

        return view('wali-murid.tagihan-pembayaran', $this->guardianPageContext($studentProfile, $teacher) + [
            'tahunTransaksiOptions' => $years ?: [$selectedYear],
            'tahunTransaksiTerpilih' => $selectedYear,
            'transaksiTahunan' => $byYear,
            'semester' => $this->academicContext()['semester'],
            'ringkasanKeuangan' => (object) [
                'statusAdministrasi' => $hasUnpaid ? 'Perlu Perhatian' : 'Tertib Administrasi',
                'statusSpp' => $latestSpp && mb_strtolower($latestSpp->status) === 'lunas' ? 'LUNAS' : 'BELUM LUNAS',
                'statusVerifikasi' => $hasUnpaid ? 'Menunggu pembayaran' : 'Terverifikasi',
                'periodeSpp' => $latestSpp ? $this->monthName(Carbon::parse($latestSpp->jatuh_tempo)) : '-',
                'periodeBerikutnya' => $this->monthName(Carbon::today()->addMonth()),
                'jatuhTempo' => $latestSpp ? Carbon::parse($latestSpp->jatuh_tempo)->format('d/m/Y') : '-',
                'totalTagihanLainnya' => number_format($bills->where('jenis_tagihan', '!=', $latestSpp?->jenis_tagihan)->sum('jumlah_tagihan'), 0, ',', '.'),
                'biayaTambahanSemester' => 'Rp ' . number_format($bills->where('jenis_tagihan', '!=', $latestSpp?->jenis_tagihan)->sum('jumlah_tagihan'), 0, ',', '.'),
                'pesanStatusSpp' => $hasUnpaid ? 'Periksa tagihan yang belum lunas.' : 'Administrasi siswa telah tercatat.',
                'pesanTagihanLainnya' => $hasUnpaid ? 'Selesaikan tagihan sebelum jatuh tempo.' : 'Tidak ada tagihan lain.',
            ],
            'namaSekolah' => $studentProfile->sekolah,
        ]);
    }

    public function waliProfil()
    {
        [, $studentProfile, $teacher] = $this->guardianContext();

        return view('wali-murid.profil-pengguna', $this->guardianPageContext($studentProfile, $teacher) + [
            'profilWali' => $this->guardianProfile(),
            'statusVerifikasiAkun' => 'Terverifikasi',
        ]);
    }

    private function academicContext(): array
    {
        $academicYear = TahunAjaran::query()->where('is_active', true)->first();

        return [
            'semester' => $academicYear?->semester ?? 'Ganjil',
            'tahunAjaran' => $academicYear?->year ?? '2026/2027',
            'namaYayasan' => 'Yayasan Nurul Alan Nur',
            'versi' => '2.4.0',
        ];
    }

    private function financialContext(): array
    {
        return $this->academicContext() + [
            'namaSekolah' => 'MI Internasional & SMK Nusantara',
            'alamatSekolah' => 'Wonosobo, Jawa Tengah',
            'tuId' => Auth::user()?->username ?? '-',
        ];
    }

    /** @return Collection<int, Siswa> */
    private function activeStudents(): Collection
    {
        return Siswa::query()
            ->where('status_aktif', 'aktif')
            ->orderBy('nama_lengkap')
            ->get();
    }

    private function classOptions(Collection $students): array
    {
        return $students->pluck('kelas')->filter()->unique()->values()->all();
    }

    private function weeklySchedule(array $classes): array
    {
        if ($classes === []) {
            return [];
        }

        $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        $subjects = ['Bahasa Indonesia', 'Matematika', 'IPA Terpadu'];
        $schedule = [];

        foreach ($classes as $index => $class) {
            $schedule[] = [
                'hari' => $days[$index % \count($days)],
                'waktu' => $index === 0 ? '08:00 - 09:30' : '09:45 - 11:15',
                'kelas' => $class,
                'mapel' => $subjects[$index % \count($subjects)],
                'ruang' => 'Ruang ' . ($index + 1),
                'status' => 'Aktif',
            ];
        }

        return $schedule;
    }

    private function todayName(): string
    {
        return ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][Carbon::today()->dayOfWeek];
    }

    /** @return Collection<int, Pembayaran> */
    private function payments(): Collection
    {
        return Pembayaran::query()
            ->with(['tagihan.siswa'])
            ->orderByDesc('tanggal_payaran')
            ->get();
    }

    private function dashboardTransaction(Pembayaran $payment): array
    {
        $student = $payment->tagihan?->siswa;

        return [
            'waktu' => Carbon::parse($payment->tanggal_payaran)->format('d/m/Y'),
            'kodeReferensi' => $payment->nomor_transaksi,
            'namaSiswa' => $student?->nama_lengkap ?? '-',
            'nis' => $student?->nis ?? '-',
            'unit' => $this->schoolFor($student),
            'jenis' => $payment->tagihan?->jenis_tagihan ?? 'Pembayaran',
            'nominal' => (int) $payment->jumlah_bayar,
            'status' => 'Lunas',
        ];
    }

    private function paymentTransaction(Pembayaran $payment, int $index): array
    {
        $student = $payment->tagihan?->siswa;
        $date = Carbon::parse($payment->tanggal_payaran);
        $kind = $payment->tagihan?->jenis_tagihan ?? 'Pembayaran';
        $unit = $this->schoolFor($student);
        $reference = 'TRX-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
        $shortDate = $date->format('d/m/Y');
        $time = 'Tercatat';

        return [
            'ref' => $reference,
            'label' => $shortDate,
            'waktu' => $time,
            'lengkap' => $date->format('d F Y'),
            'cetak' => $shortDate,
            'nis' => (string) ($student?->nis ?? '-'),
            'nama' => $student?->nama_lengkap ?? '-',
            'kelas' => $student?->kelas ?? '-',
            'unit' => $unit,
            'jenis' => $kind,
            'detail' => 'Pembayaran ' . ($payment->metode_pembayaran ?? 'tercatat'),
            'nada' => 'hijau',
            'untuk' => $kind,
            'untukKet' => '(Tahun Ajaran ' . ($this->academicContext()['tahunAjaran'] ?? '-') . ')',
            'ket' => '',
            'nominal' => (int) $payment->jumlah_bayar,
            'status' => 'Lunas',
        ];
    }

    private function financialRow(Pembayaran $payment): array
    {
        $student = $payment->tagihan?->siswa;
        $date = Carbon::parse($payment->tanggal_payaran);

        return [
            'tgl' => $date->format('d/m/Y'),
            'bulan' => $this->monthName($date) . ' ' . $date->year,
            'uraian' => $payment->tagihan?->jenis_tagihan ?? 'Pembayaran',
            'unit' => $this->schoolFor($student),
            'jenis' => $payment->tagihan?->jenis_tagihan ?? 'Pembayaran',
            'nominal' => (int) $payment->jumlah_bayar,
            'status' => 'Tercatat',
        ];
    }

    private function monthName(Carbon $date): string
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ][$date->month];
    }

    private function schoolFor(?Siswa $student): string
    {
        return $student && str_contains(mb_strtolower((string) $student->kelas), 'mi')
            ? 'MI Internasional'
            : 'SMK Nusantara';
    }

    private function guardianContext(): array
    {
        $student = Auth::user()?->siswa;
        $studentProfile = $this->studentProfile($student);
        $teacher = $this->teacherProfile($student);

        return [$student, $studentProfile, $teacher];
    }

    private function studentProfile(?Siswa $student): object
    {
        $name = $student?->nama_lengkap ?? '-';

        return (object) [
            'nama' => $name,
            'inisial' => $student ? $this->initials($name) : '-',
            'nis' => $student?->nis ?? '-',
            'nisn' => '-',
            'kelas' => $student?->kelas ?? '-',
            'sekolah' => $this->schoolFor($student),
            'status' => mb_strtolower((string) $student?->status_aktif) === 'aktif' ? 'Aktif' : '-',
            'alamat' => $student?->alamat ?? '-',
        ];
    }

    private function teacherProfile(?Siswa $student): object
    {
        $teacherQuery = User::query()->with('kelasWali')->where('role', 'wali_kelas');
        if ($student?->kelas_id) {
            $teacherQuery->where('kelas_id', $student->kelas_id);
        }
        $teacher = $teacherQuery->first();
        $name = $this->withoutHonorific($teacher?->name ?? 'Guru Wali Kelas');

        return (object) [
            'nama' => $name,
            'inisial' => $this->initials($name),
            'kelas' => $teacher?->kelasWali?->nama_kelas ?? $student?->kelas ?? '-',
            'telepon' => '0812-3456-7890',
            'email' => $teacher?->email ?? 'guru@nurunalannur.sch.id',
            'jamKonsultasi' => 'Senin-Jumat, 09.00-12.00',
            'nip' => '-',
        ];
    }

    private function guardianPageContext(object $student, object $teacher): array
    {
        return $this->academicContext() + [
            'siswa' => $student,
            'waliKelas' => $teacher,
            'namaSekolah' => $student->sekolah,
            'alamatSekolah' => 'Wonosobo, Jawa Tengah',
            'lokasiSekolah' => 'Wonosobo',
            'akreditasiSekolah' => 'Akreditasi A',
            'profilWali' => $this->guardianProfile(),
        ];
    }

    private function guardianProfile(): object
    {
        $user = Auth::user();
        $student = $user?->siswa;

        return (object) [
            'nama' => $user?->name ?? '-',
            'inisial' => $this->initials($user?->name ?? ''),
            'hubungan' => 'Orang Tua / Wali',
            'email' => $user?->email ?? '',
            'telepon' => $student?->no_hp_wali ?? '',
            'alamat' => $student?->alamat ?? '',
            'diperbarui' => $user?->updated_at?->format('d/m/Y') ?? '-',
        ];
    }

    /** @return Collection<int, Tagihan> */
    private function studentBills(?Siswa $student): Collection
    {
        return $student
            ? Tagihan::query()->with('pembayarans')->where('siswa_id', $student->id)->orderByDesc('jatuh_tempo')->get()
            : new Collection();
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_substr($part, 0, 1))
            ->implode('');
    }

    private function withoutHonorific(string $name): string
    {
        return preg_replace('/^(Bapak|Ibu)\s+/i', '', $name) ?? $name;
    }
}
