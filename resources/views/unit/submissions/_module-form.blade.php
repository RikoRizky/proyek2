@php
    $maxUploadMb = \App\Support\AccreditationUpload::maxUploadMb();
    $maxUploadBytes = \App\Support\AccreditationUpload::maxUploadBytes();
@endphp

@if ($errors->any())
    <div class="border-b border-red-100 bg-red-50/70 px-6 py-4 text-sm text-red-900">
        <p class="font-semibold flex items-center gap-2">
            <svg class="h-5 w-5 shrink-0 text-red-600" style="width: 20px; height: 20px; min-width: 20px; min-height: 20px;" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/>
            </svg>
            <span>Gagal menyimpan berkas. Periksa kembali isian Anda:</span>
        </p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-red-700">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="divide-y divide-slate-100">
    @foreach ($module->requirements->filter(fn($r) => !$r->isTable()) as $req)
        @php
            $latest = $req->submissions->first();
            $hasSubmission = $latest && $latest->status !== \App\Enums\SubmissionStatus::Pending;
            $hasError = session('failed_requirement_id') == $req->id;
            $isRevision = $latest?->status === \App\Enums\SubmissionStatus::Revision;
            $isApproved = $latest?->status === \App\Enums\SubmissionStatus::Approved;
            $isUploaded = $latest?->status === \App\Enums\SubmissionStatus::Uploaded;
        @endphp
        <div id="req-{{ $req->id }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 px-6 py-5 transition hover:bg-slate-50/60 scroll-mt-20 {{ $isRevision ? 'bg-rose-50/40' : '' }}" data-requirement-row="{{ $req->id }}">
            <div class="flex items-start gap-3 min-w-0 flex-1">
                {{-- Status circle icon --}}
                @if ($isApproved)
                    <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600" title="Disetujui / Sesuai">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    </span>
                @elseif ($isRevision)
                    <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600" title="Perlu Revisi">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008Z"/></svg>
                    </span>
                @elseif ($isUploaded)
                    <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600" title="Menunggu Validasi">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    </span>
                @else
                    <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400" title="Menunggu unggah">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                    </span>
                @endif

                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-slate-900 leading-snug">{{ $req->title }}</p>
                    @if ($req->description)
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $req->description }}</p>
                    @endif

                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @if ($hasSubmission)
                            <span class="ui-badge {{ $latest->status->badgeClass() }}">{{ $latest->status->label() }}</span>
                            <span class="text-xs font-medium text-slate-500">Versi {{ $latest->version }}</span>
                            <span class="text-xs text-slate-400">· {{ $latest->created_at->diffForHumans() }}</span>
                        @else
                            <span class="ui-badge bg-slate-100 text-slate-700 ring-slate-500/15">Menunggu unggah</span>
                        @endif
                    </div>

                    @if ($hasSubmission)
                        @php
                            $filesList = $latest->files ?? [];
                            if (empty($filesList) && $latest->file_path) {
                                $filesList = [['path' => $latest->file_path]];
                            }
                            $driveLinks = $latest->google_drive_links ?? [];
                        @endphp
                        <div class="mt-2.5 flex flex-wrap items-center gap-3">
                            @if (count($filesList) > 0)
                                <div class="inline-flex items-center gap-1.5 text-xs font-medium text-[#223142] bg-[#F7F4EC] px-2.5 py-1 rounded-lg">
                                    <svg class="h-3.5 w-3.5 text-[#B34728]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                    <span>{{ count($filesList) }} Berkas</span>
                                </div>
                            @endif
                            @if (count($driveLinks) > 0)
                                <div class="inline-flex items-center gap-1.5 text-xs font-medium text-[#141E28] bg-[#FBF9F4] border border-[#B8AE9C]/50 px-2.5 py-1 rounded-lg">
                                    <svg class="h-3.5 w-3.5 text-[#B34728]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                                    </svg>
                                    <span>{{ count($driveLinks) }} Link Google Drive</span>
                                </div>
                            @endif
                            <a href="{{ route('unit.submissions.view', $latest) }}" class="text-xs font-bold text-[#B34728] hover:text-[#96371B] hover:underline">
                                Buka Berkas Dokumen →
                            </a>
                            <span class="text-slate-300">·</span>
                            <a href="{{ route('unit.submissions.show', $latest) }}" class="text-xs font-semibold text-[#223142]/80 hover:text-[#141E28] hover:underline">
                                Riwayat
                            </a>
                        </div>
                    @endif

                    @php
                        $reqArchives = $relatedArchives['by_requirement'][$req->id] ?? [];
                    @endphp
                    @if (!empty($reqArchives))
                        <div class="mt-2">
                            <button type="button"
                                onclick='openRelatedArchivesModal(@json($req->title), @json($reqArchives))'
                                class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50/90 px-2.5 py-1 text-xs font-bold text-amber-800 hover:bg-amber-100 hover:border-amber-400 transition shadow-xs"
                                title="Lihat arsip dan berkas tambahan yang dikaitkan ke butir ini">
                                <svg class="h-3.5 w-3.5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                                </svg>
                                <span>Arsip Terkait ({{ count($reqArchives) }})</span>
                            </button>
                        </div>
                    @endif

                    @if ($latest && $latest->validation_notes)
                        <div class="mt-3 rounded-xl border p-3 text-xs flex flex-wrap items-center justify-between gap-2 {{ $isRevision ? 'border-rose-200 bg-rose-50/80 text-rose-900' : 'border-slate-200 bg-slate-50 text-slate-800' }}">
                            <p class="font-bold flex items-center gap-1.5 {{ $isRevision ? 'text-rose-800' : 'text-slate-700' }}">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/>
                                </svg>
                                Catatan Revisi
                                @if ($latest->validated_at)
                                    <span class="text-[10px] opacity-75 font-normal">({{ $latest->validated_at->translatedFormat('d M Y, H:i') }})</span>
                                @endif
                            </p>
                            <button type="button"
                                onclick='openDetailValidationModal({{ json_encode($req->title) }}, {{ json_encode($latest->validation_notes) }}, {{ json_encode($latest->validated_at ? $latest->validated_at->translatedFormat("d M Y, H:i") : null) }})'
                                class="inline-flex items-center gap-1.5 rounded-lg border border-rose-300 bg-white px-2.5 py-1 text-xs font-bold text-rose-800 hover:bg-rose-100/70 transition shadow-sm">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                                Lihat Detail Catatan
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 self-start lg:self-center shrink-0">
                @php
                    $existingLinks = $latest->google_drive_links ?? [];
                    $existingLinksJson = json_encode($existingLinks);
                    $existingFiles = $latest->files ?? [];
                    $existingFilesJson = json_encode($existingFiles);
                    $valNotesJson = json_encode($latest->validation_notes ?? '');
                    $isExpired = auth()->user()->isSubscriptionExpired();
                @endphp

                @if ($latest && $isRevision)
                    @if ($isExpired)
                        <form method="POST" action="{{ route('unit.submissions.store', $req->id) }}">
                            @csrf
                            <button type="submit" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold text-white shadow-sm transition" style="background-color: #e11d48 !important; color: #ffffff !important;">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                                Unggah Revisi
                            </button>
                        </form>
                    @else
                        <button
                            type="button"
                            data-upload-btn="{{ $req->id }}"
                            onclick="openUploadModal('{{ $req->id }}', {{ $existingLinksJson }}, {{ $existingFilesJson }}, {{ $valNotesJson }})"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                            style="background-color: #e11d48 !important; color: #ffffff !important;"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                            Unggah Revisi
                        </button>
                    @endif
                @elseif ($latest)
                    @if ($isExpired)
                        <form method="POST" action="{{ route('unit.submissions.store', $req->id) }}">
                            @csrf
                            <button type="submit" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-violet-200 bg-violet-50/80 px-4 py-2 text-xs font-bold text-violet-700 shadow-sm hover:bg-violet-100 transition">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                                Perbarui Berkas
                            </button>
                        </form>
                    @else
                        <button
                            type="button"
                            data-upload-btn="{{ $req->id }}"
                            onclick="openUploadModal('{{ $req->id }}', {{ $existingLinksJson }}, {{ $existingFilesJson }}, {{ $valNotesJson }})"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-violet-200 bg-violet-50/80 px-4 py-2 text-xs font-bold text-violet-700 shadow-sm hover:bg-violet-100 transition"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                            Perbarui Berkas
                        </button>
                    @endif
                @else
                    @if ($isExpired)
                        <form method="POST" action="{{ route('unit.submissions.store', $req->id) }}">
                            @csrf
                            <button type="submit" class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-violet-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-violet-700 transition">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                                Unggah Berkas
                            </button>
                        </form>
                    @else
                        <button
                            type="button"
                            data-upload-btn="{{ $req->id }}"
                            onclick="openUploadModal('{{ $req->id }}')"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-violet-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-violet-700 transition"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                            Unggah Berkas
                        </button>
                    @endif
                @endif
            </div>
        </div>
    @endforeach
</div>
