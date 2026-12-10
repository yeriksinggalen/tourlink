<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActionItem extends Model
{
    protected $fillable = [
        'decision_id',
        'owner_id',
        'description',
        'due_at',
        'status',
        'target',
        'evidence_path',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'date',
        ];
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(Decision::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class, 'owner_id');
    }
}
