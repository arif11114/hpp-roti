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

    protected $fillable = ['id_satuan', 'nama_bahan', 'masa_kadaluarsa_hari'];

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