@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Tambah Jenis Roti</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('produk.index') }}">Data Produk</a></li>
            <li class="breadcrumb-item active">Tambah</li>
        </ol>
    </div>
</div>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header">
        <h5 class="card-title font-weight-bold mb-0">Form Katalog Jenis Roti</h5>
    </div>
    <form action="{{ route('produk.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0 pl-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Kode Produk <small class="text-muted">(Otomatis)</small></label>
                        <input type="text" class="form-control bg-light font-weight-bold text-primary"
                            value="{{ $kodeOtomatis }}" readonly>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="form-group">
                        <label for="nama_produk">Nama Jenis Roti <span class="text-danger">*</span></label>
                        <input type="text" name="nama_produk" id="nama_produk" class="form-control"
                            value="{{ old('nama_produk') }}" placeholder="Contoh: Roti Cokelat Lumer" required>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="harga_jual">Estimasi Harga Jual / Pcs (Rp)</label>
                        <input type="number" name="harga_jual" id="harga_jual" class="form-control"
                            min="0" value="{{ old('harga_jual', 0) }}" placeholder="Contoh: 8000">
                    </div>
                </div>
            </div>

            <div class="form-group mb-0">
                <label for="keterangan">Keterangan <small class="text-muted">(Opsional)</small></label>
                <input type="text" name="keterangan" id="keterangan" class="form-control"
                    value="{{ old('keterangan') }}" placeholder="Varian rasa atau ukuran roti">
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between">
            <a href="{{ route('produk.index') }}" class="btn btn-secondary">Kembali</a>
            <button type="submit" class="btn btn-primary font-weight-bold">
                <i class="fas fa-save mr-1"></i> Simpan Jenis Roti
            </button>
        </div>
    </form>
</div>
@endsection