@extends('backend.layout.app')

@section('content')
<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold">{{ $judul }}</h3>
            <p class="text-muted small">Monitoring Inventaris & Pengambilan Keputusan</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBobot">
                <i class="fas fa-sliders-h me-1"></i> Atur Bobot
            </button>
            <form action="{{ route('backend.analysis.process') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-sync-alt me-1"></i> Hitung Ulang SPK</button>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 fw-bold">
                    <i class="fas fa-chart-line me-2 text-primary"></i>Ranking & Detail Inventaris
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase small text-muted text-center">
                            <tr>
                                <th>Rank</th>
                                <th class="text-start">Obat</th>
                                <th>Terjual</th>
                                <th>Stok</th>
                                <th>Skor</th>
                                <th>Status</th>
                                <th>Kategori</th>
                            </tr>
                        </thead>
                        <tbody class="text-center">
                            @foreach($index as $row)
                            @php
                                $rasio = $row->stok_maksimal > 0 ? ($row->stok / $row->stok_maksimal) : 0;
                                $isKritis = ($rasio <= 0.25);
                                $isFastMoving = ($row->nilai_saw >= 0.6);
                            @endphp
                            <tr style="font-size: 14px;">
                                <td class="fw-bold text-muted">#{{ $loop->iteration }}</td>
                                <td class="text-start">
                                    <div class="fw-bold text-dark">{{ $row->nama_obat }}</div>
                                    <small class="text-muted font-monospace">{{ $row->kode_obat }}</small>
                                </td>
                                <td>{{ number_format($row->detailPenjualan->sum('jumlah')) }}</td>
                                <td class="fw-bold">{{ $row->stok }} <small class="text-muted">/{{ $row->stok_maksimal }}</small></td>
                                <td class="fw-bold text-primary">{{ number_format($row->nilai_saw, 3) }}</td>
                                <td>
                                    @if($isKritis)
                                        <span class="badge bg-danger rounded-pill">Kritis</span>
                                    @else
                                        <span class="badge bg-success rounded-pill">Aman</span>
                                    @endif
                                </td>
                                <td>
                                    @if($isFastMoving)
                                        <span class="badge bg-warning text-dark">Fast-Moving</span>
                                    @else
                                        <span class="badge bg-light text-secondary border">Slow</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 bg-light">
                <div class="card-header bg-white py-3 fw-bold text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>Butuh Restock (Stok Kritis)
                </div>
                <div class="card-body p-2">
                    @forelse($index->filter(fn($item) => ($item->stok_maksimal > 0 ? ($item->stok / $item->stok_maksimal) : 0) <= 0.25) as $kritis)
                    <div class="card border-0 shadow-sm mb-2">
                        <div class="card-body p-3">
                            <h6 class="fw-bold mb-1">{{ $kritis->nama_obat }}</h6>
                            <div class="text-danger small fw-bold mb-2">Sisa Stok: {{ $kritis->stok }} pcs</div>
                            <button class="btn btn-sm btn-outline-danger w-100">Hubungi Supplier</button>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-4 text-muted small">
                        <i class="fas fa-check-circle fa-2x mb-2 text-success"></i><br>
                        Semua stok aman.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalBobot" tabindex="-1">
    </div>
@endsection