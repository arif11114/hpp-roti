<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ProduksiHasilModel extends Model
{
    use HasUuids;

    protected $table = 'produksi_hasils';
    protected $primaryKey = 'id_produksi_hasil';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_produksi',
        'id_produk',
        'jumlah_unit',
        'berat_per_unit_gram',
        'alokasi_hpp',
        'hpp_per_unit',
    ];

    public function produksi()
    {
        return $this->belongsTo(ProduksiModel::class, 'id_produksi', 'id_produksi');
    }

    public function produk()
    {
        return $this->belongsTo(ProdukModel::class, 'id_produk', 'id_produk');
    }
}