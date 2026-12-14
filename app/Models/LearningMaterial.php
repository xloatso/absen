<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningMaterial extends Model
{
    public const TYPES = ['link', 'file', 'text'];

    protected $fillable = [
        'created_by',
        'judul',
        'deskripsi',
        'kategori',
        'jenis',
        'url',
        'file_path',
        'konten',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Published materials a participant may read: only those of their own mentor.
     */
    public function scopeVisibleTo(Builder $query, User $participant): Builder
    {
        return $query->where('is_published', true)->where('created_by', $participant->mentor_id);
    }
}
