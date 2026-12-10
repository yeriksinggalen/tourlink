<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Allocation extends Model
{
    protected $fillable = [
        'program_id',
        'stakeholder_id',
        'resource_type',
        'contribution_description',
        'requested_amount',
        'allocated_amount',
        'realized_amount',
        'benefit_amount',
        'benefit_notes',
    ];

    protected function casts(): array
    {
        return [
            'requested_amount' => 'decimal:2',
            'allocated_amount' => 'decimal:2',
            'realized_amount' => 'decimal:2',
            'benefit_amount' => 'decimal:2',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function stakeholder(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class);
    }

    public function progressUpdates(): HasMany
    {
        return $this->hasMany(ProgressUpdate::class)->orderByDesc('reported_at');
    }

    public function latestProgress(): HasOne
    {
        return $this->hasOne(ProgressUpdate::class)->latestOfMany('reported_at');
    }
}
