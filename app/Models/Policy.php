<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Policy extends Model
{
    protected $fillable = [
        'owner_id',
        'title',
        'reference',
        'category',
        'summary',
        'effective_at',
        'document_path',
        'status',
        'implementation_status',
        'gap_analysis',
        'governance_score',
        'accountability_score',
        'adaptive_score',
        'resilience_score',
    ];

    protected function casts(): array
    {
        return [
            'effective_at' => 'date',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class, 'owner_id');
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function getAverageGovernanceScoreAttribute(): float
    {
        return round((
            $this->governance_score +
            $this->accountability_score +
            $this->adaptive_score +
            $this->resilience_score
        ) / 4, 2);
    }
}
