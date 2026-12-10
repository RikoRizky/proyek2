@php
    $tableReqs = $module->requirements->filter(fn($r) => $r->isTable());
    $userId = auth()->id();
@endphp

@if ($tableReqs->isEmpty())
    <div class="ui-empty py-12">
        <svg class="h-12 w-12 text-slate-300" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5m.75-9 3-3 2.148 2.148A12.061 12.061 0 0 1 16.5 7.605" />
        </svg>
        <p class="mt-2 text-base font-semibold text-slate-700">Tidak ada tabel LKPS pada modul ini.</p>
        <p class="text-xs text-slate-400">Modul ini hanya memuat dokumen evaluasi diri (LED).</p>
    </div>
@else
    <div class="divide-y divide-slate-100">
        @foreach ($tableReqs as $req)
            @php
                $tableCode = $req->table_code ?: 'TABLE';
                $lkps = $req->lkpsSubmissions->first()
                    ?? \App\Models\LkpsSubmission::where('user_id', $userId)->where('table_code', $tableCode)->first();
                $rows = $lkps?->table_rows ?? [];
                $rowCount = count($rows);
                $hasData = $lkps && $rowCount > 0;
                $isApproved = $hasData && $lkps->status === 'approved';
                $isRevision = $hasData && $lkps->status === 'revision';
                $isSubmitted = $hasData && ! $isApproved && ! $isRevision;
            @endphp
            <div id="table-{{ $tableCode }}" class="px-6 py-5 transition hover:bg-slate-50/60 scroll-mt-20 {{ $isRevision ? 'bg-rose-50/40' : '' }}">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex items-start gap-3 min-w-0 flex-1">
                        {{-- Status circle icon (identik dengan Dokumen LED PPEPP) --}}
                        @if ($isApproved)
                            <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-600" title="Disetujui / Sesuai">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                            </span>
                        @elseif ($isRevision)
                            <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-600" title="Perlu Revisi">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008Z"/></svg>
                            </span>
                        @elseif ($isSubmitted)
                            <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-600" title="Menunggu Validasi">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                            </span>
                        @else
                            <span class="mt-1 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400" title="Belum diisi">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                            </span>
                        @endif

                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-slate-900 leading-snug">{{ $req->title }}</p>
                            @if ($req->description)
                                <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $req->description }}</p>
                            @endif

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                @if ($hasData)
                                    <span class="ui-badge {{ $lkps->statusBadgeClass() }}">{{ $lkps->statusLabel() }}</span>
                                    <span class="text-xs font-medium text-slate-500">Kode {{ $tableCode }}</span>
                                    @if (isset($lkps->summary_data['total_sks']))
                                        <span class="text-xs font-semibold text-violet-700">· Total SKS: {{ $lkps->summary_data['total_sks'] }}</span>
                                    @endif
                                    <span class="text-xs text-slate-400">· {{ $lkps->updated_at->diffForHumans() }}</span>
                                @else
                                    <span class="ui-badge bg-slate-100 text-slate-700 ring-slate-500/15">Belum diisi</span>
                                @endif
                            </div>

                            @if ($hasData)
                                <div class="mt-2.5 flex flex-wrap items-center gap-3">
                                    <div class="flex items-center gap-1.5 text-xs text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">
                                        <span>📊</span>
                                        <span>{{ $rowCount }} Baris Data</span>
                                    </div>
                                    <a href="{{ route('unit.lkps.viewer', $tableCode) }}" class="text-xs font-bold text-violet-600 hover:text-violet-500 hover:underline">
                                        Buka Data Tabel →
                                    </a>
                                    <span class="text-slate-300">·</span>
                                    <a href="{{ route('unit.lkps.export', $tableCode) }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 hover:underline">
                                        Unduh Excel ↓
                                    </a>
                                </div>
                            @endif

                            @php
                                $tableArchives = $relatedArchives['by_table_code'][$tableCode] ?? ($relatedArchives['by_requirement'][$req->id] ?? []);
                            @endphp
                            @if (!empty($tableArchives))
                                <div class="mt-2">
                                    <button type="button"
                                        onclick='openRelatedArchivesModal(@json("Tabel " . $tableCode . ": " . $req->title), @json($tableArchives))'
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-50/90 px-2.5 py-1 text-xs font-bold text-amber-800 hover:bg-amber-100 hover:border-amber-400 transition shadow-xs"
                                        title="Lihat arsip dan berkas pendukung yang dikaitkan ke tabel ini">
                                        <svg class="h-3.5 w-3.5 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                                        </svg>
                                        <span>Arsip Terkait ({{ count($tableArchives) }})</span>
                                    </button>
                                </div>
                            @endif

                            {{-- Catatan Revisi dari Perti --}}
                            @if ($hasData && $lkps->validation_notes)
                                <div class="mt-3 rounded-xl border p-3 text-xs {{ $isRevision ? 'border-rose-200 bg-rose-50/90 text-rose-900' : 'border-slate-200 bg-slate-50 text-slate-800' }}">
                                    <p class="font-bold flex items-center gap-1.5 {{ $isRevision ? 'text-rose-800' : 'text-slate-700' }}">
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/>
                                        </svg>
                                        Catatan Review Perti:
                                        @if ($lkps->validated_at)
                                            <span class="text-[10px] opacity-75 font-normal">({{ $lkps->validated_at->translatedFormat('d M Y, H:i') }})</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 leading-relaxed whitespace-pre-line">{{ $lkps->validation_notes }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Action Buttons Prodi --}}
                    <div class="flex flex-wrap items-center gap-2 self-start lg:self-center shrink-0">
                        <button type="button"
                            onclick="openLkpsImportModal('{{ $tableCode }}', '{{ addslashes($req->title) }}')"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:border-violet-300 hover:bg-violet-50 hover:text-violet-700">
                            <svg class="h-4 w-4 shrink-0 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                            </svg>
                            Import Excel
                        </button>

                        @if ($isRevision)
                            <a href="{{ route('unit.lkps.viewer', [$tableCode, 'mode' => 'edit']) }}"
                               class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                               style="background-color: #e11d48 !important; color: #ffffff !important;">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                                <span>Perbaiki Tabel</span>
                            </a>
                        @elseif ($hasData)
                            <a href="{{ route('unit.lkps.viewer', [$tableCode, 'mode' => 'edit']) }}"
                               class="inline-flex items-center gap-1.5 rounded-xl border border-violet-200 bg-violet-50/80 px-4 py-2 text-xs font-bold text-violet-700 shadow-sm transition hover:bg-violet-100">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                                <span>Edit Data Tabel</span>
                            </a>
                        @else
                            <a href="{{ route('unit.lkps.viewer', [$tableCode, 'mode' => 'edit']) }}"
                               class="inline-flex items-center gap-1.5 rounded-xl bg-violet-600 px-4 py-2 text-xs font-bold text-white shadow-sm transition hover:bg-violet-700">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                                <span>Isi Data Tabel</span>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Preview Singkat 3 Baris (tanpa bug kolom `...`) --}}
                @if ($hasData)
                    <div class="mt-3.5 ml-0 lg:ml-9 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 text-xs">
                        <div class="flex items-center justify-between text-slate-600 mb-2 font-medium">
                            <span>Pratinjau Data (menampilkan {{ min(3, $rowCount) }} dari {{ $rowCount }} baris):</span>
                            <a href="{{ route('unit.lkps.viewer', $tableCode) }}" class="text-violet-600 hover:text-violet-700 font-bold underline">
                                Lihat / Edit Semua Baris →
                            </a>
                        </div>
                        <div class="overflow-x-auto">
                            @php
                                $previewHeaders = array_slice(
                                    $lkps->dynamic_headers ?? (isset($rows[0]) ? array_values(array_filter(array_keys((array) $rows[0]), fn ($k) => $k !== 'cells')) : []),
                                    0,
                                    6
                                );
                            @endphp
                            <table class="w-full text-left text-[11px] text-slate-700">
                                <thead>
                                    <tr class="border-b border-slate-200 text-slate-500">
                                        @foreach ($previewHeaders as $h)
                                            <th class="py-1 px-2 font-semibold">{{ is_string($h) ? $h : 'Kolom' }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (array_slice($rows, 0, 3) as $r)
                                        @php
                                            $rowArr = (array) $r;
                                            if (isset($rowArr['cells']) && is_array($rowArr['cells'])) {
                                                $previewVals = array_slice($rowArr['cells'], 0, max(1, count($previewHeaders)));
                                            } else {
                                                unset($rowArr['cells']);
                                                $previewVals = array_slice(array_values($rowArr), 0, max(1, count($previewHeaders)));
                                            }
                                        @endphp
                                        <tr class="border-b border-slate-100 last:border-0">
                                            @foreach ($previewVals as $val)
                                                <td class="py-1.5 px-2">
                                                    @if (is_array($val))
                                                        <span class="text-slate-400">-</span>
                                                    @else
                                                        {{ ($val !== null && $val !== '') ? \Illuminate\Support\Str::limit((string) $val, 28) : '-' }}
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif
