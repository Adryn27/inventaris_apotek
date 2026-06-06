<?php

namespace App\Http\Controllers;

use App\Models\Kriteria;
use App\Models\Obat;
use Illuminate\Http\Request;
use App\Services\SawService;

class SawController extends Controller
{
    protected $sawService;

    public function __construct(SawService $sawService)
    {
        $this->sawService = $sawService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $obat = Obat::withSum('detailPenjualan as total_terjual', 'jumlah')
                ->orderBy('nilai_saw', 'desc')
                ->paginate(15);
                
        $bobot = Kriteria::first();

        return view('backend.layout.v_analisis.index', [
            'judul' => 'Analisis SAW',
            'index' => $obat,
            'saw'   => $bobot,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'c1_volume' => 'required|numeric|min:0|max:1',
            'c2_frekuensi' => 'required|numeric|min:0|max:1',
            'c3_rasio' => 'required|numeric|min:0|max:1',
            'c4_revenue' => 'required|numeric|min:0|max:1',
        ]);

        $totalBobot = $request->c1_volume + $request->c2_frekuensi + $request->c3_rasio + $request->c4_revenue;

        if (number_format($totalBobot, 2) != 1.00) {
            return redirect()->back()->with('error', "Gagal! Total akumulasi bobot kriteria harus bernilai tepat 1.00 (100%). Inputan Anda saat ini berjumlah: {$totalBobot}");
        }

        Kriteria::where('id', 1)->update([
            'c1_volume' => $request->c1_volume,
            'c2_frekuensi' => $request->c2_frekuensi,
            'c3_rasio' => $request->c3_rasio,
            'c4_revenue' => $request->c4_revenue,
        ]);

        return redirect()->back()->with('success', 'Bobot kriteria berhasil diperbarui! Silakan jalankan ulang algoritma untuk memperbarui rangking.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function proses()
    {
        $this->sawService->calculateSAW();
        return redirect()->back()->with('success', 'Algoritma SAW berhasil dijalankan! Nilai prioritas inventaris obat telah disinkronkan.');
    }
}
