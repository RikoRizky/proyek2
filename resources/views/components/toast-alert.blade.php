@props([
    'type' => 'success',
    'message' => '',
    'duration' => 5000,
    'title' => null,
])

@php
    $isError = $type === 'error';
    $title = $title ?? ($isError ? 'GAGAL' : 'BERHASIL');
@endphp

<div
    x-data="{
        show: true,
        progress: 100,
        init() {
            const stepMs = 50;
            const totalSteps = {{ (int) $duration }} / stepMs;
            const decrement = 100 / totalSteps;
            const timer = setInterval(() => {
                this.progress = Math.max(0, this.progress - decrement);
                if (this.progress <= 0) {
                    clearInterval(timer);
                    this.show = false;
                }
            }, stepMs);
        }
    }"
    x-show="show"
    x-transition:enter="transition ease-out duration-250"
    x-transition:enter-start="opacity-0 translate-y-2 sm:translate-y-0 sm:translate-x-4"
    x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-x-0"
    x-transition:leave-end="opacity-0 translate-x-4"
    role="{{ $isError ? 'alert' : 'status' }}"
    class="fixed right-4 top-4 z-[90] w-[calc(100%-2rem)] max-w-md ui-toast-card"
>
    <div class="ui-toast-row justify-between">
        <div class="flex min-w-0 flex-1 items-start gap-4">
            <div class="ui-toast-icon {{ $isError ? 'border-rose-200 bg-rose-50' : 'border-emerald-200 bg-emerald-50' }}">
                <span class="flex h-6 w-6 items-center justify-center rounded-full {{ $isError ? 'bg-rose-600' : 'bg-emerald-600' }} text-white">
                    @if ($isError)
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    @else
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    @endif
                </span>
            </div>
            <div class="ui-toast-copy">
                <p class="text-[11px] font-extrabold uppercase tracking-wider leading-4 {{ $isError ? 'text-rose-700' : 'text-emerald-700' }}">
                    {{ $title }}
                </p>
                <p class="mt-1 text-sm font-semibold leading-relaxed text-slate-800">
                    {{ $message }}
                </p>
            </div>
        </div>

        <button
            type="button"
            @click="show = false"
            class="mt-0.5 shrink-0 rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
            aria-label="Tutup notifikasi"
        >
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <div class="h-1 w-full bg-slate-100">
        <div
            class="h-full transition-[width] duration-75 ease-linear {{ $isError ? 'bg-rose-500' : 'bg-emerald-500' }}"
            :style="'width: ' + progress + '%'"
        ></div>
    </div>
</div>
