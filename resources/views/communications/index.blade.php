@extends('layouts.app')

@section('title', 'Komunikasi & Koordinasi')
@section('page-title', 'Module 5 — Communication & Coordination')
@section('page-subtitle', 'Forum kolaborasi, pengumuman resmi, notifikasi internal, agenda & notulen rapat')

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="tl-card p-3 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-megaphone text-primary me-1"></i> Buat Topik Forum / Pengumuman</h6>
            <form method="POST" action="{{ route('communications.store') }}" enctype="multipart/form-data" class="row g-2">
                @csrf
                <div class="col-md-4">
                    <select name="type" class="form-select form-select-sm" required>
                        <option value="forum">Forum Diskusi</option>
                        @if(auth()->user()->hasRole(['admin', 'dmo', 'pemda']))
                            <option value="announcement">Pengumuman Resmi</option>
                        @endif
                    </select>
                </div>
                <div class="col-md-8">
                    <select name="program_id" class="form-select form-select-sm">
                        <option value="">-- Terkait Umum Destinasi --</option>
                        @foreach($programs as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="Judul diskusi atau pengumuman..." required>
                </div>
                <div class="col-12">
                    <textarea name="body" rows="2" class="form-control form-control-sm" placeholder="Isi pesan koordinasi..." required></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label small text-muted mb-1">Lampiran Poster / Surat Undangan (Opsional)</label>
                    <input type="file" name="attachment_file" class="form-control form-control-sm">
                </div>
                <div class="col-12 d-flex justify-content-between align-items-center">
                    @if(auth()->user()->hasRole(['admin', 'dmo']))
                        <div class="form-check small">
                            <input class="form-check-input" type="checkbox" name="pinned" value="1" id="pinnedCheck">
                            <label class="form-check-label" for="pinnedCheck">Sematkan (Pin)</label>
                        </div>
                    @else
                        <div></div>
                    @endif
                    <button class="btn btn-sm btn-primary">Publikasikan</button>
                </div>
            </form>
        </div>

        @foreach($communications as $c)
            <div class="tl-card p-3 mb-3 {{ $c->pinned ? 'border-primary' : '' }}">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div>
                        <span class="badge bg-{{ $c->type === 'announcement' ? 'danger' : 'info' }} me-1">
                            {{ $c->type === 'announcement' ? 'Pengumuman' : 'Forum' }}
                        </span>
                        @if($c->pinned)<span class="badge bg-warning text-dark">Disematkan</span>@endif
                        <strong class="ms-1">{{ $c->title }}</strong>
                    </div>
                    <small class="text-muted">{{ $c->created_at->diffForHumans() }}</small>
                </div>
                <div class="small text-muted mb-2">Oleh {{ $c->user?->name }} ({{ $c->user?->role?->name }})
                    @if($c->program) • Program: {{ $c->program->title }} @endif
                </div>
                <p class="small mb-2">{{ $c->body }}</p>
                @if($c->attachment_path)
                    <div class="mb-2">
                        <a href="{{ asset('storage/' . $c->attachment_path) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0">
                            <i class="bi bi-paperclip me-1"></i> Lihat Lampiran / Poster
                        </a>
                    </div>
                @endif

                @if($c->replies->isNotEmpty())
                    <div class="bg-light rounded p-2 mb-2">
                        @foreach($c->replies as $reply)
                            <div class="small border-bottom py-1">
                                <strong>{{ $reply->user?->name }}</strong>: {{ $reply->body }}
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('communications.reply', $c) }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="body" class="form-control form-control-sm" placeholder="Tulis balasan koordinasi..." required>
                    <button class="btn btn-sm btn-outline-primary">Balas</button>
                </form>
            </div>
        @endforeach
        {{ $communications->links() }}
    </div>

    <div class="col-lg-5">
        <div class="tl-photo-card mb-4">
            <img src="{{ asset('images/arunika/rapat-dmo.jpg') }}" alt="Koordinasi Multipihak Pesisir Arunika" class="tl-photo-thumb" style="height:150px;">
            <div class="p-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-calendar-event text-success me-1"></i> Agenda, Notulen &amp; Keputusan Rapat</h6>
            @if(auth()->user()->hasRole(['admin', 'dmo', 'pemda']))
                <form method="POST" action="{{ route('meetings.store') }}" class="row g-2 mb-3 p-2 bg-light rounded">
                    @csrf
                    <div class="col-12"><input type="text" name="title" class="form-control form-control-sm" placeholder="Judul Rapat Koordinasi" required></div>
                    <div class="col-6"><input type="datetime-local" name="scheduled_at" class="form-control form-control-sm" required></div>
                    <div class="col-6"><input type="text" name="location" class="form-control form-control-sm" placeholder="Lokasi / Zoom"></div>
                    <div class="col-12"><textarea name="agenda" rows="2" class="form-control form-control-sm" placeholder="Agenda rapat..." required></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-success w-100">Jadwalkan Rapat</button></div>
                </form>
            @endif

            @foreach($meetings as $m)
                <div class="border rounded p-2 mb-2 small">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $m->title }}</strong>
                        <span class="badge bg-{{ $m->status === 'completed' ? 'success' : 'warning' }}">{{ $m->status }}</span>
                    </div>
                    <div class="text-muted">{{ $m->scheduled_at->format('d M Y H:i') }} • {{ $m->location }}</div>
                    <div class="mt-1"><strong>Agenda:</strong> {!! nl2br(e($m->agenda)) !!}</div>
                    @if($m->minutes)
                        <div class="mt-1 text-dark"><strong>Notulen:</strong> {{ $m->minutes }}</div>
                    @endif
                    @if($m->decisions_summary)
                        <div class="mt-1 text-success"><strong>Keputusan:</strong> {{ $m->decisions_summary }}</div>
                    @endif
                    <div class="d-flex flex-wrap gap-1 mt-2">
                        @if($m->minutes_file_path)
                            <a href="{{ asset('storage/' . $m->minutes_file_path) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0">
                                <i class="bi bi-file-earmark-pdf me-1"></i> Unduh Notulensi
                            </a>
                        @endif
                        @if($m->attendance_file_path)
                            <a href="{{ asset('storage/' . $m->attendance_file_path) }}" target="_blank" class="btn btn-xs btn-outline-secondary py-0">
                                <i class="bi bi-people me-1"></i> Daftar Hadir
                            </a>
                        @endif
                    </div>

                    @if(auth()->user()->hasRole(['admin', 'dmo', 'pemda']))
                        <form method="POST" action="{{ route('meetings.update', $m) }}" enctype="multipart/form-data" class="mt-2 pt-2 border-top row g-1">
                            @csrf @method('PUT')
                            <div class="col-4">
                                <select name="status" class="form-select form-select-sm">
                                    <option value="scheduled" @selected($m->status === 'scheduled')>Terjadwal</option>
                                    <option value="completed" @selected($m->status === 'completed')>Selesai</option>
                                    <option value="cancelled" @selected($m->status === 'cancelled')>Dibatalkan</option>
                                </select>
                            </div>
                            <div class="col-8"><input type="text" name="decisions_summary" value="{{ $m->decisions_summary }}" class="form-control form-control-sm" placeholder="Ringkasan keputusan..."></div>
                            <div class="col-12"><input type="text" name="minutes" value="{{ $m->minutes }}" class="form-control form-control-sm" placeholder="Catat notulen rapat..."></div>
                            <div class="col-5"><input type="file" name="minutes_file" class="form-control form-control-sm" title="Upload PDF Notulensi"></div>
                            <div class="col-5"><input type="file" name="attendance_file" class="form-control form-control-sm" title="Upload Daftar Hadir"></div>
                            <div class="col-2"><button class="btn btn-sm btn-outline-primary w-100">Simpan</button></div>
                        </form>
                    @endif
                </div>
            @endforeach
            </div>
        </div>

        <div class="tl-card p-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-bell text-warning me-1"></i> Notifikasi Internal Anda</h6>
            @forelse($notifications as $n)
                <div class="border-bottom py-2 small d-flex justify-content-between">
                    <div>
                        <div class="fw-semibold">{{ $n->title }}</div>
                        <div class="text-muted">{{ $n->message }}</div>
                    </div>
                    <form method="POST" action="{{ route('notifications.read', $n) }}">
                        @csrf
                        <button class="btn btn-sm btn-link p-0">Baca</button>
                    </form>
                </div>
            @empty
                <div class="text-muted small">Tidak ada notifikasi.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
