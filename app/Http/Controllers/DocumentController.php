<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Meeting;
use App\Models\Partnership;
use App\Models\Policy;
use App\Models\Program;
use App\Models\Stakeholder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Document::with(['uploader', 'stakeholder', 'partnership', 'program', 'meeting', 'policy']);

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }
        if ($request->filled('search')) {
            $term = '%' . $request->string('search')->trim() . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)
                ->orWhere('document_number', 'like', $term)
                ->orWhere('description', 'like', $term));
        }

        $documents = $query->latest('document_date')->latest('id')->paginate(12)->withQueryString();

        $counts = Document::selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $stakeholders = Stakeholder::orderBy('name')->get();
        $partnerships = Partnership::orderBy('title')->get();
        $programs = Program::orderBy('title')->get();
        $meetings = Meeting::orderByDesc('scheduled_at')->get();
        $policies = Policy::orderBy('title')->get();

        return view('documents.index', compact(
            'documents',
            'counts',
            'stakeholders',
            'partnerships',
            'programs',
            'meetings',
            'policies'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:' . implode(',', array_keys(Document::CATEGORIES))],
            'document_number' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'document_date' => ['nullable', 'date'],
            'stakeholder_id' => ['nullable', 'exists:stakeholders,id'],
            'partnership_id' => ['nullable', 'exists:partnerships,id'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'meeting_id' => ['nullable', 'exists:meetings,id'],
            'policy_id' => ['nullable', 'exists:policies,id'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,webp', 'max:10240'],
        ]);

        $uploaded = $request->file('file');
        $folder = match ($data['category']) {
            'mou' => 'documents/mou',
            'pks' => 'documents/pks',
            'poster' => 'documents/posters',
            'notulensi' => 'documents/notulensi',
            'kebijakan' => 'documents/policies',
            default => 'documents/evidences',
        };

        $path = $uploaded->store($folder, 'public');

        $doc = Document::create([
            'uploaded_by' => $request->user()->id,
            'stakeholder_id' => $data['stakeholder_id'] ?? $request->user()->stakeholder_id,
            'partnership_id' => $data['partnership_id'] ?? null,
            'program_id' => $data['program_id'] ?? null,
            'meeting_id' => $data['meeting_id'] ?? null,
            'policy_id' => $data['policy_id'] ?? null,
            'category' => $data['category'],
            'document_number' => $data['document_number'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'document_date' => $data['document_date'] ?? now()->toDateString(),
            'file_path' => $path,
            'original_name' => $uploaded->getClientOriginalName(),
            'mime_type' => $uploaded->getClientMimeType(),
            'file_size' => $uploaded->getSize(),
        ]);

        // Sinkronisasi path langsung ke entitas terkait bila dipilih
        if ($doc->partnership_id && $doc->category === 'mou') {
            Partnership::where('id', $doc->partnership_id)->update([
                'agreement_path' => $path,
                'mou_number' => $doc->document_number ?? Partnership::find($doc->partnership_id)?->mou_number,
            ]);
        }
        if ($doc->partnership_id && $doc->category === 'pks') {
            Partnership::where('id', $doc->partnership_id)->update([
                'pks_path' => $path,
                'pks_number' => $doc->document_number ?? Partnership::find($doc->partnership_id)?->pks_number,
            ]);
        }
        if ($doc->program_id && $doc->category === 'pks') {
            Program::where('id', $doc->program_id)->update(['pks_path' => $path]);
        }
        if ($doc->program_id && $doc->category === 'poster') {
            Program::where('id', $doc->program_id)->update(['poster_path' => $path]);
        }
        if ($doc->meeting_id && $doc->category === 'notulensi') {
            Meeting::where('id', $doc->meeting_id)->update(['minutes_file_path' => $path]);
        }
        if ($doc->policy_id && $doc->category === 'kebijakan') {
            Policy::where('id', $doc->policy_id)->update(['document_path' => $path]);
        }

        AuditLog::record('document.uploaded', 'Document', $doc->id, [
            'category' => $doc->category,
            'title' => $doc->title,
        ]);

        return back()->with('success', "Dokumen \"{$doc->title}\" berhasil diunggah dan diarsipkan.");
    }

    public function download(Document $document): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($document->file_path), 404, 'File tidak ditemukan di penyimpanan.');

        return Storage::disk('public')->download($document->file_path, $document->original_name ?: basename($document->file_path));
    }

    public function preview(Document $document): StreamedResponse
    {
        abort_unless(Storage::disk('public')->exists($document->file_path), 404, 'File tidak ditemukan di penyimpanan.');

        return Storage::disk('public')->response($document->file_path, $document->original_name ?: basename($document->file_path));
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole(['admin', 'dmo']) && $document->uploaded_by !== $user->id) {
            abort(403, 'Anda tidak berhak menghapus dokumen ini.');
        }

        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $title = $document->title;
        $document->delete();
        AuditLog::record('document.deleted', 'Document', null, ['title' => $title]);

        return back()->with('success', "Dokumen \"{$title}\" berhasil dihapus.");
    }
}
