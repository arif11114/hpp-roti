@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Transaksi Produksi</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
            <li class="breadcrumb-item active">Transaksi Produksi</li>
        </ol>
    </div>
</div>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">
            Riwayat Produksi Roti
            <span class="badge badge-info ml-2">Hari Ini: {{ $produksiHariIni }}x Produksi</span>
        </h3>
        @if(in_array(auth()->user()->role, ['admin', 'produksi']))
        <div class="card-tools">
            <a href="{{ route('produksi.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus mr-1"></i> Mulai Produksi Baru
            </a>
        </div>
        @endif
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <div class="table-responsive">
            <table id="table-produksi" class="table table-bordered table-hover table-sm w-100">
                <thead class="thead-light text-center">
                    <tr>
                        <th style="width: 40px;">No</th>
                        <th>Kode Otomatis</th>
                        <th>Tanggal</th>
                        <th>Jenis Roti & Hasil</th>
                        <th>Bahan Terpakai</th>
                        <th>Total HPP</th>
                        <th>HPP / Pcs</th>
                        <th>PIC</th>
                        <th style="width: 130px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($produksis as $index => $item)
                    <tr>
                        <td class="text-center align-middle">{{ $index + 1 }}</td>
                        <td class="text-center align-middle"><span class="badge badge-secondary">{{ $item->kode_produksi }}</span></td>
                        <td class="text-center align-middle">{{ \Carbon\Carbon::parse($item->tanggal_produksi)->format('d-m-Y') }}</td>
                        <td class="align-middle">
                            <span class="font-weight-bold d-block">{{ $item->produk->nama_produk ?? '-' }}</span>
                            <span class="badge badge-info">{{ $item->total_unit_hasil }} pcs</span>
                        </td>
                        <td class="align-middle">
                            <small class="text-muted">
                                {{ $item->details->groupBy('id_bahan')->map(function($group) {
                                    $first = $group->first();
                                    $total = $group->sum('jumlah_terpakai');
                                    return ($first->bahan->nama_bahan ?? '') . ' (' . number_format($total, 2, ',', '.') . ' ' . ($first->bahan->satuan->singkatan ?? '') . ')';
                                })->implode(', ') }}
                            </small>
                        </td>
                        <td class="text-right align-middle">Rp {{ number_format($item->total_hpp, 0, ',', '.') }}</td>
                        <td class="text-right align-middle font-weight-bold text-primary">Rp {{ number_format($item->hpp_per_unit, 0, ',', '.') }}</td>
                        <td class="text-center align-middle">{{ $item->user->name ?? '-' }}</td>
                        <td class="text-center align-middle text-nowrap">
                            <a href="{{ route('produksi.show', $item) }}" class="btn btn-info btn-xs">Rincian HPP</a>
                            @if(auth()->user()->role === 'admin')
                                <form action="{{ route('produksi.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Batalkan transaksi produksi ini dan kembalikan stok ke gudang?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-xs">Batal</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#table-produksi').DataTable({
            responsive: true,
            autoWidth: false,
            language: {
                emptyTable: "Belum ada transaksi produksi."
            }
        });
    });
</script>
@endpush