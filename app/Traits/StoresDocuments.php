<?php

namespace App\Traits;

use App\Models\Document;
use Illuminate\Http\UploadedFile;

trait StoresDocuments
{
    protected function storeAndRecordDocument(
        UploadedFile $file,
        string $category,
        string $title,
        array $relations = [],
        ?string $docNumber = null,
        ?string $description = null,
        ?int $userId = null
    ): Document {
        $folder = match ($category) {
            'mou' => 'documents/mou',
            'pks' => 'documents/pks',
            'poster' => 'documents/posters',
            'notulensi' => 'documents/notulensi',
            'kebijakan' => 'documents/policies',
            default => 'documents/evidences',
        };

        $path = $file->store($folder, 'public');

        return Document::create([
            'uploaded_by' => $userId ?? auth()->id(),
            'stakeholder_id' => $relations['stakeholder_id'] ?? auth()->user()?->stakeholder_id,
            'partnership_id' => $relations['partnership_id'] ?? null,
            'program_id' => $relations['program_id'] ?? null,
            'meeting_id' => $relations['meeting_id'] ?? null,
            'policy_id' => $relations['policy_id'] ?? null,
            'category' => $category,
            'document_number' => $docNumber,
            'title' => $title,
            'description' => $description,
            'document_date' => now()->toDateString(),
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }
}
