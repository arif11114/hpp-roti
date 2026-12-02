@extends('layouts.app')

@section('header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 font-weight-bold text-dark">Tambah Stok Bahan</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('stok-bahan.index') }}">Stok Bahan Baku</a></li>
            <li class="breadcrumb-item active">Tambah</li>
        </ol>
    </div>
</div>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h5 class="card-title font-weight-bold mb-0">Tambah Transaksi Stok Bahan Baru</h5>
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

                <form action="{{ route('stok-bahan.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    {{-- 1. Nama Bahan & Supplier + Tombol Modal AJAX (...) --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="id_bahan">Nama Bahan <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <select name="id_bahan" id="id_bahan" class="form-control" required>
                                        <option value="" data-satuan="Satuan" data-kadaluarsa="30">-- Pilih Bahan Baku --</option>
                                        @foreach($bahans as $bahan)
                                            <option value="{{ $bahan->id_bahan }}"
                                                data-satuan="{{ $bahan->satuan->singkatan ?? $bahan->satuan->nama_satuan ?? 'Unit' }}"
                                                data-kadaluarsa="{{ $bahan->masa_kadaluarsa_hari ?? 30 }}"
                                                {{ old('id_bahan', session('selected_bahan')) == $bahan->id_bahan ? 'selected' : '' }}>
                                                {{ $bahan->nama_bahan }} ({{ $bahan->satuan->singkatan ?? '-' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary font-weight-bold" data-toggle="modal" data-target="#modalTambahBahan" title="Tambah Bahan Baru">...</button>
                                    </div>
                                </div>
                                <small class="form-text text-muted" id="info-kadaluarsa-normatif">Pilih bahan untuk melihat acuan kadaluarsa normatif.</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="id_supplier">Supplier <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <select name="id_supplier" id="id_supplier" class="form-control" required>
                                        <option value="">-- Pilih Supplier --</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id_supplier }}"
                                                {{ old('id_supplier', session('selected_supplier')) == $supplier->id_supplier ? 'selected' : '' }}>
                                                {{ $supplier->nama_supplier }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary font-weight-bold" data-toggle="modal" data-target="#modalTambahSupplier" title="Tambah Supplier Baru">...</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Tanggal Beli, Tanggal Produksi & Tanggal Expired Berdampingan --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="tanggal_transaksi">Tanggal Beli <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_transaksi" id="tanggal_transaksi" class="form-control"
                                    value="{{ old('tanggal_transaksi', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="tanggal_produksi">Tanggal Produksi <small class="text-muted">(Opsional)</small></label>
                                <input type="date" name="tanggal_produksi" id="tanggal_produksi" class="form-control"
                                    value="{{ old('tanggal_produksi') }}" max="{{ old('tanggal_transaksi', date('Y-m-d')) }}">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="tanggal_expired">Tanggal Expired <small class="text-muted">(Min. H+2)</small></label>
                                <input type="date" name="tanggal_expired" id="tanggal_expired" class="form-control"
                                    value="{{ old('tanggal_expired') }}" min="{{ date('Y-m-d', strtotime('+2 days')) }}">
                            </div>
                        </div>
                    </div>

                    {{-- Alert Peringatan Real-Time jika Expired Lebih Cepat dari Standar Normatif --}}
                    <div id="warning-expired-mepet" class="alert alert-warning d-none py-2 px-3">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <span id="text-warning-expired"></span>
                    </div>

                    {{-- 3. Jumlah (mengikuti satuan bahan), Harga Beli & Batas Notif --}}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="jumlah">Jumlah Beli <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="jumlah" id="jumlah" class="form-control"
                                        placeholder="Contoh: 5" value="{{ old('jumlah') }}" required>
                                    <div class="input-group-append">
                                        <span class="input-group-text font-weight-bold" id="label-satuan">Satuan</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="harga_beli">Harga Beli (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="harga_beli" id="harga_beli" class="form-control"
                                    placeholder="Contoh: 65000" value="{{ old('harga_beli') }}" required>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="batas_notif_expired">Batas Notif Expired (Hari)</label>
                                <input type="number" name="batas_notif_expired" id="batas_notif_expired" class="form-control"
                                    value="{{ old('batas_notif_expired', 14) }}" required>
                            </div>
                        </div>
                    </div>

                    {{-- 4. Bukti Nota (Bisa Pilih File di PC atau Jepret Kamera Langsung di Laptop/Tablet/HP) --}}
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="bukti_nota">Bukti Nota / Struk Pembelian <small class="text-muted">(Opsional - JPG, PNG, PDF maks. 2MB)</small></label>
                                <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center">
                                    <div class="custom-file flex-grow-1 mb-2 mb-md-0 mr-md-2">
                                        <input type="file" name="bukti_nota" id="bukti_nota" class="custom-file-input" accept="image/*,.pdf">
                                        <label class="custom-file-label" for="bukti_nota" id="label-bukti-nota">Pilih file foto/PDF atau gunakan tombol kamera...</label>
                                    </div>
                                    <button type="button" class="btn btn-info text-nowrap" id="btn-kamera-nota">
                                        <i class="fas fa-camera mr-1"></i> Ambil Foto (Kamera)
                                    </button>
                                </div>
                                <input type="file" id="kamera_nota_helper" accept="image/*" capture="environment" class="d-none">
                                <small class="form-text text-muted">
                                    Klik <strong>Browse</strong> untuk unggah berkas dari folder, atau klik <strong>Ambil Foto (Kamera)</strong> untuk memotret nota langsung.
                                </small>

                                {{-- Pratinjau Foto / Berkas Nota Sebelum Simpan --}}
                                <div id="preview-nota-wrapper" class="mt-2 d-none">
                                    <div class="border rounded p-2 bg-light d-inline-block">
                                        <img id="preview-nota-img" src="#" alt="Pratinjau Nota" class="img-fluid rounded d-none" style="max-height: 180px;">
                                        <div id="preview-nota-pdf" class="text-primary font-weight-bold d-none">
                                            <i class="fas fa-file-pdf mr-1"></i> <span id="preview-nota-filename"></span>
                                        </div>
                                        <div class="mt-1 text-right">
                                            <button type="button" class="btn btn-xs btn-outline-danger" id="btn-hapus-nota">
                                                <i class="fas fa-times mr-1"></i> Hapus Lampiran
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-3">
                        <a href="{{ route('stok-bahan.index') }}" class="btn btn-secondary">Kembali</a>
                        <button type="submit" class="btn btn-primary">Simpan Stok</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@include('layouts.partials.quick_modals')

{{-- Modal Kamera Live (Webcam Laptop / Tablet / HP) --}}
<div class="modal fade" id="modalKameraLive" tabindex="-1" role="dialog" aria-labelledby="modalKameraLiveLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white py-2">
                <h6 class="modal-title font-weight-bold" id="modalKameraLiveLabel">
                    <i class="fas fa-camera mr-1"></i> Foto Bukti Nota
                </h6>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center bg-dark p-2">
                <video id="webcam-video" autoplay playsinline class="w-100 rounded" style="max-height: 340px; object-fit: cover;"></video>
                <canvas id="webcam-canvas" class="d-none"></canvas>
            </div>
            <div class="modal-footer justify-content-between py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-success btn-sm font-weight-bold" id="btn-jepret-foto">
                    <i class="fas fa-camera mr-1"></i> Jepret & Gunakan Foto
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectBahan = document.getElementById('id_bahan');
        const labelSatuan = document.getElementById('label-satuan');
        const infoNormatif = document.getElementById('info-kadaluarsa-normatif');
        const inputTglBeli = document.getElementById('tanggal_transaksi');
        const inputTglProduksi = document.getElementById('tanggal_produksi');
        const inputTglExpired = document.getElementById('tanggal_expired');
        const boxWarning = document.getElementById('warning-expired-mepet');
        const textWarning = document.getElementById('text-warning-expired');

        // Elemen Bukti Nota & Kamera
        const inputBuktiNota = document.getElementById('bukti_nota');
        const labelBuktiNota = document.getElementById('label-bukti-nota');
        const btnKameraNota = document.getElementById('btn-kamera-nota');
        const kameraHelper = document.getElementById('kamera_nota_helper');
        const previewWrapper = document.getElementById('preview-nota-wrapper');
        const previewImg = document.getElementById('preview-nota-img');
        const previewPdf = document.getElementById('preview-nota-pdf');
        const previewFilename = document.getElementById('preview-nota-filename');
        const btnHapusNota = document.getElementById('btn-hapus-nota');

        // Elemen Webcam Live Modal
        let activeStream = null;
        const videoEl = document.getElementById('webcam-video');
        const canvasEl = document.getElementById('webcam-canvas');
        const btnJepretFoto = document.getElementById('btn-jepret-foto');

        function stopWebcam() {
            if (activeStream) {
                activeStream.getTracks().forEach(track => track.stop());
                activeStream = null;
            }
        }

        function addDaysToDate(dateStr, days) {
            const parts = dateStr.split('-');
            const dt = new Date(parts[0], parts[1] - 1, parts[2]);
            dt.setDate(dt.getDate() + parseInt(days, 10));
            const yyyy = dt.getFullYear();
            const mm = String(dt.getMonth() + 1).padStart(2, '0');
            const dd = String(dt.getDate()).padStart(2, '0');
            return `${yyyy}-${mm}-${dd}`;
        }

        function diffDaysBetween(startStr, endStr) {
            const p1 = startStr.split('-');
            const p2 = endStr.split('-');
            const d1 = new Date(p1[0], p1[1] - 1, p1[2]);
            const d2 = new Date(p2[0], p2[1] - 1, p2[2]);
            return Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
        }

        function checkWarningExpired() {
            const selectedOption = selectBahan.options[selectBahan.selectedIndex];
            const masaNormatif = parseInt(selectedOption.getAttribute('data-kadaluarsa') || '0', 10);
            const tglBeli = inputTglBeli.value;
            const tglExp = inputTglExpired.value;

            if (selectBahan.value && masaNormatif > 0 && tglBeli && tglExp) {
                const selisih = diffDaysBetween(tglBeli, tglExp);
                if (selisih < masaNormatif) {
                    textWarning.textContent = `Perhatian: Batas kadaluarsa normatif bahan ini adalah ${masaNormatif} hari, tetapi tanggal expired yang dipilih hanya berselisih ${selisih} hari dari tanggal beli.`;
                    boxWarning.classList.remove('d-none');
                    return;
                }
            }
            boxWarning.classList.add('d-none');
        }

        function handleBahanChange(autoFillExpired = true) {
            const selectedOption = selectBahan.options[selectBahan.selectedIndex];
            labelSatuan.textContent = selectedOption.getAttribute('data-satuan') || 'Satuan';

            const masaNormatif = parseInt(selectedOption.getAttribute('data-kadaluarsa') || '30', 10);
            if (selectBahan.value) {
                infoNormatif.innerHTML = `Acuan kadaluarsa normatif bahan ini: <strong>${masaNormatif} hari</strong> dari tanggal beli.`;
                if (autoFillExpired && inputTglBeli.value) {
                    inputTglExpired.value = addDaysToDate(inputTglBeli.value, masaNormatif);
                }
            } else {
                infoNormatif.textContent = 'Pilih bahan untuk melihat acuan kadaluarsa normatif.';
            }
            checkWarningExpired();
        }

        function syncTanggal() {
            const tglBeli = inputTglBeli.value;
            if (tglBeli) {
                const minExp = addDaysToDate(tglBeli, 2);
                inputTglExpired.min = minExp;
                inputTglProduksi.max = tglBeli;

                if (inputTglProduksi.value && inputTglProduksi.value > tglBeli) {
                    inputTglProduksi.value = tglBeli;
                }

                if (selectBahan.value) {
                    const selectedOption = selectBahan.options[selectBahan.selectedIndex];
                    const masaNormatif = parseInt(selectedOption.getAttribute('data-kadaluarsa') || '30', 10);
                    inputTglExpired.value = addDaysToDate(tglBeli, masaNormatif);
                } else if (inputTglExpired.value && inputTglExpired.value < minExp) {
                    inputTglExpired.value = minExp;
                }
            }
            checkWarningExpired();
        }

        function updateNotaPreview(file) {
            if (!file) {
                labelBuktiNota.textContent = 'Pilih file foto/PDF atau gunakan tombol kamera...';
                previewWrapper.classList.add('d-none');
                previewImg.classList.add('d-none');
                previewPdf.classList.add('d-none');
                return;
            }

            labelBuktiNota.textContent = file.name;
            previewWrapper.classList.remove('d-none');

            if (file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewImg.src = e.target.result;
                    previewImg.classList.remove('d-none');
                    previewPdf.classList.add('d-none');
                };
                reader.readAsDataURL(file);
            } else {
                previewFilename.textContent = file.name;
                previewPdf.classList.remove('d-none');
                previewImg.classList.add('d-none');
            }
        }

        // Event listener Bukti Nota (Browse & Live Kamera)
        btnKameraNota.addEventListener('click', async function () {
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                try {
                    activeStream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: 'environment' } },
                        audio: false
                    });
                    videoEl.srcObject = activeStream;
                    $('#modalKameraLive').modal('show');
                    return;
                } catch (err) {
                    console.warn('Kamera live tidak tersedia, beralih ke input file:', err);
                }
            }
            kameraHelper.click();
        });

        btnJepretFoto.addEventListener('click', function () {
            if (!videoEl.videoWidth) return;
            canvasEl.width = videoEl.videoWidth;
            canvasEl.height = videoEl.videoHeight;
            canvasEl.getContext('2d').drawImage(videoEl, 0, 0);

            canvasEl.toBlob(function (blob) {
                const file = new File([blob], `nota_${Date.now()}.jpg`, { type: 'image/jpeg' });
                const dt = new DataTransfer();
                dt.items.add(file);
                inputBuktiNota.files = dt.files;
                updateNotaPreview(file);
                $('#modalKameraLive').modal('hide');
            }, 'image/jpeg', 0.9);
        });

        $('#modalKameraLive').on('hidden.bs.modal', stopWebcam);

        kameraHelper.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                const dt = new DataTransfer();
                dt.items.add(this.files[0]);
                inputBuktiNota.files = dt.files;
                updateNotaPreview(this.files[0]);
            }
        });

        inputBuktiNota.addEventListener('change', function () {
            updateNotaPreview(this.files && this.files[0] ? this.files[0] : null);
        });

        btnHapusNota.addEventListener('click', function () {
            inputBuktiNota.value = '';
            kameraHelper.value = '';
            updateNotaPreview(null);
        });

        // Event listener Bahan & Tanggal
        selectBahan.addEventListener('change', function () {
            handleBahanChange(true);
        });
        inputTglBeli.addEventListener('change', syncTanggal);
        inputTglExpired.addEventListener('change', checkWarningExpired);

        // Inisialisasi saat halaman pertama kali dimuat
        if (selectBahan.value) {
            handleBahanChange(!inputTglExpired.value);
        }
    });
</script>
@endsection