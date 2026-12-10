{{-- Komponen Notifikasi Real-Time (Bell Dropdown + Toast Pop-up) --}}
<div
    x-data="realtimeNotifications({
        userId: {{ (int) auth()->id() }},
        fetchUrl: '{{ route('notifications.index', [], false) }}',
        readAllUrl: '{{ route('notifications.read-all', [], false) }}',
        readUrlBase: '/notifications',
        csrf: '{{ csrf_token() }}'
    })"
    x-init="init()"
    @click.outside="open = false"
    class="relative"
>
    {{-- Tombol Lonceng --}}
    <button
        type="button"
        @click="toggle()"
        class="relative inline-flex h-9 w-9 items-center justify-center rounded-full border border-[#C9C1B1]/50 bg-white/80 text-[#1B2632] shadow-sm backdrop-blur-sm transition-all duration-200 hover:bg-[#EEE9DF] hover:text-[#A35139]"
        title="Notifikasi"
        aria-label="Notifikasi"
    >
        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>

        <span
            x-show="unreadCount > 0"
            x-cloak
            x-text="unreadCount > 99 ? '99+' : unreadCount"
            class="absolute -top-1 -right-1 flex h-4.5 min-w-[1.125rem] items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-black text-white shadow-sm ring-2 ring-white"
        ></span>
    </button>

    {{-- Dropdown Panel --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
        class="absolute right-0 mt-2.5 w-80 sm:w-96 origin-top-right overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xl ring-1 ring-slate-900/5 z-50"
    >
        <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-4 py-3">
            <div class="flex items-center gap-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Notifikasi</h3>
                <span
                    x-show="unreadCount > 0"
                    x-text="unreadCount + ' baru'"
                    class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700"
                ></span>
            </div>
            <button
                type="button"
                x-show="unreadCount > 0"
                @click="markAllAsRead()"
                class="text-[11px] font-semibold text-violet-600 hover:text-violet-500 hover:underline"
            >
                Tandai semua dibaca
            </button>
        </div>

        <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
            <template x-if="notifications.length === 0">
                <div class="px-4 py-10 text-center">
                    <p class="text-xs font-semibold text-slate-600">Belum ada notifikasi</p>
                    <p class="mt-1 text-[11px] text-slate-400">Aktivitas revisi, validasi, atau unggahan baru akan muncul di sini secara real-time.</p>
                </div>
            </template>

            <template x-for="notif in notifications" :key="notif.id">
                <a
                    :href="notif.url"
                    @click.prevent="openNotification(notif)"
                    class="flex items-start gap-3 px-4 py-3 transition hover:bg-slate-50"
                    :class="notif.is_unread ? 'bg-violet-50/35' : 'bg-white'"
                >
                    <span
                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                        :class="{
                            'bg-rose-100 text-rose-600': notif.status_badge === 'revision',
                            'bg-emerald-100 text-emerald-600': notif.status_badge === 'approved',
                            'bg-amber-100 text-amber-700': notif.status_badge === 'validation',
                            'bg-[#EEE9DF] text-[#A35139]': !['revision', 'approved', 'validation'].includes(notif.status_badge)
                        }"
                    >
                        <template x-if="notif.status_badge === 'revision'">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                        </template>
                        <template x-if="notif.status_badge === 'approved'">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                        </template>
                        <template x-if="notif.status_badge === 'validation'">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                        </template>
                        <template x-if="!['revision', 'approved', 'validation'].includes(notif.status_badge)">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                        </template>
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 mb-0.5" x-show="notif.module_name">
                            <span
                                class="rounded px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide"
                                :class="notif.status_badge === 'validation' ? 'bg-amber-100 text-amber-800' : 'bg-[#EEE9DF] text-[#A35139]'"
                                x-text="notif.module_name"
                            ></span>
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-xs font-bold text-slate-900 leading-snug line-clamp-2" x-text="notif.title"></p>
                            <span x-show="notif.is_unread" class="mt-1 h-2 w-2 shrink-0 rounded-full bg-rose-500"></span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-600 leading-relaxed whitespace-pre-line" :class="notif.event_type === 'admin_broadcast' ? 'line-clamp-4' : 'line-clamp-2'" x-text="notif.message"></p>
                        <template x-if="notif.notes">
                            <p class="mt-1 rounded-lg bg-slate-100/80 px-2 py-1 text-[10px] text-slate-600 line-clamp-2" x-text="notif.notes"></p>
                        </template>
                        <p class="mt-1 text-[10px] font-medium text-slate-400" x-text="notif.created_human"></p>
                    </div>
                </a>
            </template>
        </div>
    </div>

    {{-- Real-Time Toast Pop-up di Pojok Kanan Bawah --}}
    <div class="pointer-events-none fixed bottom-5 right-5 z-[90] flex w-80 sm:w-96 flex-col gap-2.5">
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                class="pointer-events-auto overflow-hidden rounded-2xl border bg-white p-4 shadow-2xl ring-1 ring-slate-900/10"
                :class="{
                    'border-rose-200': toast.status_badge === 'revision',
                    'border-emerald-200': toast.status_badge === 'approved',
                    'border-amber-200': toast.status_badge === 'validation',
                    'border-[#C9C1B1]': !['revision', 'approved', 'validation'].includes(toast.status_badge)
                }"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl"
                        :class="{
                            'bg-rose-100 text-rose-600': toast.status_badge === 'revision',
                            'bg-emerald-100 text-emerald-600': toast.status_badge === 'approved',
                            'bg-amber-100 text-amber-700': toast.status_badge === 'validation',
                            'bg-[#EEE9DF] text-[#A35139]': !['revision', 'approved', 'validation'].includes(toast.status_badge)
                        }"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Notifikasi Baru</p>
                        <p class="mt-0.5 text-xs font-bold text-slate-900 leading-snug" x-text="toast.title"></p>
                        <p class="mt-0.5 text-[11px] text-slate-600 line-clamp-2" x-text="toast.message"></p>
                        <div class="mt-2 flex items-center gap-2">
                            <button
                                type="button"
                                @click="openNotification(toast)"
                                class="rounded-lg bg-violet-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-violet-700 transition"
                            >
                                Lihat Detail
                            </button>
                            <button
                                type="button"
                                @click="dismissToast(toast.id)"
                                class="text-[11px] font-semibold text-slate-500 hover:text-slate-700"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

