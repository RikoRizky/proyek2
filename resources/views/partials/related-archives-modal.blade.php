{{-- Modal Global: Arsip & Dokumen Tambahan Terkait --}}
<div id="related-archives-modal" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="related-archives-modal-title">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="closeRelatedArchivesModal()"></div>

    <!-- Modal Box -->
    <div class="flex min-h-screen items-center justify-center p-4 sm:p-6">
        <div class="relative w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/10 transition-all my-8" onclick="event.stopPropagation()">
            <!-- Header -->
            <div class="flex items-start justify-between border-b border-slate-100 bg-linear-to-r from-amber-50/70 via-white to-slate-50/40 p-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 shadow-xs">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <h3 id="related-archives-modal-title" class="text-base font-bold text-slate-900">Arsip & Dokumen Terkait</h3>
                            <span id="related-archives-count-badge" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">
                                0 Arsip
                            </span>
                        </div>
                        <p id="related-archives-target-title" class="mt-0.5 text-xs font-semibold text-slate-500 line-clamp-1 truncate"></p>
                    </div>
                </div>
                <button type="button" onclick="closeRelatedArchivesModal()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition" title="Tutup">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Body: List of Archives -->
            <div id="related-archives-content-list" class="max-h-[65vh] overflow-y-auto p-5 space-y-4">
                <!-- Diisi secara dinamis melalui JavaScript -->
            </div>

            <!-- Footer -->
            <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/70 px-5 py-3">
                <p class="text-[11px] text-slate-400">Dokumen pendukung dari menu Arsip & Dokumen Tambahan.</p>
                <button type="button" onclick="closeRelatedArchivesModal()" class="ui-btn-secondary px-4 py-2 text-xs">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function openRelatedArchivesModal(targetTitle, archives) {
        const modal = document.getElementById('related-archives-modal');
        if (!modal) return;

        const titleElem = document.getElementById('related-archives-target-title');
        const countBadge = document.getElementById('related-archives-count-badge');
        const container = document.getElementById('related-archives-content-list');

        if (titleElem) titleElem.textContent = targetTitle || 'Dokumen Terkait';

        const list = Array.isArray(archives) ? archives : [];
        if (countBadge) countBadge.textContent = list.length + ' Arsip Terkait';

        if (container) {
            container.innerHTML = '';

            if (list.length === 0) {
                container.innerHTML = '<div class="py-10 text-center text-xs text-slate-400">Tidak ada arsip yang dikaitkan ke butir ini.</div>';
            } else {
                list.forEach((doc, idx) => {
                    const card = document.createElement('div');
                    card.className = 'rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs transition hover:border-amber-200';

                    let filesHtml = '';
                    if (doc.files && doc.files.length > 0) {
                        filesHtml = `
                            <div class="mt-3 pt-3 border-t border-slate-100">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Berkas Terlampir (${doc.files.length})</p>
                                <div class="space-y-1.5">
                                    ${doc.files.map(f => `
                                        <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/70 bg-slate-50/70 px-3 py-2 text-xs">
                                            <div class="flex items-center gap-2 min-w-0 flex-1">
                                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-[10px] font-black uppercase text-violet-700">
                                                    ${escapeRelatedHtml(f.ext || 'FILE')}
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate font-semibold text-slate-800" title="${escapeRelatedHtml(f.filename)}">${escapeRelatedHtml(f.filename)}</p>
                                                    <p class="text-[10px] text-slate-400">${escapeRelatedHtml(f.size_label || '')}</p>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                ${f.view_url ? `
                                                    <a href="${escapeRelatedHtml(f.view_url)}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 rounded-lg bg-white px-2.5 py-1 text-[11px] font-bold text-violet-700 shadow-xs ring-1 ring-slate-200 hover:bg-violet-50 hover:text-violet-900 transition">
                                                        Lihat
                                                    </a>
                                                ` : ''}
                                                ${f.download_url ? `
                                                    <a href="${escapeRelatedHtml(f.download_url)}" class="inline-flex items-center gap-1 rounded-lg bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 shadow-xs ring-1 ring-slate-200 hover:bg-slate-100 transition">
                                                        Unduh
                                                    </a>
                                                ` : ''}
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        `;
                    }

                    let driveHtml = '';
                    if (doc.google_drive_links && doc.google_drive_links.length > 0) {
                        driveHtml = `
                            <div class="mt-3 pt-3 border-t border-slate-100">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Tautan Eksternal / Google Drive (${doc.google_drive_links.length})</p>
                                <div class="space-y-1.5">
                                    ${doc.google_drive_links.map(l => `
                                        <a href="${escapeRelatedHtml(l.url)}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between gap-2 rounded-xl border border-emerald-200/80 bg-emerald-50/50 px-3 py-2 text-xs text-emerald-950 hover:bg-emerald-100/70 transition group">
                                            <div class="flex items-center gap-2 min-w-0 flex-1">
                                                <svg class="h-4 w-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244"/>
                                                </svg>
                                                <span class="truncate font-semibold">${escapeRelatedHtml(l.name || 'Tautan Google Drive')}</span>
                                            </div>
                                            <span class="text-[11px] font-bold text-emerald-700 group-hover:underline shrink-0">Buka ↗</span>
                                        </a>
                                    `).join('')}
                                </div>
                            </div>
                        `;
                    }

                    card.innerHTML = `
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                <span class="rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-black text-amber-800">
                                    ${escapeRelatedHtml(doc.category || 'Dokumen Pendukung')}
                                </span>
                                ${doc.academic_year ? `<span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">${escapeRelatedHtml(doc.academic_year)}</span>` : ''}
                                <span class="rounded-md bg-violet-50 px-2 py-0.5 text-[10px] font-bold text-violet-700">
                                    ${escapeRelatedHtml(doc.scope_label || 'Institusi')}
                                </span>
                            </div>
                            <h4 class="text-sm font-bold text-slate-900 leading-snug">${escapeRelatedHtml(doc.title || 'Tanpa Judul')}</h4>
                            ${doc.description ? `<p class="mt-1 text-xs text-slate-600 leading-relaxed">${escapeRelatedHtml(doc.description)}</p>` : ''}
                            ${filesHtml}
                            ${driveHtml}
                        </div>
                    `;
                    container.appendChild(card);
                });
            }
        }

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeRelatedArchivesModal() {
        const modal = document.getElementById('related-archives-modal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function escapeRelatedHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeRelatedArchivesModal();
        }
    });
</script>
