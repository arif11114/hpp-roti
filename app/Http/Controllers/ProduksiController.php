<?php

namespace App\Http\Controllers;

use App\Models\BahanModel;
use App\Models\DetailProduksiModel;
use App\Models\ProdukModel;
use App\Models\ProduksiHasilModel;
use App\Models\ProduksiModel;
use App\Models\StokBahanModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProduksiController extends Controller
{
    public function index()
    {
        $produksis = ProduksiModel::with(['hasils.produk', 'user', 'details.bahan.satuan'])
            ->orderBy('tanggal_produksi', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $produksiHariIni = ProduksiModel::whereDate('tanggal_produksi', today())->count();

        return view('produksi.index', compact('produksis', 'produksiHariIni'));
    }

    public function create()
    {
        $produks = ProdukModel::orderBy('nama_produk', 'asc')->get();

        // Data bahan baku lengkap dengan konversi gram, stok tersedia, dan harga per gram
        $bahans = BahanModel::with(['satuan', 'stokBahans'])
            ->orderBy('nama_bahan', 'asc')
            ->get()
            ->map(function ($b) {
                $faktor = $b->satuan ? (float) $b->satuan->faktor_konversi_gram : 1.0;
                $stokUnit = (float) $b->total_stok_tersedia;
                $stokGram = round($stokUnit * $faktor, 2);

                // Pastikan harga rata-rata per gram terisi
                $hargaPerGram = (float) $b->harga_rata_rata;
                if ($hargaPerGram <= 0) {
                    $hargaPerGram = $b->hitungDanSimpanHargaRataRata();
                }

                return [
                    'id_bahan'       => $b->id_bahan,
                    'nama_bahan'     => $b->nama_bahan,
                    'satuan_asli'    => $b->satuan->singkatan ?? 'unit',
                    'faktor_gram'    => $faktor,
                    'stok_unit'      => $stokUnit,
                    'stok_gram'      => $stokGram,
                    'harga_per_gram' => $hargaPerGram,
                    'rata_harian'    => (float) $b->rata_rata_pemakaian_harian,
                ];
            });

        $kodeOtomatis = $this->generateKodeProduksi();
        $produksiHariIni = ProduksiModel::whereDate('tanggal_produksi', today())->count();

        return view('produksi.create', compact('produks', 'bahans', 'kodeOtomatis', 'produksiHariIni'));
    }

    private function generateKodeProduksi(): string
    {
        $prefix = 'PRD-' . date('Ymd') . '-';
        $last = ProduksiModel::where('kode_produksi', 'like', $prefix . '%')
            ->orderBy('kode_produksi', 'desc')
            ->first();

        $nextNumber = 1;
        if ($last) {
            $lastSeq = (int) substr($last->kode_produksi, -3);
            $nextNumber = $lastSeq + 1;
        }

        return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal_produksi'       => 'required|date',
            'biaya_operasional'      => 'nullable|numeric|min:0',
            'bahans'                 => 'required|array|min:1',
            'bahans.*.id_bahan'      => 'required|exists:bahans,id_bahan|distinct',
            'bahans.*.jumlah_gram'   => 'required|numeric|min:0.1',
            'hasils'                 => 'required|array|min:1',
            'hasils.*.id_produk'     => 'required|exists:produks,id_produk|distinct',
            'hasils.*.jumlah_unit'   => 'required|integer|min:1',
            'catatan'                => 'nullable|string',
        ], [
            'bahans.required'              => 'Minimal masukkan 1 komposisi bahan baku.',
            'bahans.*.id_bahan.distinct'   => 'Bahan baku tidak boleh duplikat dalam satu adonan.',
            'bahans.*.jumlah_gram.min'     => 'Takaran gram bahan minimal 0.1 gram.',
            'hasils.required'              => 'Minimal pilih 1 jenis roti yang dihasilkan.',
            'hasils.*.id_produk.distinct'  => 'Jenis roti hasil tidak boleh duplikat.',
            'hasils.*.jumlah_unit.min'     => 'Jumlah roti yang dihasilkan minimal 1 pcs.',
        ]);

        // Hitung total gram adonan
        $totalGramAdonan = 0;
        foreach ($request->bahans as $itemBahan) {
            $totalGramAdonan += (float) $itemBahan['jumlah_gram'];
        }

        if (round($totalGramAdonan, 2) <= 0) {
            return back()->withInput()->with('error', 'Total berat adonan harus lebih dari 0 gram.');
        }

        $totalUnitHasil = 0;
        foreach ($request->hasils as $itemHasil) {
            $totalUnitHasil += (int) $itemHasil['jumlah_unit'];
        }

        try {
            DB::transaction(function () use ($request, $totalGramAdonan, $totalUnitHasil) {
                $totalBiayaOperasional = (int) round((float) ($request->biaya_operasional ?? 0));
                $totalBiayaBahan = 0;

                $produksi = ProduksiModel::create([
                    'kode_produksi'           => $this->generateKodeProduksi(),
                    'user_id'                 => Auth::id(),
                    'tanggal_produksi'        => $request->tanggal_produksi,
                    'total_gram_adonan'       => round($totalGramAdonan, 2),
                    'total_unit_hasil'        => $totalUnitHasil,
                    'total_biaya_bahan'       => 0,
                    'total_biaya_operasional' => $totalBiayaOperasional,
                    'total_hpp'               => 0,
                    'hpp_per_unit'            => 0,
                    'catatan'                 => $request->catatan,
                ]);

                // 1. Proses pemakaian tiap bahan (konversi gram -> satuan gudang + potong FEFO)
                foreach ($request->bahans as $itemBahan) {
                    $bahan = BahanModel::with('satuan')->findOrFail($itemBahan['id_bahan']);
                    $faktorGram = $bahan->satuan ? (float) $bahan->satuan->faktor_konversi_gram : 1.0;
                    if ($faktorGram <= 0) {
                        $faktorGram = 1.0;
                    }

                    $kebutuhanGram = (float) $itemBahan['jumlah_gram'];
                    // Konversi gram pemakaian menjadi satuan stok gudang (misal 50 gr / 1000 = 0.05 kg)
                    $kebutuhanUnitGudang = round($kebutuhanGram / $faktorGram, 4);

                    $batches = StokBahanModel::where('id_bahan', $bahan->id_bahan)
                        ->where('sisa_stok', '>', 0)
                        ->where(function ($q) use ($request) {
                            $q->whereNull('tanggal_expired')
                              ->orWhere('tanggal_expired', '>=', $request->tanggal_produksi);
                        })
                        ->orderByRaw('CASE WHEN tanggal_expired IS NULL THEN 1 ELSE 0 END ASC')
                        ->orderBy('tanggal_expired', 'asc')
                        ->orderBy('tanggal_transaksi', 'asc')
                        ->lockForUpdate()
                        ->get();

                    $totalTersediaUnit = (float) $batches->sum('sisa_stok');
                    $totalTersediaGram = round($totalTersediaUnit * $faktorGram, 2);

                    if ($totalTersediaUnit + 0.0001 < $kebutuhanUnitGudang) {
                        $satuan = $bahan->satuan->singkatan ?? '';
                        throw new \Exception("Stok aktif {$bahan->nama_bahan} tidak mencukupi! Butuh: {$kebutuhanGram} gr ({$kebutuhanUnitGudang} {$satuan}), Tersedia di gudang: {$totalTersediaGram} gr ({$totalTersediaUnit} {$satuan}).");
                    }

                    $sisaKebutuhanUnit = $kebutuhanUnitGudang;

                    foreach ($batches as $batch) {
                        if ($sisaKebutuhanUnit <= 0.00001) {
                            break;
                        }

                        $ambilUnit = min((float) $batch->sisa_stok, $sisaKebutuhanUnit);
                        $ambilGram = round($ambilUnit * $faktorGram, 2);
                        $hargaPerUnitBeli = $batch->jumlah > 0 ? ($batch->harga_beli / $batch->jumlah) : 0;
                        $subtotalBiaya = (int) round($ambilUnit * $hargaPerUnitBeli);

                        DetailProduksiModel::create([
                            'id_produksi'        => $produksi->id_produksi,
                            'id_bahan'           => $bahan->id_bahan,
                            'id_stok'            => $batch->id_stok,
                            'jumlah_gram'        => $ambilGram,
                            'jumlah_terpakai'    => round($ambilUnit, 4),
                            'harga_satuan_batch' => (int) round($hargaPerUnitBeli),
                            'subtotal_biaya'     => $subtotalBiaya,
                        ]);

                        $batch->decrement('sisa_stok', round($ambilUnit, 4));

                        $totalBiayaBahan += $subtotalBiaya;
                        $sisaKebutuhanUnit = round($sisaKebutuhanUnit - $ambilUnit, 4);
                    }

                    // Perbarui harga rata-rata per gram setelah pemotongan stok
                    $bahan->hitungDanSimpanHargaRataRata();
                }

                $totalHpp = $totalBiayaBahan + $totalBiayaOperasional;
                $hppRataPerUnit = $totalUnitHasil > 0 ? (int) round($totalHpp / $totalUnitHasil) : 0;
                $beratRataPerUnit = $totalUnitHasil > 0 ? round($totalGramAdonan / $totalUnitHasil, 2) : 0;

                $produksi->update([
                    'total_biaya_bahan' => $totalBiayaBahan,
                    'total_hpp'         => $totalHpp,
                    'hpp_per_unit'      => $hppRataPerUnit,
                ]);

                // 2. Simpan beberapa jenis roti yang dihasilkan beserta alokasi HPP masing-masing
                foreach ($request->hasils as $itemHasil) {
                    $jumlahUnit = (int) $itemHasil['jumlah_unit'];
                    $proporsi = $totalUnitHasil > 0 ? ($jumlahUnit / $totalUnitHasil) : 0;
                    $alokasiHpp = (int) round($totalHpp * $proporsi);
                    $hppJenisIni = $jumlahUnit > 0 ? (int) round($alokasiHpp / $jumlahUnit) : 0;

                    ProduksiHasilModel::create([
                        'id_produksi'         => $produksi->id_produksi,
                        'id_produk'           => $itemHasil['id_produk'],
                        'jumlah_unit'         => $jumlahUnit,
                        'berat_per_unit_gram' => $beratRataPerUnit,
                        'alokasi_hpp'         => $alokasiHpp,
                        'hpp_per_unit'        => $hppJenisIni,
                    ]);
                }
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('produksi.index')->with('success', 'Produksi adonan berhasil disimpan! Stok gudang otomatis terpotong (FEFO) dan HPP tiap jenis roti telah dihitung.');
    }

    public function show(ProduksiModel $produksi)
    {
        $produksi->load(['hasils.produk', 'user', 'details.bahan.satuan', 'details.stokBahan.supplier']);
        return view('produksi.show', compact('produksi'));
    }

    public function destroy(ProduksiModel $produksi)
    {
        DB::transaction(function () use ($produksi) {
            $produksi->load('details.bahan');

            foreach ($produksi->details as $detail) {
                StokBahanModel::where('id_stok', $detail->id_stok)
                    ->increment('sisa_stok', $detail->jumlah_terpakai);

                if ($detail->bahan) {
                    $detail->bahan->hitungDanSimpanHargaRataRata();
                }
            }

            $produksi->delete();
        });

        return redirect()->route('produksi.index')->with('success', 'Transaksi produksi dibatalkan dan seluruh stok bahan telah dikembalikan ke gudang.');
    }
}