@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Mulai Produksi Adonan (4 Kg)</h1>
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
<form action="{{ route('produksi.store') }}" method="POST" id="form-produksi-4kg">
    @csrf
    <div class="row">
        {{-- KOLOM KIRI: Komposisi Bahan (4000 Gram) & Jenis Roti yang Dihasilkan --}}
        <div class="col-lg-8">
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

            {{-- Card 1: Informasi Umum Produksi --}}
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h5 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-clipboard-list mr-1"></i> 1. Informasi Sesi Produksi
                    </h5>
                    <div class="card-tools">
                        <span class="badge badge-info">Sesi Hari Ini: {{ $produksiHariIni + 1 }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Kode Produksi <small class="text-muted">(Otomatis)</small></label>
                                <input type="text" class="form-control bg-light font-weight-bold text-primary"
                                    value="{{ $kodeOtomatis }}" readonly>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="tanggal_produksi">Tanggal Produksi <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_produksi" id="tanggal_produksi" class="form-control"
                                    value="{{ old('tanggal_produksi', date('Y-m-d')) }}" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="biaya_operasional">Biaya Operasional (Rp)</label>
                                <input type="number" name="biaya_operasional" id="biaya_operasional" class="form-control"
                                    min="0" value="{{ old('biaya_operasional', 0) }}" placeholder="Gas, listrik, dll">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 2: Komposisi Bahan Baku (Target Total 4.000 Gram = 4 Kg) --}}
            <div class="card card-warning card-outline">
                <div class="card-header">
                    <h5 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-balance-scale mr-1"></i> 2. Komposisi Bahan Adonan (Target Total 4.000 Gram / 4 Kg)
                    </h5>
                    <div class="card-tools">
                        <button type="button" id="btn-tambah-bahan" class="btn btn-warning btn-xs font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Tambah Bahan
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    {{-- Progress Bar Berat Adonan menuju 4.000 Gram --}}
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small font-weight-bold mb-1">
                            <span>Total Berat Adonan: <span id="label-total-gram" class="text-primary">0</span> / 4.000 gram (<span id="label-total-kg">0,00</span> kg)</span>
                            <span id="status-berat-adonan" class="text-muted">Sisa kuota adonan: 4.000 gr</span>
                        </div>
                        <div class="progress" style="height: 12px;">
                            <div id="progress-adonan" class="progress-bar bg-info" role="progressbar" style="width: 0%;"></div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0" id="table-komposisi-bahan">
                            <thead class="thead-light">
                                <tr>
                                    <th>Pilih Bahan Baku (Tersedia dalam Gram)</th>
                                    <th style="width: 150px;">Takaran (Gram)</th>
                                    <th style="width: 130px;" class="text-right">Harga / Gram</th>
                                    <th style="width: 140px;" class="text-right">Biaya Bahan</th>
                                    <th style="width: 45px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="container-bahan">
                                <tr class="row-bahan">
                                    <td>
                                        <select name="bahans[0][id_bahan]" class="form-control form-control-sm select-bahan" required>
                                            <option value="">-- Pilih Bahan --</option>
                                            @foreach($bahans as $b)
                                                <option value="{{ $b['id_bahan'] }}">
                                                    {{ $b['nama_bahan'] }} (Stok: {{ number_format($b['stok_gram'], 0, ',', '.') }} gr / {{ number_format($b['stok_unit'], 2, ',', '.') }} {{ $b['satuan_asli'] }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="number" step="0.1" min="0.1" name="bahans[0][jumlah_gram]"
                                                class="form-control input-gram" placeholder="Contoh: 2500" required>
                                            <div class="input-group-append"><span class="input-group-text">gr</span></div>
                                        </div>
                                    </td>
                                    <td class="text-right align-middle small text-muted cell-harga-gram">Rp 0</td>
                                    <td class="text-right align-middle font-weight-bold cell-subtotal-bahan">Rp 0</td>
                                    <td class="text-center align-middle">
                                        <button type="button" class="btn btn-danger btn-xs btn-hapus-bahan" disabled>
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-light font-weight-bold">
                                <tr>
                                    <td class="text-right">TOTAL ADONAN & BIAYA BAHAN:</td>
                                    <td class="text-right text-primary" id="footer-total-gram">0 gr</td>
                                    <td></td>
                                    <td class="text-right text-success" id="footer-total-biaya-bahan">Rp 0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Card 3: Jenis-Jenis Roti yang Dihasilkan dari Adonan 4 Kg Ini --}}
            <div class="card card-success card-outline">
                <div class="card-header">
                    <h5 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-bread-slice mr-1"></i> 3. Jenis Roti yang Dihasilkan dari Adonan Ini
                    </h5>
                    <div class="card-tools">
                        <button type="button" id="btn-tambah-hasil" class="btn btn-success btn-xs font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Tambah Jenis Roti
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-2">
                            <thead class="thead-light">
                                <tr>
                                    <th>Jenis Roti</th>
                                    <th style="width: 150px;">Jumlah Jadi (Pcs)</th>
                                    <th style="width: 140px;" class="text-right">Estimasi HPP / Pcs</th>
                                    <th style="width: 140px;" class="text-right">Harga Jual Master</th>
                                    <th style="width: 45px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="container-hasil">
                                <tr class="row-hasil">
                                    <td>
                                        <select name="hasils[0][id_produk]" class="form-control form-control-sm select-produk" required>
                                            <option value="">-- Pilih Jenis Roti --</option>
                                            @foreach($produks as $p)
                                                <option value="{{ $p->id_produk }}" data-harga-jual="{{ $p->harga_jual }}">
                                                    {{ $p->nama_produk }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="number" min="1" name="hasils[0][jumlah_unit]"
                                                class="form-control input-unit-hasil" value="20" required>
                                            <div class="input-group-append"><span class="input-group-text">pcs</span></div>
                                        </div>
                                    </td>
                                    <td class="text-right align-middle font-weight-bold text-primary cell-hpp-unit">Rp 0</td>
                                    <td class="text-right align-middle small cell-harga-jual">Rp 0</td>
                                    <td class="text-center align-middle">
                                        <button type="button" class="btn btn-danger btn-xs btn-hapus-hasil" disabled>
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="form-group mb-0 mt-3">
                        <label for="catatan">Catatan Produksi <small class="text-muted">(Opsional)</small></label>
                        <input type="text" name="catatan" id="catatan" class="form-control form-control-sm"
                            value="{{ old('catatan') }}" placeholder="Contoh: Adonan 4 kg kloter pagi">
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a href="{{ route('produksi.index') }}" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary font-weight-bold" id="btn-simpan-produksi">
                        <i class="fas fa-check-circle mr-1"></i> Simpan Produksi & Potong Stok
                    </button>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: Ringkasan HPP & AI Stock Depletion Advisor --}}
        <div class="col-lg-4">
            <div class="card card-info card-outline">
                <div class="card-header">
                    <h5 class="card-title font-weight-bold mb-0">
                        <i class="fas fa-robot mr-1 text-info"></i> AI Assistant & Ringkasan HPP
                    </h5>
                </div>
                <div class="card-body">
                    <div class="p-2 bg-light rounded border mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small text-muted">Total Biaya Bahan:</span>
                            <span class="font-weight-bold" id="summary-biaya-bahan">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small text-muted">Biaya Operasional:</span>
                            <span class="font-weight-bold" id="summary-biaya-ops">Rp 0</span>
                        </div>
                        <hr class="my-1">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="font-weight-bold">Total HPP Adonan:</span>
                            <span class="font-weight-bold text-primary" id="summary-total-hpp">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="small text-muted">Total Roti Jadi:</span>
                            <span class="font-weight-bold" id="summary-total-pcs">0 pcs</span>
                        </div>
                    </div>

                    <h6 class="font-weight-bold small text-uppercase text-muted mb-2">
                        <i class="fas fa-exclamation-triangle text-warning mr-1"></i> Prediksi Ketersediaan Stok AI:
                    </h6>
                    <div id="ai-stock-feedback">
                        <div class="alert alert-info py-2 small mb-0">
                            Pilih komposisi bahan di sebelah kiri untuk memantau sisa stok gudang dan prediksi habisnya bahan.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const MASTER_BAHANS = @json($bahans);

    $(document).ready(function () {
        let idxBahan = 1;
        let idxHasil = 1;

        function formatRp(angka) {
            return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
        }

        function getBahan(id) {
            return MASTER_BAHANS.find(b => b.id_bahan === id);
        }

        function hitungSemua() {
            let totalGram = 0;
            let totalBiayaBahan = 0;
            let stokKurang = false;
            let feedbackHtml = '';

            // 1. Hitung per baris bahan
            $('#container-bahan .row-bahan').each(function () {
                const idBahan = $(this).find('.select-bahan').val();
                const gram = parseFloat($(this).find('.input-gram').val()) || 0;
                const bahan = getBahan(idBahan);

                if (bahan && gram > 0) {
                    const hargaGram = bahan.harga_per_gram;
                    const subtotal = gram * hargaGram;

                    $(this).find('.cell-harga-gram').text('Rp ' + hargaGram.toLocaleString('id-ID', { maximumFractionDigits: 2 }));
                    $(this).find('.cell-subtotal-bahan').text(formatRp(subtotal));

                    totalGram += gram;
                    totalBiayaBahan += subtotal;

                    const sisaGram = bahan.stok_gram - gram;
                    const sisaUnit = (sisaGram / bahan.faktor_gram).toFixed(2);

                    if (sisaGram < 0) {
                        stokKurang = true;
                        feedbackHtml += `<div class="alert alert-danger py-2 px-2 small mb-2">
                            <strong>${bahan.nama_bahan}:</strong> Stok kurang! Butuh ${gram} gr, gudang hanya punya ${bahan.stok_gram} gr.
                        </div>`;
                    } else if (sisaGram < gram) {
                        const sisaKali = gram > 0 ? Math.floor(sisaGram / gram) : 0;
                        feedbackHtml += `<div class="alert alert-warning py-2 px-2 small mb-2">
                            <strong>${bahan.nama_bahan}:</strong> Segera habis! Sisa setelah ini ${sisaGram.toFixed(0)} gr (${sisaUnit} ${bahan.satuan_asli}) — hanya cukup untuk <strong>${sisaKali}x</strong> produksi lagi.
                        </div>`;
                    } else {
                        const sisaKali = gram > 0 ? Math.floor(sisaGram / gram) : 0;
                        feedbackHtml += `<div class="alert alert-success py-2 px-2 small mb-2">
                            <strong>${bahan.nama_bahan}:</strong> Aman. Sisa ${sisaGram.toFixed(0)} gr (${sisaUnit} ${bahan.satuan_asli}) — cukup untuk ~<strong>${sisaKali}x</strong> produksi lagi.
                        </div>`;
                    }
                } else {
                    $(this).find('.cell-harga-gram').text('Rp 0');
                    $(this).find('.cell-subtotal-bahan').text('Rp 0');
                }
            });

            // 2. Update indikator berat adonan 4000 gram (4 kg)
            const totalKg = (totalGram / 1000).toFixed(2);
            const persen = Math.min(100, (totalGram / 4000) * 100);
            $('#label-total-gram').text(totalGram.toLocaleString('id-ID'));
            $('#label-total-kg').text(totalKg.replace('.', ','));
            $('#footer-total-gram').text(totalGram.toLocaleString('id-ID') + ' gr');
            $('#footer-total-biaya-bahan').text(formatRp(totalBiayaBahan));

            const $bar = $('#progress-adonan');
            $bar.css('width', persen + '%');

            if (Math.round(totalGram) === 4000) {
                $bar.removeClass('bg-info bg-danger').addClass('bg-success');
                $('#status-berat-adonan').removeClass('text-muted text-danger').addClass('text-success').text('Pas 4.000 gram (4 Kg)!');
            } else if (totalGram > 4000) {
                $bar.removeClass('bg-info bg-success').addClass('bg-danger');
                $('#status-berat-adonan').removeClass('text-muted text-success').addClass('text-danger').text('Melebihi 4.000 gr (+' + (totalGram - 4000).toFixed(0) + ' gr)');
            } else {
                $bar.removeClass('bg-success bg-danger').addClass('bg-info');
                $('#status-berat-adonan').removeClass('text-success text-danger').addClass('text-muted').text('Kurang ' + (4000 - totalGram).toFixed(0) + ' gr menuju 4 kg');
            }

            // 3. Hitung total unit hasil & HPP per pcs
            const biayaOps = parseFloat($('#biaya_operasional').val()) || 0;
            const totalHpp = totalBiayaBahan + biayaOps;
            let totalUnit = 0;

            $('#container-hasil .row-hasil').each(function () {
                totalUnit += parseInt($(this).find('.input-unit-hasil').val()) || 0;
            });

            const hppPerPcs = totalUnit > 0 ? (totalHpp / totalUnit) : 0;

            $('#container-hasil .row-hasil').each(function () {
                const selectedOpt = $(this).find('.select-produk option:selected');
                const hargaJual = parseFloat(selectedOpt.data('harga-jual')) || 0;

                $(this).find('.cell-hpp-unit').text(formatRp(hppPerPcs));

                if (hargaJual > 0) {
                    const warna = hargaJual >= hppPerPcs ? 'text-success' : 'text-danger';
                    $(this).find('.cell-harga-jual').html(`<span class="${warna} font-weight-bold">${formatRp(hargaJual)}</span>`);
                } else {
                    $(this).find('.cell-harga-jual').text('-');
                }
            });

            // 4. Update Summary Kanan
            $('#summary-biaya-bahan').text(formatRp(totalBiayaBahan));
            $('#summary-biaya-ops').text(formatRp(biayaOps));
            $('#summary-total-hpp').text(formatRp(totalHpp));
            $('#summary-total-pcs').text(totalUnit + ' pcs');

            if (feedbackHtml) {
                $('#ai-stock-feedback').html(feedbackHtml);
            } else {
                $('#ai-stock-feedback').html('<div class="alert alert-info py-2 small mb-0">Pilih komposisi bahan di sebelah kiri untuk memantau sisa stok gudang dan prediksi habisnya bahan.</div>');
            }

            $('#btn-simpan-produksi').prop('disabled', stokKurang);
        }

        // Tambah baris bahan
        $('#btn-tambah-bahan').click(function () {
            const row = `<tr class="row-bahan">
                <td>
                    <select name="bahans[${idxBahan}][id_bahan]" class="form-control form-control-sm select-bahan" required>
                        <option value="">-- Pilih Bahan --</option>
                        @foreach($bahans as $b)
                            <option value="{{ $b['id_bahan'] }}">
                                {{ $b['nama_bahan'] }} (Stok: {{ number_format($b['stok_gram'], 0, ',', '.') }} gr / {{ number_format($b['stok_unit'], 2, ',', '.') }} {{ $b['satuan_asli'] }})
                            </option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="number" step="0.1" min="0.1" name="bahans[${idxBahan}][jumlah_gram]" class="form-control input-gram" placeholder="Gram" required>
                        <div class="input-group-append"><span class="input-group-text">gr</span></div>
                    </div>
                </td>
                <td class="text-right align-middle small text-muted cell-harga-gram">Rp 0</td>
                <td class="text-right align-middle font-weight-bold cell-subtotal-bahan">Rp 0</td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-danger btn-xs btn-hapus-bahan"><i class="fas fa-trash"></i></button>
                </td>
            </tr>`;
            $('#container-bahan').append(row);
            idxBahan++;
            $('.btn-hapus-bahan').prop('disabled', $('#container-bahan tr').length <= 1);
        });

        $(document).on('click', '.btn-hapus-bahan', function () {
            if ($('#container-bahan tr').length > 1) {
                $(this).closest('tr').remove();
                $('.btn-hapus-bahan').prop('disabled', $('#container-bahan tr').length <= 1);
                hitungSemua();
            }
        });

        // Tambah baris hasil roti
        $('#btn-tambah-hasil').click(function () {
            const row = `<tr class="row-hasil">
                <td>
                    <select name="hasils[${idxHasil}][id_produk]" class="form-control form-control-sm select-produk" required>
                        <option value="">-- Pilih Jenis Roti --</option>
                        @foreach($produks as $p)
                            <option value="{{ $p->id_produk }}" data-harga-jual="{{ $p->harga_jual }}">{{ $p->nama_produk }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="number" min="1" name="hasils[${idxHasil}][jumlah_unit]" class="form-control input-unit-hasil" value="20" required>
                        <div class="input-group-append"><span class="input-group-text">pcs</span></div>
                    </div>
                </td>
                <td class="text-right align-middle font-weight-bold text-primary cell-hpp-unit">Rp 0</td>
                <td class="text-right align-middle small cell-harga-jual">Rp 0</td>
                <td class="text-center align-middle">
                    <button type="button" class="btn btn-danger btn-xs btn-hapus-hasil"><i class="fas fa-trash"></i></button>
                </td>
            </tr>`;
            $('#container-hasil').append(row);
            idxHasil++;
            $('.btn-hapus-hasil').prop('disabled', $('#container-hasil tr').length <= 1);
            hitungSemua();
        });

        $(document).on('click', '.btn-hapus-hasil', function () {
            if ($('#container-hasil tr').length > 1) {
                $(this).closest('tr').remove();
                $('.btn-hapus-hasil').prop('disabled', $('#container-hasil tr').length <= 1);
                hitungSemua();
            }
        });

        $(document).on('change keyup', '.select-bahan, .input-gram, .select-produk, .input-unit-hasil, #biaya_operasional', hitungSemua);
        hitungSemua();
    });
</script>
@endpush