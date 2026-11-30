@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Input Produksi & AI Assistant</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('produksi.index') }}">Transaksi Produksi</a></li>
            <li class="breadcrumb-item active">Mulai Produksi</li>
        </ol>
    </div>
</div>
@endsection

@section('content')
<div class="row">
    {{-- Kolom Kiri: Form Eksekusi Produksi Multi-Produk --}}
    <div class="col-lg-7">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h5 class="card-title font-weight-bold mb-0">
                    <i class="fas fa-bread-slice mr-1"></i> Form Produksi Harian
                </h5>
                <div class="card-tools">
                    <span class="badge badge-info">Produksi Hari Ini: {{ $produksiHariIni }}x</span>
                </div>
            </div>
            <div class="card-body">
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                @endif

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

                <form action="{{ route('produksi.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Kode Produksi <small class="text-muted">(Otomatis Sistem)</small></label>
                                <input type="text" class="form-control bg-light font-weight-bold text-primary"
                                    value="{{ $kodeOtomatis }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tanggal_produksi">Tanggal Produksi <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_produksi" id="tanggal_produksi" class="form-control"
                                    value="{{ old('tanggal_produksi', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-2 mt-2">
                        <label class="mb-0 font-weight-bold">Daftar Jenis Roti yang Diproduksi <span class="text-danger">*</span></label>
                        <button type="button" id="btn-tambah-roti" class="btn btn-success btn-xs">
                            <i class="fas fa-plus mr-1"></i> Tambah Jenis Roti Lain
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm" id="table-item-produksi">
                            <thead class="thead-light">
                                <tr>
                                    <th>Jenis Roti</th>
                                    <th style="width: 170px;">Jumlah Hasil (Pcs)</th>
                                    <th style="width: 50px;" class="text-center">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="container-item-roti">
                                <tr class="row-roti">
                                    <td>
                                        <select name="items[0][id_produk]" class="form-control form-control-sm select-produk" required>
                                            <option value="">-- Pilih Jenis Roti --</option>
                                            @foreach($produks as $produk)
                                                <option value="{{ $produk->id_produk }}">
                                                    {{ $produk->nama_produk }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="number" name="items[0][jumlah_unit]" class="form-control input-jumlah-unit"
                                                min="1" value="20" placeholder="Jumlah" required>
                                            <div class="input-group-append">
                                                <span class="input-group-text">pcs</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-danger btn-xs btn-hapus-roti" disabled>
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="form-group mt-2">
                        <label for="catatan">Catatan Sesi Produksi <small class="text-muted">(Opsional)</small></label>
                        <input type="text" name="catatan" id="catatan" class="form-control"
                            value="{{ old('catatan') }}" placeholder="Contoh: Produksi ke-2 pagi / pesanan toko">
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('produksi.index') }}" class="btn btn-secondary">Kembali</a>
                        <button type="submit" class="btn btn-primary font-weight-bold" id="btn-submit-produksi">
                            <i class="fas fa-check-circle mr-1"></i> Proses Produksi & Potong Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabel Pemakaian Bahan & Prediksi Habis --}}
        <div class="card card-warning card-outline">
            <div class="card-header">
                <h5 class="card-title font-weight-bold mb-0">
                    <i class="fas fa-robot mr-1 text-warning"></i> Analisis AI: Pemakaian Bahan & Prediksi Habis
                </h5>
            </div>
            <div class="card-body p-0">
                <div id="ai-alert-box" class="m-3 alert alert-info mb-2 py-2">
                    <i class="fas fa-info-circle mr-1"></i> Pilih jenis roti dan jumlah hasil untuk melihat analisis bahan yang terpakai dan peringatan stok akan habis.
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Bahan Baku</th>
                                <th class="text-right">Terpakai Sesi Ini</th>
                                <th class="text-right">Sisa Setelah Produksi</th>
                                <th class="text-center">Prediksi AI</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-ai-bahan">
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">Belum ada roti yang dipilih.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Kolom Kanan: AI Simulator Kapasitas Roti dari Sisa Bahan --}}
    <div class="col-lg-5">
        <div class="card card-info card-outline">
            <div class="card-header">
                <h5 class="card-title font-weight-bold mb-0">
                    <i class="fas fa-brain mr-1 text-info"></i> AI Rekomendasi Kapasitas Roti
                </h5>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">
                    Cek jenis roti apa saja yang dapat dihasilkan dari jumlah bahan tertentu (misal: <strong>4 kg tepung</strong>) atau langsung dari sisa stok gudang saat ini.
                </p>

                <div class="form-group">
                    <label for="simulasi-bahan">Pilih Bahan Acuan</label>
                    <select id="simulasi-bahan" class="form-control form-control-sm">
                        @foreach($bahans as $b)
                            <option value="{{ $b['id_bahan'] }}"
                                data-stok="{{ $b['stok_tersedia'] }}"
                                data-satuan="{{ $b['satuan'] }}"
                                {{ str_contains(strtolower($b['nama_bahan']), 'tepung') ? 'selected' : '' }}>
                                {{ $b['nama_bahan'] }} (Stok Gudang: {{ number_format($b['stok_tersedia'], 2, ',', '.') }} {{ $b['satuan'] }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="simulasi-jumlah">Jumlah Bahan Tersedia untuk Diolah</label>
                    <div class="input-group input-group-sm">
                        <input type="number" step="0.1" min="0.1" id="simulasi-jumlah" class="form-control" value="4">
                        <div class="input-group-append">
                            <span class="input-group-text font-weight-bold" id="simulasi-satuan">kg</span>
                            <button type="button" class="btn btn-outline-info" id="btn-pakai-stok-gudang">Pakai Sisa Stok Gudang</button>
                        </div>
                    </div>
                </div>

                <hr>
                <h6 class="font-weight-bold small text-uppercase text-muted mb-2">
                    <i class="fas fa-lightbulb text-warning mr-1"></i> Jenis Roti yang Dapat Dihasilkan:
                </h6>
                <div id="hasil-rekomendasi-roti"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@php
    $produkJson = $produks->map(function ($p) {
        return [
            'id_produk'       => $p->id_produk,
            'nama_produk'     => $p->nama_produk,
            'porsi_per_batch' => max(1, (int) $p->porsi_per_batch),
            'reseps'          => $p->reseps->map(function ($r) {
                return [
                    'id_bahan'       => $r->id_bahan,
                    'nama_bahan'     => $r->bahan->nama_bahan ?? '-',
                    'jumlah_takaran' => (float) $r->jumlah_takaran,
                    'satuan'         => $r->bahan->satuan->singkatan ?? '',
                ];
            })->values(),
        ];
    })->values();
@endphp

<script>
    const MASTER_PRODUKS = @json($produkJson);
    const MASTER_BAHANS = @json($bahans);

    $(document).ready(function () {
        let rowIndex = 1;

        function getProdukById(id) {
            return MASTER_PRODUKS.find(p => p.id_produk === id);
        }

        function getBahanById(id) {
            return MASTER_BAHANS.find(b => b.id_bahan === id);
        }

        // 1. Analisis AI Pemakaian Bahan & Prediksi Habis untuk Sesi Produksi Ini
        function jalankanAnalisisProduksi() {
            const kebutuhanMap = {};
            let adaPilihan = false;

            $('#container-item-roti .row-roti').each(function () {
                const idProduk = $(this).find('.select-produk').val();
                const jumlahUnit = parseFloat($(this).find('.input-jumlah-unit').val()) || 0;

                if (idProduk && jumlahUnit > 0) {
                    const produk = getProdukById(idProduk);
                    if (produk) {
                        adaPilihan = true;
                        const rasio = jumlahUnit / produk.porsi_per_batch;

                        produk.reseps.forEach(r => {
                            if (!kebutuhanMap[r.id_bahan]) {
                                const masterB = getBahanById(r.id_bahan);
                                kebutuhanMap[r.id_bahan] = {
                                    nama: r.nama_bahan,
                                    satuan: r.satuan,
                                    terpakai: 0,
                                    stokAwal: masterB ? masterB.stok_tersedia : 0,
                                    rataHarian: masterB ? masterB.rata_harian : 0,
                                };
                            }
                            kebutuhanMap[r.id_bahan].terpakai += (r.jumlah_takaran * rasio);
                        });
                    }
                }
            });

            if (!adaPilihan) {
                $('#tbody-ai-bahan').html('<tr><td colspan="4" class="text-center text-muted py-3">Belum ada roti yang dipilih.</td></tr>');
                $('#ai-alert-box')
                    .removeClass('alert-danger alert-warning alert-success')
                    .addClass('alert-info')
                    .html('<i class="fas fa-info-circle mr-1"></i> Pilih jenis roti dan jumlah hasil untuk melihat analisis bahan yang terpakai dan peringatan stok akan habis.');
                $('#btn-submit-produksi').prop('disabled', false);
                return;
            }

            let html = '';
            let adaStokKurang = false;
            let bahanSegeraHabis = [];

            Object.values(kebutuhanMap).forEach(item => {
                const sisaSetelah = item.stokAwal - item.terpakai;
                let badgePrediksi = '';

                if (sisaSetelah < 0) {
                    adaStokKurang = true;
                    badgePrediksi = `<span class="badge badge-danger">Stok Tidak Cukup!</span>`;
                } else if (sisaSetelah === 0 || sisaSetelah < item.terpakai) {
                    bahanSegeraHabis.push(item.nama);
                    const sisaSesi = item.terpakai > 0 ? Math.floor(sisaSetelah / item.terpakai) : 0;
                    badgePrediksi = `<span class="badge badge-warning">Segera Habis (Cukup ${sisaSesi}x produksi lagi)</span>`;
                } else {
                    const estimasiSesi = item.terpakai > 0 ? Math.floor(sisaSetelah / item.terpakai) : 0;
                    badgePrediksi = `<span class="badge badge-success">Aman (~${estimasiSesi}x produksi lagi)</span>`;
                }

                html += `<tr>
                    <td class="font-weight-bold">${item.nama}</td>
                    <td class="text-right text-primary font-weight-bold">${item.terpakai.toFixed(2)} ${item.satuan}</td>
                    <td class="text-right ${sisaSetelah < 0 ? 'text-danger font-weight-bold' : ''}">${sisaSetelah.toFixed(2)} ${item.satuan}</td>
                    <td class="text-center">${badgePrediksi}</td>
                </tr>`;
            });

            $('#tbody-ai-bahan').html(html);

            if (adaStokKurang) {
                $('#ai-alert-box')
                    .removeClass('alert-info alert-warning alert-success')
                    .addClass('alert-danger')
                    .html('<i class="fas fa-times-circle mr-1"></i> <strong>Peringatan AI:</strong> Ada bahan baku yang stoknya tidak mencukupi untuk target produksi ini.');
                $('#btn-submit-produksi').prop('disabled', true);
            } else if (bahanSegeraHabis.length > 0) {
                $('#ai-alert-box')
                    .removeClass('alert-info alert-danger alert-success')
                    .addClass('alert-warning')
                    .html(`<i class="fas fa-exclamation-triangle mr-1"></i> <strong>Peringatan AI Stok Menipis:</strong> Setelah produksi ini, <strong>${bahanSegeraHabis.join(', ')}</strong> akan segera habis dan tidak cukup untuk 1 sesi produksi berikutnya. Segera informasikan ke bagian Gudang!`);
                $('#btn-submit-produksi').prop('disabled', false);
            } else {
                $('#ai-alert-box')
                    .removeClass('alert-info alert-danger alert-warning')
                    .addClass('alert-success')
                    .html('<i class="fas fa-check-circle mr-1"></i> <strong>Analisis AI Aman:</strong> Seluruh bahan baku mencukupi dan stok cadangan masih aman.');
                $('#btn-submit-produksi').prop('disabled', false);
            }
        }

        // 2. AI Rekomendasi Jenis Roti yang Dapat Dihasilkan dari Sejumlah Bahan
        function jalankanRekomendasiRoti() {
            const selectedOpt = $('#simulasi-bahan').find(':selected');
            const idBahan = selectedOpt.val();
            const satuan = selectedOpt.data('satuan') || '';
            const jumlahInput = parseFloat($('#simulasi-jumlah').val()) || 0;

            $('#simulasi-satuan').text(satuan);

            if (!idBahan || jumlahInput <= 0) {
                $('#hasil-rekomendasi-roti').html('<p class="text-muted small">Masukkan jumlah bahan lebih dari 0.</p>');
                return;
            }

            let html = '<ul class="list-group list-group-flush">';
            let ditemukan = 0;

            MASTER_PRODUKS.forEach(produk => {
                const resepBahan = produk.reseps.find(r => r.id_bahan === idBahan);
                if (resepBahan && resepBahan.jumlah_takaran > 0) {
                    ditemukan++;
                    const takaranPerPcs = resepBahan.jumlah_takaran / produk.porsi_per_batch;
                    const maxPcs = Math.floor(jumlahInput / takaranPerPcs);

                    // Cek apakah bahan pendamping lainnya di gudang juga sanggup memproduksi sejumlah maxPcs
                    let maxPcsSemuaBahan = maxPcs;
                    let bahanPembatas = null;

                    produk.reseps.forEach(rLain => {
                        if (rLain.id_bahan !== idBahan && rLain.jumlah_takaran > 0) {
                            const masterLain = getBahanById(rLain.id_bahan);
                            const stokLain = masterLain ? masterLain.stok_tersedia : 0;
                            const takaranLainPerPcs = rLain.jumlah_takaran / produk.porsi_per_batch;
                            const mampuLain = Math.floor(stokLain / takaranLainPerPcs);
                            if (mampuLain < maxPcsSemuaBahan) {
                                maxPcsSemuaBahan = mampuLain;
                                bahanPembatas = rLain.nama_bahan;
                            }
                        }
                    });

                    html += `<li class="list-group-item px-0 py-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="font-weight-bold text-dark">${produk.nama_produk}</span>
                            <span class="badge badge-primary px-2 py-1">Maks. ${maxPcs} pcs</span>
                        </div>
                        <small class="text-muted d-block">
                            Takaran: ${resepBahan.jumlah_takaran} ${satuan} / ${produk.porsi_per_batch} pcs
                        </small>
                        ${bahanPembatas ? `<small class="text-warning"><i class="fas fa-info-circle"></i> Dibatasi stok gudang <strong>${bahanPembatas}</strong> (maks. ${maxPcsSemuaBahan} pcs)</small>` : `<small class="text-success"><i class="fas fa-check"></i> Bahan pendamping di gudang mencukupi</small>`}
                    </li>`;
                }
            });

            html += '</ul>';

            if (ditemukan === 0) {
                $('#hasil-rekomendasi-roti').html('<div class="alert alert-secondary py-2 small mb-0">Belum ada resep roti yang menggunakan bahan ini.</div>');
            } else {
                $('#hasil-rekomendasi-roti').html(html);
            }
        }

        // Tambah & Hapus Baris Roti
        $('#btn-tambah-roti').click(function () {
            const newRow = `<tr class="row-roti">
                <td>
                    <select name="items[${rowIndex}][id_produk]" class="form-control form-control-sm select-produk" required>
                        <option value="">-- Pilih Jenis Roti --</option>
                        @foreach($produks as $produk)
                            <option value="{{ $produk->id_produk }}">{{ $produk->nama_produk }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="number" name="items[${rowIndex}][jumlah_unit]" class="form-control input-jumlah-unit" min="1" value="20" required>
                        <div class="input-group-append"><span class="input-group-text">pcs</span></div>
                    </div>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-danger btn-xs btn-hapus-roti"><i class="fas fa-trash"></i></button>
                </td>
            </tr>`;
            $('#container-item-roti').append(newRow);
            rowIndex++;
            $('.btn-hapus-roti').prop('disabled', $('#container-item-roti tr').length <= 1);
        });

        $(document).on('click', '.btn-hapus-roti', function () {
            if ($('#container-item-roti tr').length > 1) {
                $(this).closest('tr').remove();
                $('.btn-hapus-roti').prop('disabled', $('#container-item-roti tr').length <= 1);
                jalankanAnalisisProduksi();
            }
        });

        $(document).on('change keyup', '.select-produk, .input-jumlah-unit', jalankanAnalisisProduksi);

        $('#simulasi-bahan, #simulasi-jumlah').on('change keyup', jalankanRekomendasiRoti);

        $('#btn-pakai-stok-gudang').click(function () {
            const stok = parseFloat($('#simulasi-bahan').find(':selected').data('stok')) || 0;
            $('#simulasi-jumlah').val(stok);
            jalankanRekomendasiRoti();
        });

        jalankanRekomendasiRoti();
    });
</script>
@endpush