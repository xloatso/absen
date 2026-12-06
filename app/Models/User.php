<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'jam_masuk_standar',
        'jam_pulang_standar',
        'toleransi_menit',
        'mentor_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'toleransi_menit' => 'integer',
        ];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class);
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    public function bimbingan(): HasMany
    {
        return $this->hasMany(User::class, 'mentor_id');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(User::class, 'mentor_id');
    }

    public function isPeserta(): bool
    {
        return $this->role === 'peserta';
    }

    public function isMentor(): bool
    {
        return $this->role === 'mentor';
    }
}