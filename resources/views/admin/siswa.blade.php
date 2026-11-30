@extends('layouts.admin')

@section('title', 'Manajemen Data Siswa | SIAKAD Panel')
@section('page_title', 'Manajemen Data Siswa')
@section('page_data', '{ sidebar: false }')
@section('escape_action', 'sidebar = false')
@section('year_label')
Tahun Ajaran {{ $tahunAjaran ?? '-' }}
@endsection

@section('content')
    <main class="flex-1 space-y-6 px-4 py-8 sm:px-8">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Manajemen Data Siswa</h1>
            <p class="mt-2 text-sm text-slate-500">Tambah dan kelola data siswa MI Internasional dan SMK Nusantara.</p>
        </div>

        @if (session('success'))
            <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700" role="status">
                {{ session('success') }}
            </p>
        @endif

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <p class="font-semibold">Data belum dapat disimpan:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 sm:p-6">
            <div class="mb-5">
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $editingSiswa ? 'Ubah Data Siswa' : 'Tambah Siswa' }}
                </h2>
                <p class="mt-1 text-xs text-slate-500">Kolom bertanda * wajib diisi.</p>
            </div>

            <form
                action="{{ $editingSiswa ? route('admin.siswa.update', $editingSiswa) : route('admin.siswa.store') }}"
                method="POST"
                class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
            >
                @csrf
                @if ($editingSiswa)
                    @method('PUT')
                @endif

                <div>
                    <label for="nis" class="mb-1.5 block text-xs font-medium text-slate-700">NIS *</label>
                    <input id="nis" name="nis" type="text" maxlength="20" required
                           value="{{ old('nis', $editingSiswa->nis ?? '') }}"
                           class="block w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                </div>

                <div>
                    <label for="nama_lengkap" class="mb-1.5 block text-xs font-medium text-slate-700">Nama lengkap *</label>
                    <input id="nama_lengkap" name="nama_lengkap" type="text" maxlength="255" required
                           value="{{ old('nama_lengkap', $editingSiswa->nama_lengkap ?? '') }}"
                           class="block w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                </div>

                <div>
                    <label for="jenis_kelamin" class="mb-1.5 block text-xs font-medium text-slate-700">Jenis kelamin *</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required
                            class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                        <option value="">Pilih jenis kelamin</option>
                        <option value="L" @selected(old('jenis_kelamin', $editingSiswa->jenis_kelamin ?? '') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jenis_kelamin', $editingSiswa->jenis_kelamin ?? '') === 'P')>Perempuan</option>
                    </select>
                </div>

                <div>
                    <label for="kelas" class="mb-1.5 block text-xs font-medium text-slate-700">Kelas *</label>
                    <input id="kelas" name="kelas" type="text" maxlength="50" list="kelas-options" required
                           value="{{ old('kelas', $editingSiswa->kelas ?? '') }}"
                           placeholder="Contoh: X RPL 1"
                           class="block w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                    <datalist id="kelas-options">
                        @foreach ($kelasOptions as $kelasOption)
                            <option value="{{ $kelasOption }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label for="status_aktif" class="mb-1.5 block text-xs font-medium text-slate-700">Status *</label>
                    <select id="status_aktif" name="status_aktif" required
                            class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                        <option value="aktif" @selected(old('status_aktif', $editingSiswa->status_aktif ?? 'aktif') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(old('status_aktif', $editingSiswa->status_aktif ?? '') === 'nonaktif')>Nonaktif</option>
                    </select>
                </div>

                <div>
                    <label for="alamat" class="mb-1.5 block text-xs font-medium text-slate-700">Alamat</label>
                    <input id="alamat" name="alamat" type="text"
                           value="{{ old('alamat', $editingSiswa->alamat ?? '') }}"
                           class="block w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                </div>

                <div>
                    <label for="nama_wali" class="mb-1.5 block text-xs font-medium text-slate-700">Nama wali</label>
                    <input id="nama_wali" name="nama_wali" type="text" maxlength="255"
                           value="{{ old('nama_wali', $editingSiswa->nama_wali ?? '') }}"
                           class="block w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                </div>

                <div>
                    <label for="no_hp_wali" class="mb-1.5 block text-xs font-medium text-slate-700">Nomor HP wali</label>
                    <input id="no_hp_wali" name="no_hp_wali" type="text" maxlength="15"
                           value="{{ old('no_hp_wali', $editingSiswa->no_hp_wali ?? '') }}"
                           class="block w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20">
                </div>

                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-3">
                    <button type="submit"
                            class="rounded-lg bg-brand px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2">
                        {{ $editingSiswa ? 'Simpan Perubahan' : 'Simpan Siswa' }}
                    </button>
                    @if ($editingSiswa)
                        <a href="{{ route('admin.siswa.view') }}"
                           class="rounded-lg border border-slate-200 px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                            Batal
                        </a>
                    @endif
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-semibold text-slate-900">Daftar Siswa</h2>
                    <p class="mt-1 text-xs text-slate-500">Total {{ $siswas->total() }} siswa terdaftar.</p>
                </div>
                <form action="{{ route('admin.siswa.view') }}" method="GET" class="flex gap-2">
                    <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau NIS"
                           class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 sm:w-64">
                    <button type="submit" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Cari
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">NIS</th>
                            <th class="px-5 py-3">Nama siswa</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Wali / Kontak</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($siswas as $siswaItem)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-900">{{ $siswaItem->nis }}</td>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-slate-900">{{ $siswaItem->nama_lengkap }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $siswaItem->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</p>
                                </td>
                                <td class="px-5 py-4">{{ $siswaItem->kelas }}</td>
                                <td class="px-5 py-4">
                                    <p>{{ $siswaItem->nama_wali ?: '-' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $siswaItem->no_hp_wali ?: '-' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $siswaItem->status_aktif === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ ucfirst($siswaItem->status_aktif) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-3 text-xs">
                                        <a href="{{ route('admin.siswa.view', ['edit' => $siswaItem->id]) }}"
                                           class="font-medium text-amber-600 hover:text-amber-700">Edit</a>
                                        <form action="{{ route('admin.siswa.destroy', $siswaItem) }}" method="POST"
                                              onsubmit="return confirm('Hapus data siswa ini? Riwayat dan akun yang terhubung dapat ikut terhapus.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-medium text-red-600 hover:text-red-700">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-400">Belum ada data siswa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-slate-100 px-5 py-4 text-sm sm:flex-row sm:items-center sm:justify-between">
                <p class="text-slate-500">
                    Menampilkan {{ $siswas->firstItem() ?? 0 }}-{{ $siswas->lastItem() ?? 0 }} dari {{ $siswas->total() }} siswa
                </p>
                <div class="flex gap-2">
                    @if ($siswas->previousPageUrl())
                        <a href="{{ $siswas->previousPageUrl() }}" class="rounded-lg border border-slate-200 px-4 py-1.5 text-slate-700 hover:bg-slate-50">Sebelumnya</a>
                    @endif
                    @if ($siswas->nextPageUrl())
                        <a href="{{ $siswas->nextPageUrl() }}" class="rounded-lg border border-slate-200 px-4 py-1.5 text-slate-700 hover:bg-slate-50">Berikutnya</a>
                    @endif
                </div>
            </div>
        </section>
    </main>
@endsection
