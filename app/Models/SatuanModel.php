<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use App\Traits\EncryptsRouteKey;

class SatuanModel extends Model
{
    use HasUuids, EncryptsRouteKey;

    protected $table = 'satuans';
    protected $primaryKey = 'id_satuan';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['nama_satuan', 'singkatan'];

    public function bahans()
    {
        return $this->hasMany(BahanModel::class, 'id_satuan', 'id_satuan');
    }

    /**
     * Mengembalikan faktor pengali untuk mengonversi satuan beli ke satuan terkecil (gram / ml / unit).
     * Contoh: 1 kg = 1000 gram, 1 ons = 100 gram, 1 liter = 1000 ml, 1 gram = 1 gram.
     */
    public function getFaktorKonversiGramAttribute(): float
    {
        $kode = strtolower(trim($this->singkatan ?: $this->nama_satuan ?: ''));

        if (in_array($kode, ['kg', 'kilogram', 'kilo'])) {
            return 1000.0;
        }

        if (in_array($kode, ['ons', 'hg', 'hektogram'])) {
            return 100.0;
        }

        if (in_array($kode, ['l', 'ltr', 'liter'])) {
            return 1000.0;
        }

        // gram, gr, g, ml, pcs, butir, unit -> bernilai 1 satuan terkecil
        return 1.0;
    }
}