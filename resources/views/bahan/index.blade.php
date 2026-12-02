@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Master Bahan Baku</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
            <li class="breadcrumb-item active">Master Bahan Baku</li>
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
        <h3 class="card-title font-weight-bold">Master Data Bahan Baku</h3>
        @if(in_array($userRole, ['admin', 'gudang']))
        <div class="card-tools">
            <a href="{{ route('bahan.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus mr-1"></i> Tambah Bahan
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

        @if(isset($bahanMenipis) && $bahanMenipis->count() > 0)
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <h5><i class="icon fas fa-exclamation-triangle"></i> Peringatan Stok Menipis (Segera Belanja)!</h5>
                <p class="mb-1">Bahan berikut memiliki <strong>sisa stok di bawah rata-rata pemakaian harian</strong>:</p>
                <ul class="mb-0 pl-3">
                    @foreach($bahanMenipis as $item)
                        @php $unit = $item->satuan->singkatan ?? ''; @endphp
                        <li>
                            <strong>{{ $item->nama_bahan }}</strong> — Sisa Stok: <strong>{{ number_format($item->total_stok_tersedia, 2) }} {{ $unit }}</strong>
                            (Rata-rata pemakaian harian: {{ number_format($item->rata_rata_pemakaian_harian, 2) }} {{ $unit }}/hari)
                        </li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <table id="tabelBahan" class="table table-bordered table-hover dt-responsive nowrap" style="width:100%">
            <thead class="thead-light">
                <tr>
                    <th style="width: 50px;">No</th>
                    <th>Nama Bahan</th>
                    <th>Satuan Beli</th>
                    <th>Kadaluarsa Normatif</th>
                    <th>Sisa Stok</th>
                    <th>Harga Rata-Rata / Gram</th>
                    <th>Rata-Rata Pakai/Hari</th>
                    @if($userRole === 'admin')
                        <th style="width: 120px;" class="text-center">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($bahans as $index => $bahan)
                @php
                    $singkatan = $bahan->satuan->singkatan ?? '';
                    $sisaStok = $bahan->total_stok_tersedia;
                    $rataPakai = $bahan->rata_rata_pemakaian_harian;
                    $menipis = $bahan->is_stok_menipis;
                    $hargaRataRata = (float) ($bahan->harga_rata_rata ?? 0);
                @endphp
                <tr class="{{ $menipis ? 'table-warning' : '' }}">
                    <td>{{ $index + 1 }}</td>
                    <td>
                        {{ $bahan->nama_bahan }}
                        @if($menipis)
                            <span class="badge badge-danger ml-1" title="Sisa stok di bawah rata-rata pemakaian harian">
                                <i class="fas fa-exclamation-circle"></i> Segera Belanja
                            </span>
                        @endif
                    </td>
                    <td>
                        {{ $bahan->satuan->nama_satuan ?? '-' }}
                        <span class="badge badge-info">{{ $singkatan }}</span>
                    </td>
                    <td>{{ $bahan->masa_kadaluarsa_hari ?? 30 }} Hari</td>
                    <td>
                        <strong class="{{ $menipis ? 'text-danger' : 'text-dark' }}">
                            {{ number_format($sisaStok, 2) }} {{ $singkatan }}
                        </strong>
                    </td>
                    <td>
                        @if($hargaRataRata > 0)
                            <span class="badge badge-success px-2 py-1" style="font-size: 0.85rem;">
                                Rp {{ number_format($hargaRataRata, 2, ',', '.') }}/gr
                            </span>
                        @else
                            <span class="text-muted small">Belum ada harga</span>
                        @endif
                    </td>
                    <td>
                        @if($rataPakai > 0)
                            {{ number_format($rataPakai, 2) }} {{ $singkatan }}/hari
                        @else
                            <span class="text-muted small">Belum ada pemakaian</span>
                        @endif
                    </td>
                    @if($userRole === 'admin')
                    <td class="text-center">
                        @if($bahan->stok_bahans_count == 0)
                            <a href="{{ route('bahan.edit', $bahan) }}" class="btn btn-warning btn-sm" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('bahan.destroy', $bahan) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus bahan ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        @else
                            <span class="text-muted small">Digunakan</span>
                        @endif
                    </td>
                    @endif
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
        $('#tabelBahan').DataTable({
            responsive: true,
            autoWidth: false,
            language: {
                emptyTable: "Belum ada data bahan baku."
            }
        });
    });
</script>
@endpush