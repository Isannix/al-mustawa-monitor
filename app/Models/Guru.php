<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Guru extends Model
{
    use SoftDeletes;

    protected $table = 'guru';

    protected $fillable = [
        'user_id',
        'nip',
        'nama',
        'wali_kelas_id',
        'no_hp',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'wali_kelas_id');
    }

    public function mapel(): BelongsToMany
    {
        return $this->belongsToMany(KegiatanMaster::class, 'guru_mapel', 'guru_id', 'kegiatan_id');
    }

    public function ekskulDibina(): BelongsToMany
    {
        return $this->belongsToMany(Ekstrakurikuler::class, 'guru_ekskul', 'guru_id', 'ekskul_id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'guru_id');
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(AbsensiGuru::class, 'guru_id');
    }

    /**
     * Daftar kelas yang berhak diakses guru ini (kelas perwalian + kelas di jadwal mengajarnya).
     */
    public function accessibleKelas(): Collection
    {
        $ids = collect();
        if ($this->wali_kelas_id) {
            $ids->push($this->wali_kelas_id);
        }
        $jadwalKelasIds = $this->jadwal()->distinct()->pluck('kelas_id');
        $ids = $ids->merge($jadwalKelasIds)->unique()->values();

        if ($ids->isEmpty()) {
            return Kelas::orderBy('tingkat')->orderBy('nama_kelas')->limit(1)->get();
        }

        return Kelas::whereIn('id', $ids)->orderBy('tingkat')->orderBy('nama_kelas')->get();
    }

    public function canAccessKelas(int $kelasId): bool
    {
        if ($this->wali_kelas_id === $kelasId) {
            return true;
        }
        return $this->jadwal()->where('kelas_id', $kelasId)->exists();
    }

    public function canManageEkskul(int $ekskulId): bool
    {
        return Ekstrakurikuler::where('id', $ekskulId)->where('pembina_id', $this->id)->exists()
            || $this->ekskulDibina()->where('ekskul_id', $ekskulId)->exists();
    }
}
