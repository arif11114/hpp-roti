<?php

namespace App\Http\Controllers;

use App\Models\BahanModel;
use App\Models\DetailProduksiModel;
use App\Models\ProdukModel;
use App\Models\ProduksiModel;
use App\Models\StokBahanModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ProduksiController extends Controller
{
    public function index()
    {
        $produksis = ProduksiModel::with(['produk', 'user', 'details.bahan.satuan'])
            ->orderBy('tanggal_produksi', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        // Hitung frekuensi produksi hari ini
        $produksiHariIni = ProduksiModel::whereDate('tanggal_produksi', today())->count();

        return view('produksi.index', compact('produksis', 'produksiHariIni'));
    }

    public function create()
    {
        $produks = ProdukModel::with(['reseps.bahan.satuan', 'reseps.bahan.stokBahans'])
            ->orderBy('nama_produk', 'asc')
            ->get();

        // Data seluruh bahan beserta stok tersedia & rata-rata pemakaian harian untuk Analisis AI
        $bahans = BahanModel::with(['satuan', 'stokBahans'])->orderBy('nama_bahan', 'asc')->get()->map(function ($b) {
            return [
                'id_bahan'        => $b->id_bahan,
                'nama_bahan'      => $b->nama_bahan,
                'satuan'          => $b->satuan->singkatan ?? '',
                'stok_tersedia'   => (float) $b->total_stok_tersedia,
                'rata_harian'     => (float) $b->rata_rata_pemakaian_harian,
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
            'tanggal_produksi' => 'required|date',
            'items'            => 'required|array|min:1',
            'items.*.id_produk'=> 'required|exists:produks,id_produk|distinct',
            'items.*.jumlah_unit' => 'required|integer|min:1',
            'catatan'          => 'nullable|string',
        ], [
            'items.required'             => 'Minimal pilih 1 jenis roti untuk diproduksi.',
            'items.*.id_produk.distinct' => 'Jenis roti tidak boleh duplikat dalam satu sesi produksi.',
            'items.*.jumlah_unit.min'    => 'Jumlah roti yang dihasilkan minimal 1 pcs.',
        ]);

        try {
            DB::transaction(function () use ($request) {
                foreach ($request->items as $item) {
                    $produk = ProdukModel::with('reseps.bahan.satuan')->findOrFail($item['id_produk']);

                    if ($produk->reseps->isEmpty()) {
                        throw new \Exception("Produk {$produk->nama_produk} belum memiliki komposisi resep bahan baku.");
                    }

                    $jumlahUnit = (int) $item['jumlah_unit'];
                    $porsiStandar = max(1, (int) $produk->porsi_per_batch);
                    // Konversi otomatis proporsi adonan berdasarkan jumlah pcs yang dibuat
                    $rasioAdonan = round($jumlahUnit / $porsiStandar, 4);

                    $totalBiayaOperasional = (int) round($rasioAdonan * $produk->biaya_operasional);
                    $totalBiayaBahan = 0;

                    $produksi = ProduksiModel::create([
                        'kode_produksi'           => $this->generateKodeProduksi(),
                        'id_produk'               => $produk->id_produk,
                        'user_id'                 => Auth::id(),
                        'tanggal_produksi'        => $request->tanggal_produksi,
                        'jumlah_batch'            => round($rasioAdonan, 2),
                        'total_unit_hasil'        => $jumlahUnit,
                        'total_biaya_bahan'       => 0,
                        'total_biaya_operasional' => $totalBiayaOperasional,
                        'total_hpp'               => 0,
                        'hpp_per_unit'            => 0,
                        'catatan'                 => $request->catatan,
                    ]);

                    foreach ($produk->reseps as $resep) {
                        $kebutuhan = round($resep->jumlah_takaran * $rasioAdonan, 2);

                        // Potong stok secara FEFO (First Expired, First Out)
                        $batches = StokBahanModel::where('id_bahan', $resep->id_bahan)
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

                        $totalTersedia = $batches->sum('sisa_stok');
                        if ($totalTersedia < $kebutuhan) {
                            $namaBahan = $resep->bahan->nama_bahan ?? 'Bahan';
                            $satuan = $resep->bahan->satuan->singkatan ?? '';
                            throw new \Exception("Stok aktif {$namaBahan} tidak cukup untuk memproduksi {$jumlahUnit} pcs {$produk->nama_produk}. Butuh: {$kebutuhan} {$satuan}, Tersedia: {$totalTersedia} {$satuan}.");
                        }

                        $sisaKebutuhan = $kebutuhan;

                        foreach ($batches as $batch) {
                            if ($sisaKebutuhan <= 0) {
                                break;
                            }

                            $ambil = min((float) $batch->sisa_stok, $sisaKebutuhan);
                            $hargaSatuan = $batch->jumlah > 0 ? ($batch->harga_beli / $batch->jumlah) : 0;
                            $subtotal = (int) round($ambil * $hargaSatuan);

                            DetailProduksiModel::create([
                                'id_produksi'        => $produksi->id_produksi,
                                'id_bahan'           => $resep->id_bahan,
                                'id_stok'            => $batch->id_stok,
                                'jumlah_terpakai'    => $ambil,
                                'harga_satuan_batch' => (int) round($hargaSatuan),
                                'subtotal_biaya'     => $subtotal,
                            ]);

                            $batch->decrement('sisa_stok', $ambil);

                            $totalBiayaBahan += $subtotal;
                            $sisaKebutuhan = round($sisaKebutuhan - $ambil, 2);
                        }
                    }

                    $totalHpp = $totalBiayaBahan + $totalBiayaOperasional;
                    $hppPerUnit = $jumlahUnit > 0 ? (int) round($totalHpp / $jumlahUnit) : 0;

                    $produksi->update([
                        'total_biaya_bahan' => $totalBiayaBahan,
                        'total_hpp'         => $totalHpp,
                        'hpp_per_unit'      => $hppPerUnit,
                    ]);
                }
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('produksi.index')->with('success', 'Produksi berhasil diproses! Stok bahan otomatis terpotong (FEFO) dan HPP telah dihitung.');
    }

    public function show(ProduksiModel $produksi)
    {
        $produksi->load(['produk', 'user', 'details.bahan.satuan', 'details.stokBahan.supplier']);
        return view('produksi.show', compact('produksi'));
    }

    public function destroy(ProduksiModel $produksi)
    {
        DB::transaction(function () use ($produksi) {
            $produksi->load('details');

            foreach ($produksi->details as $detail) {
                StokBahanModel::where('id_stok', $detail->id_stok)
                    ->increment('sisa_stok', $detail->jumlah_terpakai);
            }

            $produksi->delete();
        });

        return redirect()->route('produksi.index')->with('success', 'Transaksi produksi dibatalkan dan stok bahan telah dikembalikan ke gudang.');
    }
}