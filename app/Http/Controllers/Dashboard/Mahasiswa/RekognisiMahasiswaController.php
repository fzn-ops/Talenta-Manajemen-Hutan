<?php

namespace App\Http\Controllers\Dashboard\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Rekognisi;
use App\Services\RekognisiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RekognisiMahasiswaController extends Controller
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
            'sort'      => $request->input('sort', 'updated_at'),
            'direction' => $request->input('direction', 'desc'),
            'per_page'  => (int) $request->input('per_page', 9),
        ];

        $rekognisiData = $this->rekognisiService->getMahasiswaRekognisi(
            Auth::id(),
            $filters,
            $filters['per_page']
        );

        $summary = $this->rekognisiService->getMahasiswaSummary(Auth::id());

        return Inertia::render('dashboard/mahasiswa/Rekognisi', [
            'rekognisiData' => $rekognisiData,
            'filters'       => $filters,
            'summary'       => $summary,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kegiatan'    => 'required|string|max:255',
            'bidang'           => ['required', Rule::in(RekognisiService::BIDANG_OPTIONS)],
            'kategori'         => ['required', Rule::in(RekognisiService::KATEGORI_OPTIONS)],
            'deskripsi'        => 'required|string',
            'bukti_sertifikat' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'nama_kegiatan.required'    => 'Nama kegiatan wajib diisi.',
            'bidang.required'           => 'Bidang rekognisi wajib dipilih.',
            'kategori.required'         => 'Kategori tingkat wajib dipilih.',
            'deskripsi.required'        => 'Deskripsi kegiatan wajib diisi.',
            'bukti_sertifikat.required' => 'Bukti sertifikat wajib diunggah.',
            'bukti_sertifikat.mimes'    => 'Format bukti sertifikat harus JPG, PNG, WEBP, atau PDF.',
            'bukti_sertifikat.max'      => 'Ukuran file bukti sertifikat maksimal 5 MB.',
        ]);

        $this->rekognisiService->createRekognisi(
            Auth::id(),
            $validated,
            $request->file('bukti_sertifikat')
        );

        return redirect()->back()->with('success', 'Data rekognisi berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $rekognisi = Rekognisi::where('id', $id)
            ->where('id_user', Auth::id())
            ->firstOrFail();

        $validated = $request->validate([
            'nama_kegiatan'    => 'required|string|max:255',
            'bidang'           => ['required', Rule::in(RekognisiService::BIDANG_OPTIONS)],
            'kategori'         => ['required', Rule::in(RekognisiService::KATEGORI_OPTIONS)],
            'deskripsi'        => 'required|string',
            'bukti_sertifikat' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'bidang.required'        => 'Bidang rekognisi wajib dipilih.',
            'kategori.required'      => 'Kategori tingkat wajib dipilih.',
            'deskripsi.required'     => 'Deskripsi kegiatan wajib diisi.',
            'bukti_sertifikat.mimes' => 'Format bukti sertifikat harus JPG, PNG, WEBP, atau PDF.',
            'bukti_sertifikat.max'   => 'Ukuran file bukti sertifikat maksimal 5 MB.',
        ]);

        $this->rekognisiService->updateRekognisi(
            $rekognisi,
            $validated,
            $request->file('bukti_sertifikat')
        );

        return redirect()->back()->with('success', 'Data rekognisi berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $rekognisi = Rekognisi::where('id', $id)
            ->where('id_user', Auth::id())
            ->firstOrFail();

        $this->rekognisiService->deleteRekognisi($rekognisi);

        return redirect()->back()->with('success', 'Data rekognisi berhasil dihapus.');
    }
}
