<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partnership extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_REVISION_REQUESTED = 'revision_requested';
    public const STATUS_PENDING_APPROVALS = 'pending_approvals';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'proposer_id',
        'reviewed_by',
        'parent_partnership_id',
        'title',
        'mou_number',
        'pks_number',
        'objective',
        'partnership_type',
        'rights_obligations',
        'expected_benefits',
        'initial_risks',
        'status',
        'review_notes',
        'agreement_path',
        'pks_path',
        'starts_at',
        'ends_at',
        'revision_count',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function proposer(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class, 'proposer_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function parentPartnership(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_partnership_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(self::class, 'parent_partnership_id');
    }

    public function parties(): HasMany
    {
        return $this->hasMany(PartnershipParty::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PartnershipHistory::class)->orderByDesc('created_at');
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function allRequiredPartiesApproved(): bool
    {
        $required = $this->parties()->where('requires_approval', true)->get();
        if ($required->isEmpty()) {
            return false;
        }

        return $required->every(fn (PartnershipParty $party) => $party->approval_status === 'approved');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'success',
            self::STATUS_PENDING_APPROVALS, self::STATUS_UNDER_REVIEW, self::STATUS_SUBMITTED => 'info',
            self::STATUS_REVISION_REQUESTED => 'warning',
            self::STATUS_REJECTED, self::STATUS_CLOSED => 'danger',
            default => 'secondary',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draf',
            self::STATUS_SUBMITTED => 'Diajukan',
            self::STATUS_UNDER_REVIEW => 'Verifikasi DMO',
            self::STATUS_REVISION_REQUESTED => 'Perlu Revisi',
            self::STATUS_PENDING_APPROVALS => 'Menunggu Persetujuan Pihak',
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_CLOSED => 'Ditutup',
            self::STATUS_EXPIRED => 'Berakhir',
            default => ucfirst($this->status),
        };
    }
}
