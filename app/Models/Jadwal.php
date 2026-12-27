<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jadwal extends Model
{
    protected $table = 'jadwal';

    protected $fillable = [
        'tahun_ajaran_id',
        'kelas_id',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'kategori',
        'kegiatan_id',
        'ekskul_id',
        'nama_kegiatan',
        'guru_id',
        'auto_publish',
        'publish_at',
        'expire_at',
        'manual_active',
    ];

    protected function casts(): array
    {
        return [
            'auto_publish' => 'boolean',
            'manual_active' => 'boolean',
            'publish_at' => 'date',
            'expire_at' => 'date',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function kegiatanMaster(): BelongsTo
    {
        return $this->belongsTo(KegiatanMaster::class, 'kegiatan_id');
    }

    public function ekskul(): BelongsTo
    {
        return $this->belongsTo(Ekstrakurikuler::class, 'ekskul_id');
    }

    public function getRentangJamAttribute(): string
    {
        return substr((string) $this->jam_mulai, 0, 5) . '-' . substr((string) $this->jam_selesai, 0, 5);
    }
}
