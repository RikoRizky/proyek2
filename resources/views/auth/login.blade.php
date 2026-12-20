<x-guest-layout>
    <div class="mb-7 text-center">
        <h1 class="text-2xl font-extrabold tracking-tight text-[#141E28]">Masuk ke Akun</h1>
        <p class="mt-1.5 text-sm text-[#223142]/75">Kelola dokumen dan progress akreditasi kampus Anda</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5" x-data="{ showPassword: false }" onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn) { btn.disabled = true; btn.classList.add('opacity-70', 'cursor-not-allowed'); }">
        @csrf

        <div>
            <a href="{{ route('google.login') }}" class="flex w-full items-center justify-center gap-3 rounded-xl border border-[#B8AE9C]/70 bg-white px-4 py-3 text-sm font-semibold text-[#141E28] shadow-xs hover:bg-[#FBF9F4] hover:border-[#B34728]/50 focus:outline-none focus:ring-2 focus:ring-[#B34728]/25 transition-all">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24">
                    <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                    <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                    <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                    <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                </svg>
                Lanjutkan dengan Google
            </a>
        </div>

        <div class="relative flex items-center py-1">
            <div class="flex-grow border-t border-[#B8AE9C]/50"></div>
            <span class="mx-3 text-[11px] font-bold uppercase tracking-wider text-[#223142]/50">Atau login email</span>
            <div class="flex-grow border-t border-[#B8AE9C]/50"></div>
        </div>

        <div>
            <x-input-label for="email" value="Email" class="text-sm font-semibold text-[#141E28]" />
            <div class="relative mt-1.5">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#223142]/45">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                    </svg>
                </div>
                <x-text-input id="email"
                    class="block w-full rounded-xl border-[#B8AE9C]/80 bg-white pl-10 pr-4 py-2.5 text-sm text-[#141E28] placeholder:text-[#223142]/40 focus:border-[#B34728] focus:ring-2 focus:ring-[#B34728]/20 transition-shadow duration-200"
                    type="email"
                    name="email"
                    :value="old('email')"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="nama@institusi.ac.id" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata sandi" class="text-sm font-semibold text-[#141E28]" />
                @if (Route::has('password.request'))
                    <a class="text-xs font-semibold text-[#B34728] hover:text-[#96371B] hover:underline" href="{{ route('password.request') }}">
                        Lupa kata sandi?
                    </a>
                @endif
            </div>
            <div class="relative mt-1.5">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#223142]/45">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </div>
                <x-text-input id="password"
                    class="block w-full rounded-xl border-[#B8AE9C]/80 bg-white pl-10 pr-11 py-2.5 text-sm text-[#141E28] placeholder:text-[#223142]/40 focus:border-[#B34728] focus:ring-2 focus:ring-[#B34728]/20 transition-shadow duration-200"
                    ::type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••" />
                <button type="button"
                    @click="showPassword = !showPassword"
                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#223142]/50 hover:text-[#141E28] transition">
                    <svg x-show="!showPassword" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <svg x-show="showPassword" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex items-center justify-between gap-4">
            <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2">
                <input id="remember_me" type="checkbox" class="rounded border-[#B8AE9C] text-[#B34728] shadow-xs focus:ring-[#B34728]/30" name="remember">
                <span class="text-sm text-[#223142]/80">Ingat saya</span>
            </label>
        </div>

        <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:justify-between sm:items-center">
            <a href="{{ route('home') }}" class="text-sm font-semibold text-[#223142]/70 hover:text-[#141E28] transition-colors order-2 sm:order-1 text-center sm:text-left">
                &larr; Kembali ke Beranda
            </a>
            <div class="flex flex-col sm:flex-row gap-3 order-1 sm:order-2">
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="ui-btn-secondary flex-1 justify-center sm:flex-initial">Daftar</a>
                @endif
                <button type="submit" class="ui-btn-primary flex-1 justify-center px-6 sm:flex-initial">
                    Masuk
                </button>
            </div>
        </div>
        @unless (Route::has('register'))
            <p class="pt-3 text-center text-xs leading-relaxed text-[#223142]/70 border-t border-[#B8AE9C]/35">
                Belum memiliki akun perguruan tinggi? <a href="{{ route('harga') }}" class="font-semibold text-[#B34728] hover:text-[#96371B] hover:underline">Lihat paket berlangganan →</a>
            </p>
        @endunless
    </form>
</x-guest-layout>
