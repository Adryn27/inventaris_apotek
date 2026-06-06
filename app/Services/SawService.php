<?php

namespace App\Services;

use App\Models\Kriteria;
use Illuminate\Support\Facades\DB;

class SawService
{
    public function calculateSAW()
    {
        // 2. PERBAIKAN: Menggunakan Eloquent Model untuk mengambil data bobot kriteria
        $bobotDb = Kriteria::first();

        // Fallback default jika tabel konfigurasi bobot kosong
        $weights = [
            'c1' => $bobotDb ? (float) $bobotDb->c1_volume : 0.35,     // Volume Penjualan (Benefit)
            'c2' => $bobotDb ? (float) $bobotDb->c2_frekuensi : 0.25,  // Frekuensi Penjualan (Benefit)
            'c3' => $bobotDb ? (float) $bobotDb->c3_rasio : 0.15,      // Rasio Stok 50% (Cost)
            'c4' => $bobotDb ? (float) $bobotDb->c4_revenue : 0.25      // Revenue (Benefit)
        ];

        // Ambil semua data obat dari tabel asli Anda
        $obats = DB::table('obat')->get();
        if ($obats->isEmpty()) {
            return;
        }

        $matrix = [];
        
        // Inisialisasi pembagi normalisasi
        $maxC1 = 0; 
        $maxC2 = 0; 
        $minC3 = 999999; 
        $maxC4 = 0;

        // 2. Pembentukan Matriks Keputusan Mentah & Pencarian Nilai Max/Min
        foreach ($obats as $obat) {
            
            // C1: Volume Penjualan (Total Kuantitas Terjual Offline + Online)
            $volumePenjualan = (float) DB::table('detail_penjualan')
                ->where('obat_id', $obat->id)
                ->sum('jumlah');

            // C2: Frekuensi Penjualan (Seberapa Sering Obat Muncul di Transaksi)
            $frekuensiPenjualan = (float) DB::table('detail_penjualan')
                ->where('obat_id', $obat->id)
                ->count();

            // C3: Rasio Stok (Cost) -> Batas kritis restock 50% dari stok_maksimal
            $batasMinRestock = $obat->stok_maksimal > 0 ? ($obat->stok_maksimal * 0.5) : 10;
            $rasioStok = $batasMinRestock > 0 ? (float)($obat->stok / $batasMinRestock) : 0;

            // C4: Revenue (Pendapatan Total dari Subtotal Detail Penjualan)
            $revenue = (float) DB::table('detail_penjualan')
                ->where('obat_id', $obat->id)
                ->sum('subtotal');

            // Masukkan data ke matriks internal
            $matrix[$obat->id] = [
                'c1' => $volumePenjualan,
                'c2' => $frekuensiPenjualan,
                'c3' => $rasioStok,
                'c4' => $revenue
            ];

            // Cari Nilai Maksimal untuk Benefit
            if ($volumePenjualan > $maxC1) $maxC1 = $volumePenjualan;
            if ($frekuensiPenjualan > $maxC2) $maxC2 = $frekuensiPenjualan;
            if ($revenue > $maxC4) $maxC4 = $revenue;
            
            // Cari Nilai Minimal untuk Cost (C3)
            if ($rasioStok < $minC3 && $rasioStok > 0) $minC3 = $rasioStok;
        }

        // Hindari Error Division by Zero (Pembagian dengan angka 0 jika data transaksi masih kosong)
        $maxC1 = $maxC1 == 0 ? 1 : $maxC1;
        $maxC2 = $maxC2 == 0 ? 1 : $maxC2;
        $minC3 = $minC3 == 999999 ? 1 : $minC3;
        $maxC4 = $maxC4 == 0 ? 1 : $maxC4;

        // 3. Proses Normalisasi (R) & Perhitungan Nilai Preferensi Akhir (V)
        foreach ($obats as $obat) {
            $row = $matrix[$obat->id];

            // Normalisasi Kriteria Benefit: Nilai / Max
            $r1 = $row['c1'] / $maxC1;
            $r2 = $row['c2'] / $maxC2;
            $r4 = $row['c4'] / $maxC4;

            // Normalisasi Kriteria Cost: Min / Nilai
            $r3 = $row['c3'] == 0 ? 1 : ($minC3 / $row['c3']);

            // Rumus Rangking SAW: V = (r1*w1) + (r2*w2) + (r3*w3) + (r4*w4)
            $nilaiPreferensi = ($r1 * $weights['c1']) + 
                               ($r2 * $weights['c2']) + 
                               ($r3 * $weights['c3']) + 
                               ($r4 * $weights['c4']);

            // 4. Suntik/Simpan Hasil Akhir langsung ke kolom nilai_saw di tabel obat
            DB::table('obat')->where('id', $obat->id)->update([
                'nilai_saw' => $nilaiPreferensi,
                'updated_at' => now()
            ]);
        }
    }
}