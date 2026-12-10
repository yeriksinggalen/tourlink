<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indicator extends Model
{
    protected $fillable = [
        'code',
        'name',
        'module_group',
        'dimension',
        'unit',
        'target',
        'weight',
        'description',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'target' => 'decimal:2',
            'weight' => 'decimal:4',
            'active' => 'boolean',
        ];
    }

    public function assessmentScores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }
}
