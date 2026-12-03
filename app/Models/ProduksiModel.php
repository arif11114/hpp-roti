<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use App\Traits\EncryptsRouteKey;

class ProduksiModel extends Model
{
    use HasUuids, EncryptsRouteKey;

    protected $table = 'produksis';
    protected $primaryKey = 'id_produksi';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
    'id_produksi',
    'kode_produksi',
    'user_id',
    'tanggal_produksi',
    'total_gram_adonan',
    'total_unit_hasil',
    'total_biaya_bahan',
    'total_biaya_operasional',
    'total_hpp',
    'hpp_per_unit',
    'catatan',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function hasils()
    {
        return $this->hasMany(ProduksiHasilModel::class, 'id_produksi', 'id_produksi');
    }

    public function details()
    {
        return $this->hasMany(DetailProduksiModel::class, 'id_produksi', 'id_produksi');
    }
}