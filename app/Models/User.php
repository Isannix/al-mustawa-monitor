<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'username',
        'password',
        'nama',
        'role',
        'is_active',
        'must_change_password',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'user_id');
    }

    public function anakList(): HasMany
    {
        return $this->hasMany(Siswa::class, 'wali_user_id');
    }

    public function getInisialAttribute(): string
    {
        $clean = preg_replace('/^(Ust\.|Ustadzah|Wali)\s+/i', '', $this->nama ?? '');
        $parts = preg_split('/\s+/', trim($clean));
        $init = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            if ($p !== '') {
                $init .= mb_strtoupper(mb_substr($p, 0, 1));
            }
        }
        return $init ?: '?';
    }
}
