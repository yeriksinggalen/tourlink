<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    public const CATEGORIES = [
        'mou' => 'MoU (Nota Kesepahaman)',
        'pks' => 'PKS (Perjanjian Kerja Sama)',
        'poster' => 'Poster Kegiatan',
        'notulensi' => 'Notulensi Rapat',
        'kebijakan' => 'Dokumen Kebijakan / Regulasi',
        'bukti_kegiatan' => 'Bukti Pelaksanaan / Dokumentasi',
        'lainnya' => 'Dokumen Pendukung Lainnya',
    ];

    protected $fillable = [
        'uploaded_by',
        'stakeholder_id',
        'partnership_id',
        'program_id',
        'meeting_id',
        'policy_id',
        'category',
        'document_number',
        'title',
        'description',
        'document_date',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function stakeholder(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class);
    }

    public function partnership(): BelongsTo
    {
        return $this->belongsTo(Partnership::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(Policy::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/')
            || preg_match('/\.(png|jpe?g|webp|gif)$/i', $this->file_path) === 1;
    }

    public function getIsPdfAttribute(): bool
    {
        return $this->mime_type === 'application/pdf'
            || str_ends_with(strtolower($this->file_path), '.pdf');
    }
}
