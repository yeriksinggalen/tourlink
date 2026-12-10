<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DssEvaluation extends Model
{
    protected $fillable = [
        'partnership_id',
        'program_id',
        'evaluated_by',
        'title',
        'urgency_score',
        'impact_score',
        'feasibility_score',
        'inclusivity_score',
        'sustainability_score',
        'resource_availability_score',
        'weights_snapshot',
        'wsm_score',
        'priority_label',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'urgency_score' => 'decimal:2',
            'impact_score' => 'decimal:2',
            'feasibility_score' => 'decimal:2',
            'inclusivity_score' => 'decimal:2',
            'sustainability_score' => 'decimal:2',
            'resource_availability_score' => 'decimal:2',
            'weights_snapshot' => 'array',
            'wsm_score' => 'decimal:2',
        ];
    }

    public function partnership(): BelongsTo
    {
        return $this->belongsTo(Partnership::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}
