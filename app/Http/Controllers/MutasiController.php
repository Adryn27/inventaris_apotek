<?php

namespace App\Http\Controllers;

use App\Models\Mutasi;
use App\Models\Obat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MutasiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $mutasi= Mutasi::with('obat')->latest();
        if ($request->has('filter')) {
            switch ($request->filter) {
                case '1_hari':
                    $mutasi->whereDate('created_at', now()->today());
                    break;
                case '1_minggu':
                    $mutasi->where('created_at', '>=', now()->subDays(7));
                    break;
                case '1_bulan':
                    $mutasi->where('created_at', '>=', now()->subMonth());
                    break;
                case '3_bulan':
                    $mutasi->where('created_at', '>=', now()->subMonths(3));
                    break;
                case '1_tahun':
                    $mutasi->where('created_at', '>=', now()->subYear());
                    break;
            }
        }
        $stok= $mutasi->get();
        $obat = Obat::all(); 
        return view('backend.layout.v_stock.index', [
            'judul' => 'Stock Adjustment',
            'subjudul' => 'Mutasi Stok',
            'index' => $stok,
            'obat' => $obat,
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
        $request->validate(['obat_id' => 'required', 'jumlah' => 'required|numeric', 'jenis' => 'required']);

        DB::transaction(function () use ($request) {
            $obat = Obat::findOrFail($request->obat_id);
            $stokSebelum = $obat->stok;
            
            if ($request->jenis == 'masuk') {
                $stokSesudah = $stokSebelum + $request->jumlah;
            } elseif ($request->jenis == 'keluar') {
                if ($stokSebelum < $request->jumlah) throw new \Exception("Stok tidak cukup!");
                $stokSesudah = $stokSebelum - $request->jumlah;
            } else { 
                $stokSesudah = $request->jumlah;
                $request->merge(['jumlah' => abs($stokSesudah - $stokSebelum)]);
            }

            // Simpan ke Mutasi
            Mutasi::create([
                'user_id' => Auth::id(),
                'obat_id' => $obat->id,
                'jumlah' => $request->jumlah,
                'jenis' => $request->jenis,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'catatan' => $request->catatan
            ]);

            $obat->update(['stok' => $stokSesudah]);
        });

        return back()->with('success', 'Data berhasil ditambahkan');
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
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $mutasi = Mutasi::findOrFail($id);
        
        $isLatest = Mutasi::where('obat_id', $mutasi->obat_id)->where('id', '>', $id)->exists();
        if ($isLatest) return back()->with('error', 'Hapus transaksi terbaru terlebih dahulu!');

        DB::transaction(function () use ($mutasi) {
            $obat = Obat::findOrFail($mutasi->obat_id);
            $obat->update(['stok' => $mutasi->stok_sebelum]);
            $mutasi->delete();
        });

        return back()->with('success', 'Transaksi dihapus dan stok dikembalikan.');
    }
}
