<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Communication;
use App\Models\CommunicationReply;
use App\Models\InternalNotification;
use App\Models\Meeting;
use App\Models\Program;
use App\Models\User;
use App\Traits\StoresDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    use StoresDocuments;
    public function index(Request $request): View
    {
        $communications = Communication::with(['user.role', 'program', 'replies.user.role'])
            ->orderByDesc('pinned')
            ->latest()
            ->paginate(10);

        $meetings = Meeting::with(['organizer', 'program'])
            ->orderByDesc('scheduled_at')
            ->get();

        $notifications = InternalNotification::where('user_id', $request->user()->id)
            ->latest()
            ->take(15)
            ->get();

        $programs = Program::orderBy('title')->get();

        return view('communications.index', compact('communications', 'meetings', 'notifications', 'programs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:forum,announcement'],
            'program_id' => ['nullable', 'exists:programs,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'pinned' => ['nullable', 'boolean'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,webp,doc,docx', 'max:10240'],
        ]);

        if ($data['type'] === 'announcement' && ! $request->user()->hasRole(['admin', 'dmo', 'pemda'])) {
            abort(403, 'Hanya Admin, DMO, atau Pemda yang dapat menerbitkan pengumuman resmi.');
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment_file')) {
            $file = $request->file('attachment_file');
            $cat = str_starts_with((string) $file->getClientMimeType(), 'image/') ? 'poster' : 'lainnya';
            $doc = $this->storeAndRecordDocument($file, $cat, $data['title'], [
                'program_id' => $data['program_id'] ?? null,
            ]);
            $attachmentPath = $doc->file_path;
        }

        $comm = Communication::create([
            'user_id' => $request->user()->id,
            'program_id' => $data['program_id'] ?? null,
            'type' => $data['type'],
            'title' => $data['title'],
            'body' => $data['body'],
            'attachment_path' => $attachmentPath,
            'pinned' => $request->user()->hasRole(['admin', 'dmo']) && $request->boolean('pinned'),
        ]);

        if ($data['type'] === 'announcement') {
            User::where('id', '!=', $request->user()->id)->where('status', 'active')->each(function ($u) use ($comm) {
                InternalNotification::create([
                    'user_id' => $u->id,
                    'title' => 'Pengumuman Baru: ' . $comm->title,
                    'message' => str($comm->body)->limit(120),
                    'link' => route('communications.index'),
                ]);
            });
        }

        AuditLog::record('communication.created', 'Communication', $comm->id, ['type' => $comm->type]);

        return back()->with('success', 'Topik komunikasi berhasil dipublikasikan.');
    }

    public function reply(Request $request, Communication $communication): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string']]);

        CommunicationReply::create([
            'communication_id' => $communication->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return back()->with('success', 'Balasan berhasil ditambahkan.');
    }

    public function storeMeeting(Request $request): RedirectResponse
    {
        if (! $request->user()->hasRole(['admin', 'dmo', 'pemda'])) {
            abort(403, 'Hanya Admin, DMO, atau Pemda yang dapat menjadwalkan rapat koordinasi.');
        }

        $data = $request->validate([
            'program_id' => ['nullable', 'exists:programs,id'],
            'title' => ['required', 'string', 'max:255'],
            'agenda' => ['required', 'string'],
            'scheduled_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
        ]);

        $meeting = Meeting::create([
            'program_id' => $data['program_id'] ?? null,
            'organizer_id' => $request->user()->id,
            'title' => $data['title'],
            'agenda' => $data['agenda'],
            'scheduled_at' => $data['scheduled_at'],
            'location' => $data['location'] ?? 'Arunika Tourism Hub',
            'status' => 'scheduled',
        ]);

        AuditLog::record('meeting.created', 'Meeting', $meeting->id, ['title' => $meeting->title]);

        return back()->with('success', 'Agenda rapat koordinasi berhasil dijadwalkan.');
    }

    public function updateMeeting(Request $request, Meeting $meeting): RedirectResponse
    {
        if (! $request->user()->hasRole(['admin', 'dmo', 'pemda'])) {
            abort(403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:scheduled,completed,cancelled'],
            'minutes' => ['nullable', 'string'],
            'decisions_summary' => ['nullable', 'string'],
            'minutes_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'attendance_file' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,xlsx,docx', 'max:10240'],
        ]);

        if ($request->hasFile('minutes_file')) {
            $doc = $this->storeAndRecordDocument($request->file('minutes_file'), 'notulensi', 'Notulensi: ' . $meeting->title, [
                'program_id' => $meeting->program_id,
                'meeting_id' => $meeting->id,
            ]);
            $data['minutes_file_path'] = $doc->file_path;
        }

        if ($request->hasFile('attendance_file')) {
            $attDoc = $this->storeAndRecordDocument($request->file('attendance_file'), 'notulensi', 'Daftar Hadir: ' . $meeting->title, [
                'program_id' => $meeting->program_id,
                'meeting_id' => $meeting->id,
            ]);
            $data['attendance_file_path'] = $attDoc->file_path;
        }

        $meeting->update(collect($data)->except(['minutes_file', 'attendance_file'])->all());
        AuditLog::record('meeting.updated', 'Meeting', $meeting->id, ['status' => $data['status']]);

        return back()->with('success', 'Notulen dan keputusan rapat berhasil disimpan.');
    }
}
