<?php

namespace App\Services;

use App\Models\Rekognisi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RekognisiService
{
    public const BIDANG_OPTIONS = [
        'kompetisi',
        'pengakuan',
        'penghargaan',
        'organisasi',
        'hasil_karya',
        'kewirausahaan',
        'aksi_kemanusiaan',
    ];

    public const KATEGORI_OPTIONS = [
        'internasional',
        'regional',
        'nasional',
        'provinsi',
        'lokal_pt',
    ];

    public function getMahasiswaRekognisi(int $userId, array $filters = [], int $perPage = 10)
    {
        $query = Rekognisi::where('id_user', $userId);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('nama_kegiatan', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhere('bidang', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['bidang'])) {
            $query->where('bidang', $filters['bidang']);
        }

        if (!empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
        }

        $allowedSorts = ['id', 'nama_kegiatan', 'bidang', 'kategori', 'created_at', 'updated_at'];
        $sort = in_array($filters['sort'] ?? '', $allowedSorts, true) ? $filters['sort'] : 'updated_at';
        $direction = strtolower($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sort, $direction);

        return $query->paginate($perPage)->withQueryString();
    }

    public function getMahasiswaSummary(int $userId): array
    {
        $items = Rekognisi::where('id_user', $userId)
            ->select('bidang', 'kategori')
            ->get();

        $tierRank = [
            'internasional' => 5,
            'regional'      => 4,
            'nasional'      => 3,
            'provinsi'      => 2,
            'lokal_pt'      => 1,
        ];

        $highestKategori = null;
        $highestRank = 0;
        $bidangCounts = [];

        foreach ($items as $item) {
            $b = $item->bidang;
            $bidangCounts[$b] = ($bidangCounts[$b] ?? 0) + 1;

            $rank = $tierRank[$item->kategori] ?? 0;
            if ($rank > $highestRank) {
                $highestRank = $rank;
                $highestKategori = $item->kategori;
            }
        }

        return [
            'total'            => $items->count(),
            'highest_kategori' => $highestKategori,
            'bidang_counts'    => $bidangCounts,
            'total_bidang'     => count($bidangCounts),
        ];
    }

    protected function buildAdminQuery(array $filters = [])
    {
        $query = Rekognisi::with(['user:id,nama,nim,angkatan,email']);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->where('nama_kegiatan', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('nama', 'like', "%{$search}%")
                            ->orWhere('nim', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['bidang'])) {
            $query->where('bidang', $filters['bidang']);
        }

        if (!empty($filters['kategori'])) {
            $query->where('kategori', $filters['kategori']);
        }

        if (!empty($filters['angkatan'])) {
            $angkatan = $filters['angkatan'];
            $query->whereHas('user', function ($u) use ($angkatan) {
                $u->where('angkatan', $angkatan);
            });
        }

        return $query;
    }

    public function getAdminRekognisi(array $filters = [], int $perPage = 10)
    {
        $query = $this->buildAdminQuery($filters);

        $sort = $filters['sort'] ?? 'updated_at';
        $direction = strtolower($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if ($sort === 'nama_mahasiswa') {
            $query->leftJoin('users', 'rekognisi.id_user', '=', 'users.id')
                ->select('rekognisi.*')
                ->orderBy('users.nama', $direction);
        } elseif ($sort === 'nim') {
            $query->leftJoin('users', 'rekognisi.id_user', '=', 'users.id')
                ->select('rekognisi.*')
                ->orderBy('users.nim', $direction);
        } elseif ($sort === 'angkatan') {
            $query->leftJoin('users', 'rekognisi.id_user', '=', 'users.id')
                ->select('rekognisi.*')
                ->orderBy('users.angkatan', $direction);
        } else {
            $allowedSorts = ['id', 'nama_kegiatan', 'bidang', 'kategori', 'created_at', 'updated_at'];
            $sortCol = in_array($sort, $allowedSorts, true) ? $sort : 'updated_at';
            $query->orderBy("rekognisi.{$sortCol}", $direction);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function getAdminSummary(array $filters = []): array
    {
        $baseQuery = $this->buildAdminQuery($filters);

        $totalRekognisi = (clone $baseQuery)->count();
        $totalMahasiswa = (clone $baseQuery)->distinct('id_user')->count('id_user');
        $nasionalInternasional = (clone $baseQuery)
            ->whereIn('kategori', ['internasional', 'regional', 'nasional'])
            ->count();

        $topBidangRow = (clone $baseQuery)
            ->selectRaw('bidang, COUNT(*) as total')
            ->groupBy('bidang')
            ->orderByDesc('total')
            ->first();

        return [
            'total_rekognisi'        => $totalRekognisi,
            'total_mahasiswa'        => $totalMahasiswa,
            'nasional_internasional' => $nasionalInternasional,
            'top_bidang'             => $topBidangRow?->bidang,
        ];
    }

    public function getAdminChartData(array $filters = []): array
    {
        $records = Rekognisi::leftJoin('users', 'rekognisi.id_user', '=', 'users.id')
            ->select('rekognisi.bidang', 'rekognisi.kategori', 'users.angkatan')
            ->get()
            ->map(fn($row) => [
                'bidang'   => strtolower(trim((string) $row->bidang)),
                'kategori' => strtolower(trim((string) $row->kategori)),
                'angkatan' => $row->angkatan !== null && $row->angkatan !== '' ? (string) $row->angkatan : null,
            ])
            ->values()
            ->all();

        return [
            'records' => $records,
        ];
    }

    public function getAdminRekognisiForExport(array $filters = [])
    {
        return $this->buildAdminQuery($filters)
            ->orderBy('rekognisi.created_at', 'desc')
            ->get();
    }

    public function getAvailableAngkatans(): array
    {
        return User::where('role', 'mahasiswa')
            ->whereNotNull('angkatan')
            ->distinct()
            ->orderBy('angkatan', 'desc')
            ->pluck('angkatan')
            ->map(fn($val) => (string) $val)
            ->values()
            ->all();
    }

    public function createRekognisi(int $userId, array $data, UploadedFile $file): Rekognisi
    {
        return DB::transaction(function () use ($userId, $data, $file) {
            $path = $file->store('rekognisi/sertifikat', 'public');

            return Rekognisi::create([
                'id_user'          => $userId,
                'nama_kegiatan'    => $data['nama_kegiatan'],
                'bidang'           => $data['bidang'],
                'kategori'         => $data['kategori'],
                'deskripsi'        => $data['deskripsi'],
                'bukti_sertifikat' => $path,
            ]);
        });
    }

    public function updateRekognisi(Rekognisi $rekognisi, array $data, ?UploadedFile $file = null): Rekognisi
    {
        return DB::transaction(function () use ($rekognisi, $data, $file) {
            $updateData = [
                'nama_kegiatan' => $data['nama_kegiatan'],
                'bidang'        => $data['bidang'],
                'kategori'      => $data['kategori'],
                'deskripsi'     => $data['deskripsi'],
            ];

            if ($file) {
                $oldPath = $rekognisi->bukti_sertifikat;
                $newPath = $file->store('rekognisi/sertifikat', 'public');
                $updateData['bukti_sertifikat'] = $newPath;

                if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }

            $rekognisi->update($updateData);

            return $rekognisi->fresh();
        });
    }

    public function deleteRekognisi(Rekognisi $rekognisi): void
    {
        DB::transaction(function () use ($rekognisi) {
            $oldPath = $rekognisi->bukti_sertifikat;
            $rekognisi->delete();

            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        });
    }
}
