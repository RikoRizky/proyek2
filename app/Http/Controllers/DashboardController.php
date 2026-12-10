<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\User;
use App\Support\UploadProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $progress = match ($user->role) {
            UserRole::Admin => UploadProgress::forAllUnits(),
            UserRole::Perti => UploadProgress::forAllUnitsOfPerti($user),
            UserRole::Prodi => UploadProgress::forUnit($user),
            default => null,
        };

        $stats = match ($user->role) {
            UserRole::Admin => $this->adminStats($progress ?? []),
            UserRole::Perti => $this->pertiStats($progress ?? []),
            UserRole::Prodi => $this->unitStats($progress ?? []),
        };

        return view('dashboard', [
            'stats' => $stats,
            'progress' => $progress,
        ]);
    }

    /**
     * @param  array<string, mixed>  $progress
     * @return array<string, mixed>
     */
    private function pertiStats(array $progress): array
    {
        $summary = $progress['summary'] ?? [];

        return [
            'role'                   => UserRole::Perti,
            'prodiCount'             => (int) ($summary['unit_count'] ?? 0),
            'totalRequirements'      => (int) ($progress['total_requirements'] ?? Requirement::query()->count()),
            'uploadedLatest'         => (int) ($summary['total_uploaded'] ?? 0),
            'pendingValidationCount' => (int) ($summary['total_pending_validation'] ?? 0),
            'ledUploadedCount'       => (int) ($summary['total_led_uploaded'] ?? 0),
            'lkpsUploadedCount'      => (int) ($summary['total_lkps_uploaded'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $progress
     * @return array<string, mixed>
     */
    private function adminStats(array $progress): array
    {
        $modules = Module::query()
            ->withCount([
                'requirements',
                'requirements as lkps_requirements_count' => fn ($q) => $q->where(function ($sub) {
                    $sub->whereIn('input_type', ['table', 'matrix', 'hybrid'])
                        ->orWhereNotNull('table_code');
                }),
            ])
            ->orderBy('sort_order')
            ->get();

        $summary = $progress['summary'] ?? [];

        return [
            'role'              => UserRole::Admin,
            'modules'           => $modules,
            'pertiCount'        => User::query()->where('role', UserRole::Perti)->count(),
            'unitCount'         => User::query()->where('role', UserRole::Prodi)->count(),
            'totalRequirements' => (int) ($progress['total_requirements'] ?? Requirement::query()->count()),
            'uploadedLatest'    => (int) ($summary['total_uploaded'] ?? 0),
        ];
    }

    /**
     * @param  array<string, mixed>  $progress
     * @return array<string, mixed>
     */
    private function unitStats(array $progress): array
    {
        $modules = Module::query()
            ->orderBy('sort_order')
            ->get();

        $totalReq = (int) ($progress['total'] ?? Requirement::query()->count());
        $uploadedCount = (int) ($progress['uploaded'] ?? 0);
        $notUploadedCount = max(0, $totalReq - $uploadedCount);

        return [
            'role'                   => UserRole::Prodi,
            'modules'                => $modules,
            'totalRequirements'      => $totalReq,
            'uploadedCount'          => $uploadedCount,
            'notUploadedCount'       => $notUploadedCount,
            'revisionCount'          => (int) ($progress['revision'] ?? 0),
            'approvedCount'          => (int) ($progress['approved'] ?? 0),
            'pendingValidationCount' => (int) ($progress['pending_validation'] ?? 0),
            'ledUploaded'            => (int) ($progress['led_uploaded'] ?? 0),
            'ledTotal'               => (int) ($progress['led_total'] ?? 0),
            'lkpsUploaded'           => (int) ($progress['lkps_uploaded'] ?? 0),
            'lkpsTotal'              => (int) ($progress['lkps_total'] ?? 0),
            'progressPercent'        => (int) ($progress['percent'] ?? 0),
        ];
    }
}
