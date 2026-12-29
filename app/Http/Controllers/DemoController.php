<?php

namespace App\Http\Controllers;

use App\Services\DemoSandboxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoController extends Controller
{
    public function __construct(
        private readonly DemoSandboxService $demoSandbox
    ) {
    }

    /**
     * Masuk ke Mode Demo langsung sebagai Prodi atau Perguruan Tinggi (Perti).
     */
    public function enter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:prodi,perti'],
        ]);

        $accounts = $this->demoSandbox->ensureReady();
        $targetUser = $accounts[$validated['role']];

        Auth::login($targetUser);
        $request->session()->regenerate();
        $request->session()->put('demo_mode', true);

        $roleLabel = $validated['role'] === 'perti'
            ? 'Perguruan Tinggi (Validator)'
            : 'Program Studi (Pengisi Data)';

        return redirect()->route('dashboard')
            ->with('status', "Selamat datang di Mode Demo SILADATA! Anda masuk sebagai {$roleLabel}.");
    }

    /**
     * Beralih cepat antara peran Prodi dan Perti selama Mode Demo.
     */
    public function switchRole(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isDemoAccount()) {
            abort(403, 'Fitur ini hanya tersedia di Mode Demo.');
        }

        $validated = $request->validate([
            'role' => ['required', 'in:prodi,perti'],
        ]);

        $accounts = $this->demoSandbox->ensureReady();
        $targetUser = $accounts[$validated['role']];

        Auth::login($targetUser);
        $request->session()->regenerate();
        $request->session()->put('demo_mode', true);

        $roleLabel = $validated['role'] === 'perti'
            ? 'Perguruan Tinggi (Validator)'
            : 'Program Studi (Pengisi Data)';

        return redirect()->route('dashboard')
            ->with('status', "Berhasil beralih ke akun demo {$roleLabel}.");
    }

    /**
     * Reset data sandbox demo kembali ke kondisi awal.
     */
    public function reset(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->isDemoAccount()) {
            abort(403, 'Fitur ini hanya tersedia di Mode Demo.');
        }

        $currentRole = $user->isPerti() ? 'perti' : 'prodi';
        $accounts = $this->demoSandbox->ensureReady(forceReset: true);

        Auth::login($accounts[$currentRole]);
        $request->session()->put('demo_mode', true);

        return redirect()->route('dashboard')
            ->with('status', 'Data demo berhasil direset ke kondisi awal.');
    }

    /**
     * Keluar dari Mode Demo dan kembali ke halaman utama.
     */
    public function exit(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('status', 'Anda telah keluar dari Mode Demo.');
    }
}
