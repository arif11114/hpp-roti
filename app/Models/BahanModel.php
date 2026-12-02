<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Traits\EncryptsRouteKey;

class BahanModel extends Model
{
    use HasUuids, EncryptsRouteKey;

    protected $table = 'bahans';
    protected $primaryKey = 'id_bahan';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['id_satuan', 'nama_bahan', 'masa_kadaluarsa_hari', 'harga_rata_rata'];

    public function satuan()
    {
        return $this->belongsTo(SatuanModel::class, 'id_satuan', 'id_satuan');
    }

    public function stokBahans()
    {
        return $this->hasMany(StokBahanModel::class, 'id_bahan', 'id_bahan');
    }

    public function resepProduks()
    {
        return $this->hasMany(ResepProdukModel::class, 'id_bahan', 'id_bahan');
    }

    public function detailProduksis()
    {
        return $this->hasMany(DetailProduksiModel::class, 'id_bahan', 'id_bahan');
    }

    public function getTotalStokTersediaAttribute(): float
    {
        return (float) $this->stokBahans()->sum('sisa_stok');
    }

    public function getTotalStokGramAttribute(): float
    {
        $faktor = $this->satuan ? $this->satuan->faktor_konversi_gram : 1.0;
        return round($this->total_stok_tersedia * $faktor, 2);
    }

    /**
     * Menghitung ulang harga rata-rata (Moving Average) per satuan terkecil (gram)
     * berdasarkan batch stok yang masih memiliki sisa stok (atau riwayat pembelian terakhir jika stok 0).
     */
    public function hitungDanSimpanHargaRataRata(): float
    {
        $this->loadMissing('satuan');
        $faktor = $this->satuan ? $this->satuan->faktor_konversi_gram : 1.0;

        $stokAktif = $this->stokBahans()->where('sisa_stok', '>', 0)->get();

        $totalNilai = 0.0;
        $totalGram = 0.0;

        if ($stokAktif->isNotEmpty()) {
            foreach ($stokAktif as $batch) {
                $jumlahBeli = (float) $batch->jumlah;
                $sisaStok = (float) $batch->sisa_stok;
                if ($jumlahBeli <= 0) {
                    continue;
                }

                $hargaPerUnitBeli = (float) $batch->harga_beli / $jumlahBeli;
                $nilaiSisaBatch = $hargaPerUnitBeli * $sisaStok;
                $gramSisaBatch = $sisaStok * $faktor;

                $totalNilai += $nilaiSisaBatch;
                $totalGram += $gramSisaBatch;
            }
        } else {
            // Jika sisa_stok = 0 semua, ambil riwayat pembelian terakhir agar harga rata-rata tetap terbaca
            $batchTerakhir = $this->stokBahans()->latest('tanggal_transaksi')->first();
            if ($batchTerakhir && (float) $batchTerakhir->jumlah > 0) {
                $totalNilai = (float) $batchTerakhir->harga_beli;
                $totalGram = (float) $batchTerakhir->jumlah * $faktor;
            }
        }

        $hargaRataRata = $totalGram > 0 ? round($totalNilai / $totalGram, 4) : 0.0;

        $this->update(['harga_rata_rata' => $hargaRataRata]);

        return $hargaRataRata;
    }

    /**
     * Menghitung rata-rata pemakaian harian bahan dari riwayat produksi
     * (Total jumlah_terpakai dibagi jumlah hari aktif produksi bahan tersebut).
     */
    public function getRataRataPemakaianHarianAttribute(): float
    {
        $pemakaian = DB::table('detail_produksis')
            ->join('produksis', 'detail_produksis.id_produksi', '=', 'produksis.id_produksi')
            ->where('detail_produksis.id_bahan', $this->id_bahan)
            ->selectRaw('COALESCE(SUM(detail_produksis.jumlah_terpakai), 0) as total_pakai, COUNT(DISTINCT DATE(produksis.tanggal_produksi)) as total_hari')
            ->first();

        if (!$pemakaian || $pemakaian->total_hari <= 0) {
            return 0.0;
        }

        return round((float) $pemakaian->total_pakai / (int) $pemakaian->total_hari, 2);
    }

    /**
     * Warning aktif jika sudah ada riwayat pemakaian harian dan sisa stok < rata-rata pemakaian harian.
     */
    public function getIsStokMenipisAttribute(): bool
    {
        $rataRata = $this->rata_rata_pemakaian_harian;
        if ($rataRata <= 0) {
            return false;
        }

        return $this->total_stok_tersedia < $rataRata;
    }
}