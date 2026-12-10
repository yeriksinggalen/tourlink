<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Decision extends Model
{
    public const OUTCOME_CONTINUE = 'continue_expand';
    public const OUTCOME_FIX = 'fix_action_plan';
    public const OUTCOME_REDESIGN = 'redesign';

    protected $fillable = [
        'program_id',
        'decided_by',
        'readiness_score',
        'dss_wsm_score',
        'outcome',
        'threshold_snapshot',
        'dss_criteria_snapshot',
        'rationale',
        'date',
    ];

    protected function casts(): array
    {
        return [
            'readiness_score' => 'decimal:2',
            'dss_wsm_score' => 'decimal:2',
            'threshold_snapshot' => 'array',
            'dss_criteria_snapshot' => 'array',
            'date' => 'date',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function actionItems(): HasMany
    {
        return $this->hasMany(ActionItem::class);
    }

    public function getOutcomeLabelAttribute(): string
    {
        return match ($this->outcome) {
            self::OUTCOME_CONTINUE => 'Lanjutkan / Perluas Kemitraan',
            self::OUTCOME_FIX => 'Perbaiki & Rencana Aksi',
            self::OUTCOME_REDESIGN => 'Rancang Ulang Kemitraan',
            default => ucfirst($this->outcome),
        };
    }

    public function getOutcomeBadgeAttribute(): string
    {
        return match ($this->outcome) {
            self::OUTCOME_CONTINUE => 'success',
            self::OUTCOME_FIX => 'warning',
            self::OUTCOME_REDESIGN => 'danger',
            default => 'secondary',
        };
    }
}
