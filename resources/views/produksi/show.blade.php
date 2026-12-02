@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Rincian HPP Produksi: {{ $produksi->kode_produksi }}</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('produksi.index') }}">Transaksi Produksi</a></li>
            <li class="breadcrumb-item active">Rincian</li>
        </ol>
    </div>
</div>
@endsection

@section('content')
<div class="row">
    <div class="col-md-5">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h5 class="card-title font-weight-bold mb-0">Ringkasan Biaya & Adonan</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless">
                    <tr>
                        <th style="width: 45%;">Kode Produksi</th>
                        <td>: <span class="badge badge-secondary">{{ $produksi->kode_produksi }}</span></td>
                    </tr>
                    <tr>
                        <th>Tanggal Produksi</th>
                        <td>: {{ \Carbon\Carbon::parse($produksi->tanggal_produksi)->format('d-m-Y') }}</td>
                    </tr>
                    <tr>
                        <th>Total Berat Adonan</th>
                        <td>: <strong>{{ number_format($produksi->total_gram_adonan, 0, ',', '.') }} gram</strong> ({{ number_format($produksi->total_gram_adonan / 1000, 2, ',', '.') }} kg)</td>
                    </tr>
                    <tr>
                        <th>Total Biaya Bahan</th>
                        <td>: Rp {{ number_format($produksi->total_biaya_bahan, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th>Biaya Operasional</th>
                        <td>: Rp {{ number_format($produksi->total_biaya_operasional, 0, ',', '.') }}</td>
                    </tr>
                    <tr class="border-top">
                        <th>Total HPP Keseluruhan</th>
                        <td>: <strong class="text-primary">Rp {{ number_format($produksi->total_hpp, 0, ',', '.') }}</strong></td>
                    </tr>
                    <tr>
                        <th>PIC Produksi</th>
                        <td>: {{ $produksi->user->name ?? '-' }}</td>
                    </tr>
                </table>
                <a href="{{ route('produksi.index') }}" class="btn btn-secondary btn-sm mt-2">Kembali</a>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card card-success card-outline">
            <div class="card-header">
                <h5 class="card-title font-weight-bold mb-0">Hasil Jenis Roti & Perbandingan Harga Jual</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Jenis Roti</th>
                                <th class="text-center">Jumlah Jadi</th>
                                <th class="text-right">Alokasi HPP</th>
                                <th class="text-right">HPP / Pcs</th>
                                <th class="text-right">Harga Jual</th>
                                <th class="text-right">Margin / Pcs</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($produksi->hasils as $hasil)
                            @php
                                $hargaJual = $hasil->produk->harga_jual ?? 0;
                                $margin = $hargaJual - $hasil->hpp_per_unit;
                            @endphp
                            <tr>
                                <td class="font-weight-bold">{{ $hasil->produk->nama_produk ?? '-' }}</td>
                                <td class="text-center">{{ $hasil->jumlah_unit }} pcs</td>
                                <td class="text-right">Rp {{ number_format($hasil->alokasi_hpp, 0, ',', '.') }}</td>
                                <td class="text-right font-weight-bold text-primary">Rp {{ number_format($hasil->hpp_per_unit, 0, ',', '.') }}</td>
                                <td class="text-right">Rp {{ number_format($hargaJual, 0, ',', '.') }}</td>
                                <td class="text-right font-weight-bold {{ $margin >= 0 ? 'text-success' : 'text-danger' }}">
                                    Rp {{ number_format($margin, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card card-warning card-outline">
            <div class="card-header">
                <h5 class="card-title font-weight-bold mb-0">Rincian Pemakaian Bahan (Pemotongan Stok FEFO)</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Bahan Baku</th>
                                <th>Supplier & Batch</th>
                                <th class="text-right">Terpakai (Gram)</th>
                                <th class="text-right">Potong Gudang</th>
                                <th class="text-right">Subtotal Biaya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($produksi->details as $det)
                            <tr>
                                <td class="font-weight-bold">{{ $det->bahan->nama_bahan ?? '-' }}</td>
                                <td>
                                    <small class="d-block">{{ $det->stokBahan->supplier->nama_supplier ?? '-' }}</small>
                                    <small class="text-muted">Exp: {{ $det->stokBahan->tanggal_expired ? \Carbon\Carbon::parse($det->stokBahan->tanggal_expired)->format('d-m-Y') : 'Non-Exp' }}</small>
                                </td>
                                <td class="text-right text-primary font-weight-bold">{{ number_format($det->jumlah_gram, 1, ',', '.') }} gr</td>
                                <td class="text-right">{{ number_format($det->jumlah_terpakai, 3, ',', '.') }} {{ $det->bahan->satuan->singkatan ?? '' }}</td>
                                <td class="text-right font-weight-bold">Rp {{ number_format($det->subtotal_biaya, 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection