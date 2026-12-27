<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kelas extends Model
{
    protected $table = 'kelas';

    protected $fillable = [
        'tingkat',
        'nama_rombel',
        'nama_kelas',
    ];

    public function waliKelas(): HasOne
    {
        return $this->hasOne(Guru::class, 'wali_kelas_id');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'kelas_id')->where('is_active', true);
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'kelas_id');
    }
}
