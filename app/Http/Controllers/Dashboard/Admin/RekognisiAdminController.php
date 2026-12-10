<?php

namespace App\Http\Controllers\Dashboard\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rekognisi;
use App\Services\RekognisiService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RekognisiAdminController extends Controller
{
    protected RekognisiService $rekognisiService;

    public function __construct(RekognisiService $rekognisiService)
    {
        $this->rekognisiService = $rekognisiService;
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

        return Inertia::render('dashboard/admin/Rekognisi', [
            'rekognisiData'      => $rekognisiData,
            'filters'            => $filters,
            'availableAngkatans' => $availableAngkatans,
        ]);
    }

    public function destroy($id)
    {
        $rekognisi = Rekognisi::findOrFail($id);
        $this->rekognisiService->deleteRekognisi($rekognisi);

        return redirect()->back()->with('success', 'Data rekognisi berhasil dihapus.');
    }
}
