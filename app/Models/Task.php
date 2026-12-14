<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    public const STATUSES = ['todo', 'in_progress', 'submitted', 'revision', 'approved'];

    /** Statuses in which the participant can still work on or (re)submit the task. */
    public const OPEN_STATUSES = ['todo', 'in_progress', 'revision'];

    protected $fillable = [
        'user_id',
        'created_by',
        'judul',
        'deskripsi',
        'tenggat',
        'status',
        'catatan_pengumpulan',
        'lampiran_path',
        'submitted_at',
        'catatan_mentor',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $attributes = [
        'status' => 'todo',
    ];

    protected function casts(): array
    {
        return [
            'tenggat' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Tasks of participants supervised by the given mentor (ownership is defined by users.mentor_id).
     */
    public function scopeForMentor(Builder $query, User $mentor): Builder
    {
        return $query->whereHas('user', fn ($q) => $q->where('role', 'peserta')->where('mentor_id', $mentor->id));
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isOverdue(): bool
    {
        return $this->tenggat !== null
            && $this->isOpen()
            && $this->tenggat->toDateString() < Carbon::now('Asia/Jakarta')->toDateString();
    }
}
