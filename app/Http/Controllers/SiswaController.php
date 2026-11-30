<?php

namespace App\Http\Controllers;

use App\Helpers\LogAktivitasHelper;
use App\Http\Requests\StoreSiswaRequest;
use App\Http\Requests\UpdateSiswaRequest;
use App\Http\Resources\SiswaResource;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

class SiswaController extends Controller
{
    public function page(Request $request)
    {
        $activeYear = TahunAjaran::query()->where('is_active', true)->first();
        $tahunAjaran = $activeYear
            ? "{$activeYear->year} {$activeYear->semester}"
            : '-';
        $search = trim((string) $request->query('search', ''));
        $siswaQuery = Siswa::query()->orderBy('nama_lengkap');

        if ($search !== '') {
            $siswaQuery->where(function ($query) use ($search) {
                $query->where('nis', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%");
            });
        }

        $siswas = $siswaQuery->paginate(10)->withQueryString();
        $kelasOptions = Kelas::query()->orderBy('nama_kelas')->pluck('nama_kelas');
        $editingSiswa = $request->filled('edit')
            ? Siswa::query()->findOrFail($request->query('edit'))
            : null;

        return view('admin.siswa', compact(
            'siswas',
            'kelasOptions',
            'editingSiswa',
            'search',
            'tahunAjaran'
        ));
    }

    public function index()
    {
        return SiswaResource::collection(Siswa::latest()->paginate(10));
    }

    public function store(StoreSiswaRequest $request)
    {
        $siswa = Siswa::create($request->validated());

        LogAktivitasHelper::catat(
            'Menambahkan data siswa baru: ' . $siswa->nama_lengkap,
            'Kesiswaan',
            'NIS: ' . $siswa->nis
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data siswa berhasil ditambahkan',
                'data' => new SiswaResource($siswa)
            ], 201);
        }

        return redirect()
            ->route('admin.siswa.view')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function show(Siswa $siswa)
    {
        $siswa->load('laporanObservasis');
        return response()->json($siswa);
    }

    public function update(UpdateSiswaRequest $request, Siswa $siswa)
    {
        $siswa->update($request->validated());

        LogAktivitasHelper::catat(
            'Memperbarui data siswa: ' . $siswa->nama_lengkap, 
            'Kesiswaan', 
            'ID: ' . $siswa->id
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data siswa berhasil diperbarui',
                'data' => new SiswaResource($siswa)
            ]);
        }

        return redirect()
            ->route('admin.siswa.view')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Request $request, Siswa $siswa)
    {
        $nama = $siswa->nama_lengkap;
        $siswa->delete();

        LogAktivitasHelper::catat(
            'Menghapus data siswa: ' . $nama, 
            'Kesiswaan', 
            'ID: ' . $siswa->id
        );

        if (!$request->expectsJson()) {
            return redirect()
                ->route('admin.siswa.view')
                ->with('success', 'Data siswa berhasil dihapus.');
        }

        return response()->json([
            'message' => 'Data siswa berhasil dihapus'
        ]);
    }
}
