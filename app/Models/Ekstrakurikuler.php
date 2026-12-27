<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ekstrakurikuler extends Model
{
    protected $table = 'ekstrakurikuler';

    protected $fillable = [
        'nama',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'lokasi',
        'pembina_id',
        'kuota',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'kuota' => 'integer',
        ];
    }

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'pembina_id');
    }

    public function pembinaList(): BelongsToMany
    {
        return $this->belongsToMany(Guru::class, 'guru_ekskul', 'ekskul_id', 'guru_id');
    }

    public function anggota(): BelongsToMany
    {
        return $this->belongsToMany(Siswa::class, 'siswa_ekskul', 'ekskul_id', 'siswa_id')
            ->withPivot('joined_at');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'ekskul_id');
    }

    public function getRentangJamAttribute(): string
    {
        return substr((string) $this->jam_mulai, 0, 5) . ' - ' . substr((string) $this->jam_selesai, 0, 5);
    }
}
