@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Katalog Jenis Roti</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
            <li class="breadcrumb-item active">Data Produk</li>
        </ol>
    </div>
</div>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Daftar Jenis Roti yang Diproduksi</h3>
        @if(auth()->user()->role === 'admin')
        <div class="card-tools">
            <a href="{{ route('produk.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus mr-1"></i> Tambah Jenis Roti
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
            <table id="table-produk" class="table table-bordered table-hover table-sm w-100">
                <thead class="thead-light text-center">
                    <tr>
                        <th style="width: 40px;">No</th>
                        <th style="width: 110px;">Kode</th>
                        <th>Nama Jenis Roti</th>
                        <th style="width: 170px;">Estimasi Harga Jual</th>
                        <th>Keterangan</th>
                        <th style="width: 140px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($produks as $index => $produk)
                    <tr>
                        <td class="text-center align-middle">{{ $index + 1 }}</td>
                        <td class="text-center align-middle">
                            <span class="badge badge-secondary">{{ $produk->kode_produk }}</span>
                        </td>
                        <td class="align-middle font-weight-bold">{{ $produk->nama_produk }}</td>
                        <td class="text-right align-middle font-weight-bold text-success">
                            Rp {{ number_format($produk->harga_jual, 0, ',', '.') }}
                        </td>
                        <td class="align-middle text-muted">{{ $produk->keterangan ?: '-' }}</td>
                        <td class="text-center align-middle text-nowrap">
                            <a href="{{ route('produk.edit', $produk) }}" class="btn btn-warning btn-xs">Edit</a>
                            @if(auth()->user()->role === 'admin')
                                <form action="{{ route('produk.destroy', $produk) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus jenis roti ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-xs">Hapus</button>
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
        $('#table-produk').DataTable({
            responsive: true,
            autoWidth: false,
            language: {
                emptyTable: "Belum ada data jenis roti."
            }
        });
    });
</script>
@endpush