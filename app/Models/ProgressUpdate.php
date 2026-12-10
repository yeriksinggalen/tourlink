<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressUpdate extends Model
{
    protected $fillable = [
        'allocation_id',
        'submitted_by',
        'reported_at',
        'progress_pct',
        'notes',
        'evidence_path',
        'validation_status',
        'validated_by',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'date',
            'validated_at' => 'datetime',
        ];
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(Allocation::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
