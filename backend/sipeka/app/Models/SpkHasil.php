<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpkHasil extends Model
{
    protected $table = 'spk_hasil';

    protected $guarded = [];

    protected $casts = [
        'peringkat' => 'integer',
        'nilai_c1' => 'float', 'nilai_c2' => 'float', 'nilai_c3' => 'float', 'nilai_c4' => 'float',
        'normalisasi_c1' => 'float', 'normalisasi_c2' => 'float',
        'normalisasi_c3' => 'float', 'normalisasi_c4' => 'float',
        'bobot_c1' => 'float', 'bobot_c2' => 'float', 'bobot_c3' => 'float', 'bobot_c4' => 'float',
        'skor_akhir' => 'float',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(SpkPeriode::class, 'spk_periode_id');
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class, 'bidang_id');
    }
}
