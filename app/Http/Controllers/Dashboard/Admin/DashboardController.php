<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\HasilAktivitas;
use App\Models\PendaftaranAktivitas;
use App\Models\PendaftaranRoadmap;
use App\Models\PengajuanAktivitas;
use App\Models\Roadmap;
use App\Models\User;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Ambil 5 pengajuan aktivitas teratas
        $pengajuanAktivitas = PengajuanAktivitas::with(['user', 'gambarPengajuanAktivitas'])
            ->orderBy('updated_at', 'desc')
            ->take(5)
            ->get();

        // 2. Ambil 5 pendaftaran aktivitas teratas
        $pendaftaranAktivitas = PendaftaranAktivitas::with(['activity', 'peserta'])
            ->orderBy('updated_at', 'desc')
            ->take(5)
            ->get();

        // 3. Ambil 5 hasil aktivitas teratas
        $hasilAktivitas = HasilAktivitas::with([
            'user',
            'materiRoadmap.bulanRoadmap.roadmap',
            'pendaftaranAktivitas.activity'
        ])
            ->orderBy('updated_at', 'desc')
            ->take(5)
            ->get();

        // 4. Distribusi Minat Mahasiswa Berdasarkan Kategori Talenta (Mahasiswa Unik) & Filter Angkatan
        $availableAngkatans = User::where('role', 'mahasiswa')
            ->whereNotNull('angkatan')
            ->distinct()
            ->orderBy('angkatan', 'desc')
            ->pluck('angkatan')
            ->map(fn($val) => (string) $val)
            ->values()
            ->all();

        $selectedAngkatan = request()->input('angkatan');
        if ($selectedAngkatan !== null && $selectedAngkatan !== '') {
            $selectedAngkatan = (string) $selectedAngkatan;
        } else {
            $selectedAngkatan = null;
        }

        $totalMahasiswaQuery = User::where('role', 'mahasiswa');
        if ($selectedAngkatan) {
            $totalMahasiswaQuery->where('angkatan', $selectedAngkatan);
        }
        $totalMahasiswa = $totalMahasiswaQuery->count();

        $getDistinctUserCountByCategories = function (array $categories) use ($selectedAngkatan) {
            return PendaftaranRoadmap::whereHas('roadmap', function ($query) use ($categories) {
                $query->whereIn('kategori', $categories);
            })->when($selectedAngkatan, function ($query) use ($selectedAngkatan) {
                $query->whereHas('user', function ($u) use ($selectedAngkatan) {
                    $u->where('angkatan', $selectedAngkatan);
                });
            })->distinct('id_user')->count('id_user');
        };

        $profCount = $getDistinctUserCountByCategories(['Profesional', 'Professional']);
        $bisnisCount = $getDistinctUserCountByCategories(['Bisnis']);
        $birokratCount = $getDistinctUserCountByCategories(['Birokrat', 'Birokrasi']);
        $akademisiCount = $getDistinctUserCountByCategories(['Akademisi']);

        $participantDistribution = [
            ['category' => 'Professional', 'count' => (int) $profCount, 'color' => '#7c72ff'],
            ['category' => 'Bisnis',       'count' => (int) $bisnisCount, 'color' => '#ff8b85'],
            ['category' => 'Birokrat',     'count' => (int) $birokratCount, 'color' => '#38bdf8'],
            ['category' => 'Akademisi',    'count' => (int) $akademisiCount, 'color' => '#fb923c'],
        ];

        // 5. Statistik Verifikasi Antrean Berkas (Pengajuan, Pendaftaran, Hasil)
        $pengajuanCounts = [
            'menunggu'  => PengajuanAktivitas::where('status', 'menunggu')->count(),
            'disetujui' => PengajuanAktivitas::where('status', 'disetujui')->count(),
            'ditolak'   => PengajuanAktivitas::where('status', 'ditolak')->count(),
        ];

        $pendaftaranCounts = [
            'menunggu'  => PendaftaranAktivitas::where('status', 'menunggu')->count(),
            'disetujui' => PendaftaranAktivitas::where('status', 'disetujui')->count(),
            'ditolak'   => PendaftaranAktivitas::where('status', 'ditolak')->count(),
        ];

        $hasilCounts = [
            'menunggu'  => HasilAktivitas::where('status', 'menunggu')->count(),
            'disetujui' => HasilAktivitas::where('status', 'disetujui')->count(),
            'ditolak'   => HasilAktivitas::where('status', 'ditolak')->count(),
        ];

        $verificationStats = [
            'menunggu'  => $pengajuanCounts['menunggu'] + $pendaftaranCounts['menunggu'] + $hasilCounts['menunggu'],
            'disetujui' => $pengajuanCounts['disetujui'] + $pendaftaranCounts['disetujui'] + $hasilCounts['disetujui'],
            'ditolak'   => $pengajuanCounts['ditolak'] + $pendaftaranCounts['ditolak'] + $hasilCounts['ditolak'],
            'detail'    => [
                'pengajuan'   => $pengajuanCounts,
                'pendaftaran' => $pendaftaranCounts,
                'hasil'       => $hasilCounts,
            ],
        ];

        return Inertia::render('dashboard/admin/Dashboard', [
            'pengajuanAktivitas'      => $pengajuanAktivitas,
            'pendaftaranAktivitas'    => $pendaftaranAktivitas,
            'hasilAktivitas'          => $hasilAktivitas,
            'participantDistribution' => $participantDistribution,
            'verificationStats'       => $verificationStats,
            'totalMahasiswa'          => $totalMahasiswa,
            'availableAngkatans'      => $availableAngkatans,
            'selectedAngkatan'        => $selectedAngkatan,
        ]);
    }
}
