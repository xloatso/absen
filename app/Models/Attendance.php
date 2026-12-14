<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    protected $fillable = [
        'user_id',
        'tanggal',
        'clock_in',
        'clock_out',
        'status',
        'menit_terlambat',
        'durasi_kerja_menit',
        'keterangan_izin',
        'bukti_izin_path',
        'status_izin',
        'catatan_mentor',
        'approved_by',
        'approved_at',
        'ip_clock_in',
        'ip_clock_out',
        'foto_clock_in_path',
        'foto_clock_out_path',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'approved_at' => 'datetime',
            'menit_terlambat' => 'integer',
            'durasi_kerja_menit' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function dailyLog(): HasOne
    {
        return $this->hasOne(DailyLog::class);
    }
}
