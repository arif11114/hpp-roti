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
            Riwayat Sesi Produksi Adonan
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
                        <th style="width: 35px;">No</th>
                        <th>Kode Otomatis</th>
                        <th>Tanggal</th>
                        <th>Total Adonan</th>
                        <th>Jenis Roti yang Dihasilkan</th>
                        <th>Total HPP</th>
                        <th>HPP / Pcs</th>
                        <th>PIC</th>
                        <th style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($produksis as $index => $item)
                    <tr>
                        <td class="text-center align-middle">{{ $index + 1 }}</td>
                        <td class="text-center align-middle"><span class="badge badge-secondary">{{ $item->kode_produksi }}</span></td>
                        <td class="text-center align-middle">{{ \Carbon\Carbon::parse($item->tanggal_produksi)->format('d-m-Y') }}</td>
                        <td class="text-right align-middle font-weight-bold">
                            {{ number_format($item->total_gram_adonan, 0, ',', '.') }} gr
                            <small class="d-block text-muted">({{ number_format($item->total_gram_adonan / 1000, 2, ',', '.') }} kg)</small>
                        </td>
                        <td class="align-middle">
                            @foreach($item->hasils as $hasil)
                                <span class="badge badge-primary mb-1">
                                    {{ $hasil->produk->nama_produk ?? '-' }}: {{ $hasil->jumlah_unit }} pcs
                                </span>
                            @endforeach
                        </td>
                        <td class="text-right align-middle">Rp {{ number_format($item->total_hpp, 0, ',', '.') }}</td>
                        <td class="text-right align-middle font-weight-bold text-success">Rp {{ number_format($item->hpp_per_unit, 0, ',', '.') }}</td>
                        <td class="text-center align-middle">{{ $item->user->name ?? '-' }}</td>
                        <td class="text-center align-middle text-nowrap">
                            <a href="{{ route('produksi.show', $item) }}" class="btn btn-info btn-xs">Rincian</a>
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