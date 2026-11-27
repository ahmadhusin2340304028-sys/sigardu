<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpkPeriode extends Model
{
    protected $table = 'spk_periode';

    protected $fillable = ['tahun', 'triwulan', 'tanggal_akhir', 'dihitung_pada'];

    protected $casts = [
        'tahun' => 'integer',
        'triwulan' => 'integer',
        'tanggal_akhir' => 'date',
        'dihitung_pada' => 'datetime',
    ];

    public function hasil(): HasMany
    {
        return $this->hasMany(SpkHasil::class, 'spk_periode_id');
    }
}
