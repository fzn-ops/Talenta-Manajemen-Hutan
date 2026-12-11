<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rekognisi;
use App\Services\RekognisiService;
use App\Services\RekognisiXlsxExporter;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RekognisiAdminController extends Controller
{
    protected RekognisiService $rekognisiService;
    protected RekognisiXlsxExporter $xlsxExporter;

    public function __construct(RekognisiService $rekognisiService, RekognisiXlsxExporter $xlsxExporter)
    {
        $this->rekognisiService = $rekognisiService;
        $this->xlsxExporter = $xlsxExporter;
    }

    public function index(Request $request)
    {
        $filters = [
            'search'    => $request->input('search'),
            'bidang'    => $request->input('bidang'),
            'kategori'  => $request->input('kategori'),
            'angkatan'  => $request->input('angkatan'),
            'sort'      => $request->input('sort', 'updated_at'),
            'direction' => $request->input('direction', 'desc'),
            'per_page'  => (int) $request->input('per_page', 10),
        ];

        $rekognisiData = $this->rekognisiService->getAdminRekognisi(
            $filters,
            $filters['per_page']
        );

        $availableAngkatans = $this->rekognisiService->getAvailableAngkatans();
        $chartData = $this->rekognisiService->getAdminChartData($filters);

        return Inertia::render('dashboard/admin/Rekognisi', [
            'rekognisiData'      => $rekognisiData,
            'filters'            => $filters,
            'availableAngkatans' => $availableAngkatans,
            'chartData'          => $chartData,
        ]);
    }

    public function export(Request $request)
    {
        $filters = [
            'search'   => $request->input('search'),
            'bidang'   => $request->input('bidang'),
            'kategori' => $request->input('kategori'),
            'angkatan' => $request->input('angkatan'),
        ];

        $items = $this->rekognisiService->getAdminRekognisiForExport($filters);

        $bidangLabels = [
            'kompetisi'        => 'Kompetisi',
            'pengakuan'        => 'Pengakuan',
            'penghargaan'      => 'Penghargaan',
            'organisasi'       => 'Organisasi',
            'hasil_karya'      => 'Hasil Karya',
            'kewirausahaan'    => 'Kewirausahaan',
            'aksi_kemanusiaan' => 'Aksi Kemanusiaan',
        ];

        $kategoriLabels = [
            'internasional' => 'Internasional',
            'regional'      => 'Regional',
            'nasional'      => 'Nasional',
            'provinsi'      => 'Provinsi',
            'lokal_pt'      => 'Lokal / PT',
        ];

        $rows = [];
        foreach ($items as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item->user?->nama ?? '-',
                $item->user?->nim ?? '-',
                $item->user?->angkatan ? (string) $item->user->angkatan : '-',
                $item->nama_kegiatan,
                $bidangLabels[$item->bidang] ?? $item->bidang,
                $kategoriLabels[$item->kategori] ?? $item->kategori,
                $item->deskripsi,
                $item->created_at?->format('d-m-Y H:i') ?? '-',
            ];
        }

        $filterNotes = [];
        if (!empty($filters['bidang'])) {
            $filterNotes[] = 'Bidang: ' . ($bidangLabels[$filters['bidang']] ?? $filters['bidang']);
        }
        if (!empty($filters['kategori'])) {
            $filterNotes[] = 'Tingkat: ' . ($kategoriLabels[$filters['kategori']] ?? $filters['kategori']);
        }
        if (!empty($filters['angkatan'])) {
            $filterNotes[] = 'Angkatan: ' . $filters['angkatan'];
        }
        if (!empty($filters['search'])) {
            $filterNotes[] = 'Pencarian: "' . $filters['search'] . '"';
        }

        $subtitle = 'Diekspor pada ' . now()->format('d/m/Y H:i')
            . ' | Total Data: ' . count($rows)
            . (count($filterNotes) ? ' | Filter: ' . implode(', ', $filterNotes) : ' | Semua Data');

        $tempPath = $this->xlsxExporter->generateTempFile($rows, $subtitle);
        $filename = 'rekognisi-mahasiswa-' . now()->format('Y-m-d') . '.xlsx';

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function destroy($id)
    {
        $rekognisi = Rekognisi::findOrFail($id);
        $this->rekognisiService->deleteRekognisi($rekognisi);

        return redirect()->back()->with('success', 'Data rekognisi berhasil dihapus.');
    }
}
