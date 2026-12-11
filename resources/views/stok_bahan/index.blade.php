@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Stok Bahan Baku</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
            <li class="breadcrumb-item active">Stok Bahan Baku</li>
        </ol>
    </div>
</div>
@endsection

@section('content')
@php
    $userRole = auth()->user()->role ?? '';
@endphp

<div class="card card-primary card-outline">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Data Transaksi Stok Bahan Baku</h3>
        @if(in_array($userRole, ['admin', 'gudang']))
        <div class="card-tools">
            <a href="{{ route('stok-bahan.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus mr-1"></i> Tambah Stok Bahan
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
        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle mr-1"></i> {{ session('warning') }}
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

        @if(isset($bahanMenipis) && $bahanMenipis->count() > 0)
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <h5><i class="icon fas fa-exclamation-triangle"></i> Peringatan Stok Menipis (Segera Belanja)!</h5>
                <p class="mb-1">Bahan berikut memiliki <strong>sisa stok di bawah rata-rata pemakaian harian</strong>:</p>
                <ul class="mb-0 pl-3">
                    @foreach($bahanMenipis as $item)
                        @php $unit = $item->satuan->singkatan ?? ''; @endphp
                        <li>
                            <strong>{{ $item->nama_bahan }}</strong> — Sisa Stok: <strong>{{ number_format($item->total_stok_tersedia, 2, ',', '.') }} {{ $unit }}</strong>
                            (Rata-rata pemakaian harian: {{ number_format($item->rata_rata_pemakaian_harian, 2, ',', '.') }} {{ $unit }}/hari)
                        </li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <div class="table-responsive">
            <table id="tabelStokBahan" class="table table-bordered table-hover table-sm w-100">
                <thead class="thead-light text-center">
                    <tr>
                        <th style="width: 35px;">No</th>
                        <th>Bahan & Supplier</th>
                        <th>Tgl Beli / Prod.</th>
                        <th>Tgl Expired</th>
                        <th>Jumlah / Sisa / Terpakai</th>
                        <th>Harga Beli & /Gram</th>
                        <th>Status Expired</th>
                        <th>Nota</th>
                        @if($userRole === 'admin')
                            <th style="width: 85px;">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($stokBahans as $index => $stok)
                        @php
                            $satuan = $stok->bahan->satuan->singkatan ?? '';
                            $jumlahAwal = (float) ($stok->jumlah ?? 0);
                            $sisaBatch = (float) ($stok->sisa_stok ?? $jumlahAwal);
                            $terpakaiBatch = max(0, $jumlahAwal - $sisaBatch);
                            $hargaRataGram = (float) ($stok->bahan->harga_rata_rata ?? 0);
                        @endphp
                        <tr>
                            <td class="text-center align-middle">{{ $index + 1 }}</td>
                            <td class="align-middle">
                                <span class="font-weight-bold d-block">{{ $stok->bahan->nama_bahan ?? '-' }}</span>
                                <small class="text-muted"><i class="fas fa-truck mr-1"></i>{{ $stok->supplier->nama_supplier ?? '-' }}</small>
                            </td>
                            <td class="text-center align-middle">
                                <span class="d-block">{{ \Carbon\Carbon::parse($stok->tanggal_transaksi)->format('d-m-Y') }}</span>
                                <small class="text-muted">Prod: {{ $stok->tanggal_produksi ? \Carbon\Carbon::parse($stok->tanggal_produksi)->format('d-m-Y') : '-' }}</small>
                            </td>
                            <td class="text-center align-middle">
                                {{ $stok->tanggal_expired ? \Carbon\Carbon::parse($stok->tanggal_expired)->format('d-m-Y') : 'Tanpa Expired' }}
                            </td>
                            <td class="text-right align-middle">
                                <span class="font-weight-bold d-block">
                                    Sisa: {{ number_format($sisaBatch, 2, ',', '.') }}
                                    <span class="badge badge-info">{{ $satuan }}</span>
                                </span>
                                <small class="text-muted d-block">Awal: {{ number_format($jumlahAwal, 2, ',', '.') }} {{ $satuan }}</small>
                                <small class="text-secondary d-block">Terpakai: {{ number_format($terpakaiBatch, 2, ',', '.') }} {{ $satuan }}</small>
                            </td>
                            <td class="text-right align-middle">
                                <span class="font-weight-bold d-block">Rp {{ number_format($stok->harga_beli, 0, ',', '.') }}</span>
                                @if($hargaRataGram > 0)
                                    <small class="text-success font-weight-bold">Rp {{ number_format($hargaRataGram, 2, ',', '.') }}/gr</small>
                                @else
                                    <small class="text-muted">Belum ada harga/gr</small>
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                @if(!$stok->tanggal_expired)
                                    <span class="badge badge-secondary">Non-Expired</span>
                                @else
                                    @php
                                        $sisaHari = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($stok->tanggal_expired)->startOfDay(), false);
                                    @endphp
                                    @if($sisaHari < 0)
                                        <span class="badge badge-danger">Expired ({{ abs($sisaHari) }} hr lalu)</span>
                                    @elseif($sisaHari <= $stok->batas_notif_expired)
                                        <span class="badge badge-warning">Hampir Exp ({{ $sisaHari }} hr)</span>
                                    @else
                                        <span class="badge badge-success">Aman ({{ $sisaHari }} hr)</span>
                                    @endif
                                @endif
                            </td>
                            <td class="text-center align-middle">
                                @if($stok->bukti_nota)
                                    <a href="{{ asset('storage/' . $stok->bukti_nota) }}" target="_blank" class="btn btn-info btn-xs" title="Lihat Bukti Nota">
                                        <i class="fas fa-file-invoice"></i> Nota
                                    </a>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            @if($userRole === 'admin')
                            <td class="text-center align-middle text-nowrap">
                                <a href="{{ route('stok-bahan.edit', $stok) }}" class="btn btn-warning btn-xs" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('stok-bahan.destroy', $stok) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus stok ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-xs" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                            @endif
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
        $('#tabelStokBahan').DataTable({
            responsive: true,
            autoWidth: false,
            language: {
                emptyTable: "Belum ada data stok bahan. Silakan tambah stok baru."
            }
        });
    });
</script>
@endpush