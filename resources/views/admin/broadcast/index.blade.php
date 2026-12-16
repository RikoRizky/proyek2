<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-violet-600">Aktivitas</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Kirim Notifikasi</h1>
                <p class="mt-1 text-sm text-slate-600">Kirim pengumuman atau pemberitahuan ke lonceng notifikasi dashboard web sekaligus email pengguna terdaftar.</p>
            </div>
        </div>
    </x-slot>

    @if (session('success'))
        <div class="mb-6 rounded-2xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="space-y-8" x-data="{ submitting: false, detailModal: { open: false, subject: '', message: '', target: '', sender: '', sentAt: '', recipientCount: 0, emailCount: 0 } }">
        {{-- Form Kirim Notifikasi --}}
        <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200">
            <div class="p-6 sm:p-8">
                <form
                    action="{{ route('admin.broadcast.send') }}"
                    method="POST"
                    @submit="if (submitting) { $event.preventDefault(); return; } if (!confirm('Apakah Anda yakin ingin mengirim notifikasi ini ke dashboard & email pengguna?')) { $event.preventDefault(); return; } submitting = true;"
                >
                    @csrf

                    <div class="space-y-6">
                        <!-- Target Penerima -->
                        <div>
                            <label for="recipient_type" class="block text-sm font-medium text-slate-700 mb-2">Target Penerima <span class="text-red-500">*</span></label>
                            <select id="recipient_type" name="recipient_type" required class="block w-full rounded-xl border-slate-200 shadow-sm focus:border-violet-500 focus:ring-violet-500 sm:text-sm">
                                <option value="all" {{ old('recipient_type', 'all') === 'all' ? 'selected' : '' }}>Semua Pengguna (Perti & Prodi)</option>
                                <option value="perti" {{ old('recipient_type') === 'perti' ? 'selected' : '' }}>Hanya Akun Perguruan Tinggi (Perti)</option>
                                <option value="prodi" {{ old('recipient_type') === 'prodi' ? 'selected' : '' }}>Hanya Akun Program Studi (Prodi)</option>
                            </select>
                            @error('recipient_type')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Judul / Subjek Notifikasi -->
                        <div>
                            <label for="subject" class="block text-sm font-medium text-slate-700 mb-2">Judul / Subjek Notifikasi &amp; Email <span class="text-red-500">*</span></label>
                            <input type="text" id="subject" name="subject" required value="{{ old('subject') }}" placeholder="Contoh: Pemberitahuan Maintenance Sistem" class="block w-full rounded-xl border-slate-200 shadow-sm focus:border-violet-500 focus:ring-violet-500 sm:text-sm">
                            @error('subject')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Isi Pesan -->
                        <div>
                            <label for="message" class="block text-sm font-medium text-slate-700 mb-2">Isi Pesan <span class="text-red-500">*</span></label>
                            <textarea id="message" name="message" rows="6" required placeholder="Tuliskan isi pesan atau pengumuman di sini..." class="block w-full rounded-xl border-slate-200 shadow-sm focus:border-violet-500 focus:ring-violet-500 sm:text-sm">{{ old('message') }}</textarea>
                            <p class="mt-2 text-xs text-slate-500">Notifikasi akan langsung masuk ke ikon lonceng dashboard pengguna secara real-time dan dikirimkan ke email penerima.</p>
                            @error('message')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-8 flex items-center justify-end gap-3 pt-6 border-t border-slate-100">
                        <button type="reset" :disabled="submitting" class="rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors">Reset Form</button>
                        <button
                            type="submit"
                            :disabled="submitting"
                            :class="submitting ? 'opacity-75 cursor-not-allowed' : 'hover:bg-violet-500'"
                            class="inline-flex items-center gap-2 rounded-xl bg-violet-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-violet-600 transition-all"
                        >
                            <svg x-show="!submitting" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                            </svg>
                            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="submitting ? 'Mengirim Notifikasi & Email...' : 'Kirim Notifikasi Sekarang'">Kirim Notifikasi Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabel Riwayat Pengiriman Notifikasi Admin --}}
        <div class="bg-white overflow-hidden shadow-sm rounded-2xl border border-slate-200">
            <div class="p-6 border-b border-slate-100 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-slate-900">Riwayat Notifikasi Terkirim</h2>
                        <span style="background-color: #f3e8ff; color: #6d28d9;" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold">
                            {{ $totalBroadcasts ?? 0 }} kali dikirim
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Daftar pengumuman yang pernah dikirim Admin ke notifikasi dashboard dan email pengguna (total {{ $totalRecipientsNotified ?? 0 }} pengiriman akun).</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.broadcast.index') }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ ($filter ?? '') === '' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Semua
                    </a>
                    <a href="{{ route('admin.broadcast.index', ['filter' => 'all']) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ ($filter ?? '') === 'all' ? 'bg-violet-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Perti &amp; Prodi
                    </a>
                    <a href="{{ route('admin.broadcast.index', ['filter' => 'perti']) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ ($filter ?? '') === 'perti' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Perti
                    </a>
                    <a href="{{ route('admin.broadcast.index', ['filter' => 'prodi']) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-semibold transition {{ ($filter ?? '') === 'prodi' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        Prodi
                    </a>
                    @if (($totalBroadcasts ?? 0) > 0)
                        <div class="relative" x-data="{ openDeleteMenu: false }" @click.outside="openDeleteMenu = false">
                            <button
                                type="button"
                                @click="openDeleteMenu = !openDeleteMenu"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition"
                            >
                                <span>Hapus Riwayat</span>
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>

                            <div
                                x-show="openDeleteMenu"
                                x-cloak
                                style="z-index: 40;"
                                class="absolute right-0 mt-2 w-64 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl"
                            >
                                <form action="{{ route('admin.broadcast.destroy-all') }}" method="POST" onsubmit="return confirm('Hapus riwayat yang lebih lama dari 7 hari (sisakan 1 minggu terakhir)?');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="scope" value="keep_7_days">
                                    <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        Sisakan 7 Hari Terakhir
                                        <span class="block text-[11px] font-normal text-slate-400">Hapus riwayat lebih lama dari 7 hari</span>
                                    </button>
                                </form>
                                <form action="{{ route('admin.broadcast.destroy-all') }}" method="POST" onsubmit="return confirm('Hapus riwayat yang lebih lama dari 30 hari (sisakan 1 bulan terakhir)?');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="scope" value="keep_30_days">
                                    <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                                        Sisakan 1 Bulan Terakhir
                                        <span class="block text-[11px] font-normal text-slate-400">Hapus riwayat lebih lama dari 30 hari</span>
                                    </button>
                                </form>
                                <div class="my-1 border-t border-slate-100"></div>
                                <form action="{{ route('admin.broadcast.destroy-all') }}" method="POST" onsubmit="return confirm('Hapus SEMUA riwayat notifikasi terkirim? Catatan riwayat di admin akan dibersihkan (email yang sudah terkirim tidak ditarik kembali).');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="scope" value="all">
                                    <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-xs font-bold text-rose-700 hover:bg-rose-50 transition">
                                        Hapus Semua (Full)
                                        <span class="block text-[11px] font-normal text-rose-500">Bersihkan seluruh catatan riwayat</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider border-b border-slate-200">
                            <th class="px-5 py-3.5 font-semibold whitespace-nowrap">Waktu Kirim</th>
                            <th class="px-5 py-3.5 font-semibold whitespace-nowrap">Pengirim</th>
                            <th class="px-5 py-3.5 font-semibold whitespace-nowrap">Target</th>
                            <th class="px-5 py-3.5 font-semibold">Judul &amp; Isi Pesan</th>
                            <th class="px-5 py-3.5 font-semibold whitespace-nowrap text-center">Status Terkirim</th>
                            <th class="px-5 py-3.5 font-semibold whitespace-nowrap text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($broadcastLogs as $log)
                            @php
                                $badgeStyle = match ($log->recipient_type) {
                                    'perti' => 'background-color: #dbeafe; color: #1d4ed8;',
                                    'prodi' => 'background-color: #d1fae5; color: #047857;',
                                    default => 'background-color: #ede9fe; color: #6d28d9;',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition align-top">
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="text-xs font-bold text-slate-800">{{ $log->created_at?->format('d M Y, H:i') }}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $log->created_at?->diffForHumans() }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-xs font-semibold text-slate-700">
                                    {{ $log->sender?->name ?? 'Administrator' }}
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span style="{{ $badgeStyle }}" class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-bold">
                                        {{ $log->recipientLabel() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 max-w-md">
                                    <p class="font-bold text-slate-900 text-xs sm:text-sm leading-snug">{{ $log->subject }}</p>
                                    <p class="mt-1 text-xs text-slate-600 line-clamp-2 whitespace-pre-line">{{ $log->message }}</p>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center">
                                    <div class="inline-flex flex-col items-center gap-1">
                                        <span style="background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold">
                                            🔔 {{ $log->recipient_count }} Notif Web
                                        </span>
                                        <span style="background-color: #f8fafc; color: #475569; border: 1px solid #cbd5e1;" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold">
                                            ✉ {{ $log->email_queued_count }} Email
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            data-subject="{{ $log->subject }}"
                                            data-message="{{ $log->message }}"
                                            data-target="{{ $log->recipientLabel() }}"
                                            data-sender="{{ $log->sender?->name ?? 'Administrator' }}"
                                            data-sent-at="{{ $log->created_at?->format('d M Y, H:i') ?? '-' }}"
                                            data-recipient-count="{{ (int) $log->recipient_count }}"
                                            data-email-count="{{ (int) $log->email_queued_count }}"
                                            @click="detailModal = {
                                                open: true,
                                                subject: $el.dataset.subject || '',
                                                message: $el.dataset.message || '',
                                                target: $el.dataset.target || '',
                                                sender: $el.dataset.sender || 'Administrator',
                                                sentAt: $el.dataset.sentAt || '-',
                                                recipientCount: Number($el.dataset.recipientCount || 0),
                                                emailCount: Number($el.dataset.emailCount || 0)
                                            }"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                                        >
                                            Lihat Detail
                                        </button>
                                        <form action="{{ route('admin.broadcast.destroy', $log) }}" method="POST" onsubmit="return confirm('Hapus riwayat notifikasi ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-600">Belum ada riwayat notifikasi yang dikirim Admin</p>
                                    <p class="mt-1 text-xs text-slate-400">Setiap notifikasi yang dikirim melalui formulir di atas akan tercatat di tabel ini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($broadcastLogs->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                    {{ $broadcastLogs->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Detail Pesan Notifikasi --}}
        <div
            x-show="detailModal.open"
            x-cloak
            @keydown.escape.window="detailModal.open = false"
            style="z-index: 80; background-color: rgba(15, 23, 42, 0.55);"
            class="fixed inset-0 flex items-center justify-center p-4"
        >
            <div @click.outside="detailModal.open = false" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 bg-slate-50 px-6 py-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-violet-600">Detail Riwayat Notifikasi</p>
                        <h3 class="mt-0.5 text-base font-bold text-slate-900" x-text="detailModal.subject"></h3>
                    </div>
                    <button type="button" @click="detailModal.open = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-semibold text-slate-700" x-text="'Target: ' + detailModal.target"></span>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-semibold text-slate-700" x-text="'Pengirim: ' + detailModal.sender"></span>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-semibold text-slate-500" x-text="detailModal.sentAt"></span>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-sm text-slate-700 whitespace-pre-line leading-relaxed max-h-72 overflow-y-auto" x-text="detailModal.message"></div>
                    <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                        <span>Terkirim ke <strong class="text-slate-800" x-text="detailModal.recipientCount"></strong> notif web &amp; <strong class="text-slate-800" x-text="detailModal.emailCount"></strong> email</span>
                        <button type="button" @click="detailModal.open = false" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800 transition">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