<script>
    function realtimeNotifications(config) {
        const storageKey = 'siladata_seen_notifs_' + config.userId;

        return {
            open: false,
            unreadCount: 0,
            notifications: [],
            toasts: [],
            pollTimer: null,
            initialized: false,

            init() {
                this.fetchNotifications();

                // Polling real-time setiap 5 detik
                this.pollTimer = setInterval(() => {
                    if (!document.hidden) {
                        this.fetchNotifications();
                    }
                }, 5000);

                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) {
                        this.fetchNotifications();
                    }
                });
            },

            toggle() {
                this.open = !this.open;
                if (this.open) {
                    this.fetchNotifications();
                }
            },

            getSeenIds() {
                try {
                    const raw = sessionStorage.getItem(storageKey);
                    return raw ? JSON.parse(raw) : [];
                } catch (e) {
                    return [];
                }
            },

            saveSeenIds(ids) {
                try {
                    sessionStorage.setItem(storageKey, JSON.stringify(ids.slice(-50)));
                } catch (e) {}
            },

            async fetchNotifications() {
                try {
                    const res = await fetch(config.fetchUrl, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!res.ok) return;
                    const data = await res.json();

                    this.unreadCount = data.unread_count ?? 0;
                    const list = Array.isArray(data.notifications) ? data.notifications : [];
                    this.notifications = list;

                    const seenIds = this.getSeenIds();
                    const newUnread = list.filter(n => n.is_unread && !seenIds.includes(n.id));

                    if (newUnread.length > 0) {
                        if (this.initialized) {
                            newUnread.slice(0, 3).forEach(n => this.pushToast(n));
                        }
                        const updatedSeen = Array.from(new Set([...seenIds, ...list.map(n => n.id)]));
                        this.saveSeenIds(updatedSeen);
                    } else if (!this.initialized && list.length > 0) {
                        const updatedSeen = Array.from(new Set([...seenIds, ...list.map(n => n.id)]));
                        this.saveSeenIds(updatedSeen);
                    }

                    this.initialized = true;
                } catch (e) {
                    // Abaikan error jaringan sementara saat polling
                }
            },

            pushToast(notif) {
                if (this.toasts.some(t => t.id === notif.id)) return;
                this.toasts.push(notif);
                setTimeout(() => {
                    this.dismissToast(notif.id);
                }, 8000);
            },

            dismissToast(id) {
                this.toasts = this.toasts.filter(t => t.id !== id);
            },

            async openNotification(notif) {
                if (notif.is_unread) {
                    try {
                        await fetch(`${config.readUrlBase}/${notif.id}/read`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': config.csrf,
                                'Accept': 'application/json',
                            },
                            keepalive: true,
                        });
                    } catch (e) {}
                }
                window.location.href = notif.url;
            },

            async markAllAsRead() {
                try {
                    const res = await fetch(config.readAllUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': config.csrf,
                            'Accept': 'application/json',
                        },
                    });
                    if (res.ok) {
                        this.unreadCount = 0;
                        this.notifications = this.notifications.map(n => ({ ...n, is_unread: false }));
                    }
                } catch (e) {}
            },
        };
    }
</script>
