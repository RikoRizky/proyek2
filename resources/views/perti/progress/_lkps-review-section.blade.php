@php
    $tableReqs = $requirements->filter(fn($r) => $r->isTable());
    $prodiUserId = $prodi->user_id;
@endphp

@if ($tableReqs->isEmpty())
    <div class="ui-empty py-12">
        <p class="text-sm font-semibold text-slate-700">Tidak ada tabel LKPS pada modul kriteria ini.</p>
        <p class="text-xs text-slate-400">Modul ini hanya berisi butir dokumen evaluasi diri (LED).</p>
    </div>
@else
    <ul class="divide-y divide-slate-100">
        @foreach ($tableReqs as $req)
            @php
                $tableCode = $req->table_code ?: 'TABLE';
                $lkps = $req->lkpsSubmissions->first()
                    ?? \App\Models\LkpsSubmission::where('user_id', $prodiUserId)->where('table_code', $tableCode)->first();
                $rows = $lkps?->table_rows ?? [];
                $rowCount = count($rows);
                $hasData = $lkps && $rowCount > 0;
                $isApproved = $hasData && $lkps->status === 'approved';
                $isRevision = $hasData && $lkps->status === 'revision';
                $isSubmitted = $hasData && ! $isApproved && ! $isRevision;
            @endphp
            <li id="table-{{ $tableCode }}" class="px-6 py-5 transition hover:bg-slate-50/60 scroll-mt-20 {{ $isRevision ? 'bg-rose-50/30' : '' }}" x-data="{ expanded: false }">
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
                                <p class="mt-1 text-xs text-slate-500 leading-relaxed">{{ $req->description }}</p>
                            @endif

                            @if ($hasData)
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <span class="ui-badge {{ $lkps->statusBadgeClass() }}">
                                        {{ $lkps->statusLabel() }}
                                    </span>
                                    <span class="text-xs text-slate-500 font-medium">Kode {{ $tableCode }}</span>
                                    @if (isset($lkps->summary_data['total_sks']))
                                        <span class="text-xs text-violet-700 font-semibold">· Total SKS: {{ $lkps->summary_data['total_sks'] }}</span>
                                    @endif
                                    <span class="text-xs text-slate-400">· {{ $lkps->updated_at->diffForHumans() }}</span>
                                </div>

                                {{-- Chip Baris Data & Link Aksi (selaras dengan Dokumen LED PPEPP) --}}
                                <div class="mt-2.5 flex flex-wrap items-center gap-3">
                                    <div class="flex items-center gap-1.5 text-xs text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">
                                        <span>📊</span>
                                        <span>{{ $rowCount }} Baris Data</span>
                                    </div>

                                    <a href="{{ route('perti.prodis.lkps.viewer', [$prodi->id, $tableCode]) }}"
                                       class="text-xs font-bold text-violet-600 hover:text-violet-500 hover:underline">
                                        Buka Data Tabel →
                                    </a>

                                    <span class="text-slate-300">·</span>
                                    <button type="button" @click="expanded = !expanded"
                                            class="text-xs font-semibold text-slate-600 hover:text-slate-900 hover:underline">
                                        <span x-text="expanded ? 'Tutup Ringkasan' : 'Periksa Ringkas'"></span>
                                    </button>

                                    <span class="text-slate-300">·</span>
                                    <a href="{{ route('perti.prodis.lkps.export', [$prodi->id, $tableCode]) }}"
                                       class="text-xs font-semibold text-slate-600 hover:text-slate-900 hover:underline">
                                        Unduh Excel ↓
                                    </a>
                                </div>
                            @else
                                <p class="mt-2 text-xs text-slate-400 italic">Belum ada data tabel yang diisi oleh prodi.</p>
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

                            {{-- Catatan Review Sebelumnya --}}
                            @if ($hasData && $lkps->validation_notes)
                                <div class="mt-3 rounded-xl border p-3 text-xs {{ $isRevision ? 'border-rose-200 bg-rose-50/90 text-rose-900' : 'border-slate-200 bg-slate-50 text-slate-800' }}">
                                    <p class="font-bold flex items-center gap-1.5 {{ $isRevision ? 'text-rose-800' : 'text-slate-700' }}">
                                        Catatan Review:
                                        @if ($lkps->validated_at)
                                            <span class="text-[10px] opacity-75 font-normal">({{ $lkps->validated_at->translatedFormat('d M Y, H:i') }})</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 leading-relaxed whitespace-pre-line">{{ $lkps->validation_notes }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Tombol Validasi Tunggal di Kanan (identik dengan Dokumen LED PPEPP) --}}
                    @if ($hasData)
                        @php
                            $lkpsBtnClass = $isApproved
                                ? 'border border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100'
                                : ($isRevision
                                    ? 'border border-rose-300 bg-rose-50 text-rose-700 hover:bg-rose-100'
                                    : 'bg-[#B34728] text-white hover:bg-[#96371B]');
                        @endphp
                        <div class="flex items-center gap-2 self-start lg:self-center shrink-0">
                            <button
                                type="button"
                                onclick="openPertiValidateTableModal('{{ $tableCode }}', '{{ addslashes($req->title) }}', '{{ $lkps->status }}', '{{ addslashes($lkps->validation_notes ?? '') }}')"
                                class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold shadow-sm transition {{ $lkpsBtnClass }}"
                            >
                                @if ($isRevision)
                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z"/></svg>
                                    <span>Status: Revisi · Ubah</span>
                                @elseif ($isApproved)
                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    <span>Ubah Validasi</span>
                                @else
                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                                    <span>Validasi Tabel</span>
                                @endif
                            </button>
                        </div>
                    @endif
                </div>

                {{-- Ringkasan Data Tabel (Accordion saat klik Periksa Ringkas) --}}
                @if ($hasData)
                    <div x-show="expanded" x-collapse style="display: none;" class="mt-4 border-t border-slate-200 pt-4 pl-0 lg:pl-9">
                        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden shadow-sm">
                            <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-200 flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-700">Isi Data Tabel {{ $tableCode }} (Total {{ $rowCount }} baris)</span>
                                <div class="flex items-center gap-3">
                                    @if (isset($lkps->summary_data['total_sks']))
                                        <span class="font-semibold text-violet-700">Total SKS: {{ $lkps->summary_data['total_sks'] }}</span>
                                    @endif
                                    <a href="{{ route('perti.prodis.lkps.viewer', [$prodi->id, $tableCode]) }}" class="font-bold text-violet-600 hover:underline inline-flex items-center gap-1">
                                        <span>Buka Layar Penuh</span>
                                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                                    </a>
                                </div>
                            </div>
                            <div class="overflow-x-auto max-h-96">
                                <table class="w-full text-left text-xs divide-y divide-slate-100">
                                    <thead class="bg-slate-50/80 text-slate-600 sticky top-0">
                                        <tr>
                                            <th class="py-2 px-3 w-10 text-center font-bold">No</th>
                                            @php
                                                $headers = $lkps->dynamic_headers ?? (isset($rows[0]) ? array_keys($rows[0]) : []);
                                            @endphp
                                            @foreach ($headers as $h)
                                                <th class="py-2 px-3 font-semibold text-slate-700">{{ is_string($h) ? $h : 'Kolom' }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($rows as $idx => $r)
                                            <tr class="hover:bg-slate-50/80 transition">
                                                <td class="py-2 px-3 text-center text-slate-400 font-bold">{{ $idx + 1 }}</td>
                                                @if ($tableCode === '2.B.1')
                                                    <td class="py-2 px-3 font-semibold text-slate-800">{{ $r['mata_kuliah'] ?? '-' }}</td>
                                                    <td class="py-2 px-3 text-center">{{ $r['sks'] ?? '-' }}</td>
                                                    <td class="py-2 px-3 text-center">Semester {{ $r['semester'] ?? '-' }}</td>
                                                    @foreach ($headers as $pl)
                                                        @php $checked = isset($r['profil_lulusan'][$pl]) && $r['profil_lulusan'][$pl] == 1; @endphp
                                                        <td class="py-2 px-3 text-center">
                                                            {!! $checked ? '<span class="text-emerald-600 font-bold text-sm">✓</span>' : '<span class="text-slate-300">-</span>' !!}
                                                        </td>
                                                    @endforeach
                                                @elseif ($tableCode === '2.B.2')
                                                    <td class="py-2 px-3 font-semibold text-slate-800">{{ $r['cpl'] ?? '-' }}</td>
                                                    @foreach ($headers as $pl)
                                                        @php $checked = isset($r['profil_lulusan'][$pl]) && $r['profil_lulusan'][$pl] == 1; @endphp
                                                        <td class="py-2 px-3 text-center">
                                                            {!! $checked ? '<span class="text-emerald-600 font-bold text-sm">✓</span>' : '<span class="text-slate-300">-</span>' !!}
                                                        </td>
                                                    @endforeach
                                                @elseif ($tableCode === '2.B.3')
                                                    <td class="py-2 px-3 font-semibold text-slate-800">{{ $r['cpl'] ?? '-' }}</td>
                                                    <td class="py-2 px-3 text-slate-700">{{ $r['cpmk'] ?? '-' }}</td>
                                                    @for ($i = 1; $i <= 8; $i++)
                                                        <td class="py-2 px-2 text-center text-slate-700 font-medium">
                                                            {{ $r['semesters']['semester_' . $i] ?? '-' }}
                                                        </td>
                                                    @endfor
                                                @else
                                                    @foreach ($headers as $colKey)
                                                        @php
                                                            $v = isset($r['cells']) && is_array($r['cells'])
                                                                ? ($r['cells'][$loop->index] ?? '')
                                                                : ($r[$colKey] ?? (is_array($r) ? (array_values($r)[$loop->index] ?? '') : ''));
                                                        @endphp
                                                        <td class="py-2 px-3 text-slate-700">
                                                            @if (is_array($v))
                                                                {{ json_encode($v) }}
                                                            @elseif (filter_var($v, FILTER_VALIDATE_URL))
                                                                <a href="{{ $v }}" target="_blank" class="text-violet-600 hover:underline">Link Bukti ↗</a>
                                                            @else
                                                                {{ ($v !== null && $v !== '') ? $v : '-' }}
                                                            @endif
                                                        </td>
                                                    @endforeach
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
