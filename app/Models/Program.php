<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $fillable = [
        'partnership_id',
        'policy_id',
        'lead_id',
        'title',
        'description',
        'target',
        'starts_at',
        'due_at',
        'status',
        'budget_limit',
        'output_summary',
        'outcome_summary',
        'pks_path',
        'poster_path',
        'cover_image_path',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'due_at' => 'date',
            'budget_limit' => 'decimal:2',
        ];
    }

    public function partnership(): BelongsTo
    {
        return $this->belongsTo(Partnership::class);
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class, 'lead_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(Allocation::class);
    }

    public function risks(): HasMany
    {
        return $this->hasMany(Risk::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class)->orderByDesc('date');
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class);
    }

    public function getAverageProgressAttribute(): float
    {
        $allocations = $this->allocations()->with('latestProgress')->get();
        if ($allocations->isEmpty()) {
            return 0.0;
        }

        $total = $allocations->sum(fn (Allocation $a) => $a->latestProgress?->progress_pct ?? 0);

        return round($total / $allocations->count(), 1);
    }
}
