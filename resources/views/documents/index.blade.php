@extends('layouts.app')

@section('title', 'Arsip Dokumen & Publikasi')
@section('page-title', 'Arsip Dokumen Resmi, MoU, PKS, Poster Kegiatan & Notulensi')
@section('page-subtitle', 'Pengelolaan dokumen kemitraan nyata, preview poster kegiatan, notulensi rapat, dan bukti pelaksanaan')

@section('content')
<div class="row g-2 mb-4">
    <div class="col-auto">
        <a href="{{ route('documents.index') }}" class="btn btn-sm {{ !request('category') ? 'btn-primary' : 'btn-outline-secondary' }}">
            Semua ({{ $counts->sum() }})
        </a>
    </div>
    @foreach(\App\Models\Document::CATEGORIES as $catKey => $catLabel)
        <div class="col-auto">
            <a href="{{ route('documents.index', ['category' => $catKey]) }}" class="btn btn-sm {{ request('category') === $catKey ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $catLabel }} ({{ $counts[$catKey] ?? 0 }})
            </a>
        </div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="tl-card p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-cloud-arrow-up text-primary me-1"></i> Unggah Dokumen / Poster / Notulensi Baru</h6>
            <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="row g-2">
                @csrf
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kategori Dokumen</label>
                    <select name="category" class="form-select form-select-sm" required>
                        @foreach(\App\Models\Document::CATEGORIES as $k => $v)
                            <option value="{{ $k }}" @selected(request('category') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nomor Dokumen</label>
                    <input type="text" name="document_number" class="form-control form-control-sm" placeholder="MOU/... / PKS/... / NOT/...">
                </div>
                <div class="col-md-8">
                    <label class="form-label small fw-semibold">Judul Dokumen / Kegiatan</label>
                    <input type="text" name="title" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Tanggal Dokumen</label>
                    <input type="date" name="document_date" value="{{ now()->format('Y-m-d') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kemitraan Terkait</label>
                    <select name="partnership_id" class="form-select form-select-sm">
                        <option value="">-- Opsional --</option>
                        @foreach($partnerships as $p)
                            <option value="{{ $p->id }}">{{ $p->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Program Terkait</label>
                    <select name="program_id" class="form-select form-select-sm">
                        <option value="">-- Opsional --</option>
                        @foreach($programs as $pr)
                            <option value="{{ $pr->id }}">{{ $pr->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Rapat Terkait (untuk Notulensi)</label>
                    <select name="meeting_id" class="form-select form-select-sm">
                        <option value="">-- Opsional --</option>
                        @foreach($meetings as $m)
                            <option value="{{ $m->id }}">{{ $m->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kebijakan Terkait</label>
                    <select name="policy_id" class="form-select form-select-sm">
                        <option value="">-- Opsional --</option>
                        @foreach($policies as $pol)
                            <option value="{{ $pol->id }}">{{ $pol->reference }} — {{ $pol->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Deskripsi / Ringkasan</label>
                    <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Keterangan dokumen, ruang lingkup, atau catatan penting..."></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Pilih File (PDF, DOCX, XLSX, PNG/JPG maks 10MB)</label>
                    <input type="file" name="file" class="form-control form-control-sm" required>
                </div>
                <div class="col-12 mt-2">
                    <button class="btn btn-sm btn-primary w-100"><i class="bi bi-upload me-1"></i> Unggah &amp; Simpan ke Arsip</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="tl-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-images text-success me-1"></i> Galeri Poster Kegiatan &amp; Pencarian Arsip</h6>
                <form method="GET" action="{{ route('documents.index') }}" class="d-flex gap-1">
                    @if(request('category'))
                        <input type="hidden" name="category" value="{{ request('category') }}">
                    @endif
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari judul / nomor...">
                    <button class="btn btn-sm btn-outline-primary">Cari</button>
                </form>
            </div>

            @php
                $posters = $documents->where('category', 'poster');
            @endphp
            @if($posters->isNotEmpty())
                <div class="row g-2 mb-3">
                    @foreach($posters->take(3) as $poster)
                        <div class="col-md-4">
                            <div class="border rounded-3 overflow-hidden bg-light h-100 d-flex flex-column">
                                @if($poster->is_image)
                                    <a href="{{ route('documents.preview', $poster) }}" target="_blank">
                                        <img src="{{ asset('storage/' . $poster->file_path) }}" alt="{{ $poster->title }}" class="img-fluid w-100" style="height:175px; object-fit:cover;">
                                    </a>
                                @endif
                                <div class="p-2 small flex-grow-1 d-flex flex-column justify-content-between">
                                    <div class="fw-semibold lh-sm mb-1">{{ str($poster->title)->limit(45) }}</div>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('documents.preview', $poster) }}" target="_blank" class="btn btn-xs btn-outline-primary py-0 flex-grow-1">Lihat</a>
                                        <a href="{{ route('documents.download', $poster) }}" class="btn btn-xs btn-outline-success py-0"><i class="bi bi-download"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="alert alert-light border small mb-3">Gunakan filter di atas atau tabel di bawah untuk melihat seluruh berkas MoU, PKS, Notulensi, dan Kebijakan.</div>
            @endif

            <div class="small text-muted">
                Semua berkas tersimpan secara nyata di <code>storage/app/public/documents</code> dan terhubung langsung ke modul Kemitraan, Program, Rapat, dan Kebijakan.
            </div>
        </div>
    </div>
</div>

<div class="tl-card p-3">
    <h6 class="fw-bold mb-3">Daftar Lengkap Dokumen &amp; Arsip Digital</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small mb-2">
            <thead class="table-light">
                <tr>
                    <th>Kategori &amp; Nomor</th>
                    <th>Judul &amp; Relasi</th>
                    <th>Tanggal</th>
                    <th>Ukuran &amp; Pengunggah</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                    <tr>
                        <td>
                            <span class="badge bg-primary">{{ $doc->category_label }}</span>
                            @if($doc->document_number)
                                <div class="mt-1"><code>{{ $doc->document_number }}</code></div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold">{{ $doc->title }}</div>
                            <div class="text-muted">{{ str($doc->description)->limit(70) }}</div>
                            @if($doc->partnership)
                                <span class="badge bg-light text-dark border">Kemitraan: {{ str($doc->partnership->title)->limit(35) }}</span>
                            @endif
                            @if($doc->program)
                                <span class="badge bg-light text-dark border">Program: {{ str($doc->program->title)->limit(35) }}</span>
                            @endif
                        </td>
                        <td>{{ optional($doc->document_date)->format('d M Y') ?? '-' }}</td>
                        <td>
                            <div>{{ number_format($doc->file_size / 1024, 1) }} KB</div>
                            <small class="text-muted">{{ $doc->uploader?->name }}</small>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="{{ route('documents.preview', $doc) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0" title="Pratinjau">
                                    <i class="bi bi-eye"></i> Lihat
                                </a>
                                <a href="{{ route('documents.download', $doc) }}" class="btn btn-sm btn-outline-success py-0" title="Unduh">
                                    <i class="bi bi-download"></i>
                                </a>
                                @if(auth()->user()->hasRole(['admin', 'dmo']) || $doc->uploaded_by === auth()->id())
                                    <form method="POST" action="{{ route('documents.destroy', $doc) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada dokumen pada kategori ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $documents->links() }}
</div>
@endsection
