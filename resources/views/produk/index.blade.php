@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Master Produk & Resep</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
            <li class="breadcrumb-item active">Master Produk & Resep</li>
        </ol>
    </div>
</div>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Daftar Produk & Komposisi Resep</h3>
        <div class="card-tools">
            <a href="{{ route('produk.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus mr-1"></i> Tambah Produk
            </a>
        </div>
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

        <table id="tabelProduk" class="table table-bordered table-hover dt-responsive nowrap" style="width:100%">
            <thead class="thead-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Kode</th>
                    <th>Nama Produk</th>
                    <th>Porsi/Batch</th>
                    <th>Biaya Operasional</th>
                    <th>Harga Jual</th>
                    <th>Komposisi Resep</th>
                    <th style="width: 140px;" class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($produks as $index => $produk)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td><span class="badge badge-secondary">{{ $produk->kode_produk }}</span></td>
                    <td class="font-weight-bold">{{ $produk->nama_produk }}</td>
                    <td>{{ $produk->porsi_per_batch }} Unit</td>
                    <td>Rp {{ number_format($produk->biaya_operasional, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}</td>
                    <td>
                        <ul class="mb-0 pl-3 small">
                            @foreach($produk->reseps as $resep)
                                <li>
                                    {{ $resep->bahan->nama_bahan ?? '-' }}:
                                    <strong>{{ $resep->jumlah_takaran }} {{ $resep->bahan->satuan->singkatan ?? '' }}</strong>
                                </li>
                            @endforeach
                        </ul>
                    </td>
                    <td class="text-center">
                        <a href="{{ route('produk.show', $produk) }}" class="btn btn-info btn-sm" title="Detail">
                            <i class="fas fa-eye"></i>
                        </a>
                        @if($produk->produksis_count == 0)
                            <a href="{{ route('produk.edit', $produk) }}" class="btn btn-warning btn-sm" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('produk.destroy', $produk) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#tabelProduk').DataTable({
            responsive: true,
            autoWidth: false,
            language: {
                emptyTable: "Belum ada data produk."
            }
        });
    });
</script>
@endpush