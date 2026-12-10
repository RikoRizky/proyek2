<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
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

        $recentUsers = User::query()->orderByDesc('created_at')->limit(8)->get();

        $recentDocSubs = Submission::query()
            ->latestForUnit()
            ->where('status', '!=', SubmissionStatus::Pending)
            ->with(['user', 'requirement.module'])
            ->whereHas('user', fn ($q) => $q->where('role', UserRole::Prodi))
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();

        $recentLkpsSubs = LkpsSubmission::query()
            ->with(['user', 'requirement.module'])
            ->whereHas('user', fn ($q) => $q->where('role', UserRole::Prodi))
            ->orderByDesc('updated_at')
            ->limit(16)
            ->get()
            ->filter(fn (LkpsSubmission $l) => ! empty($l->table_rows))
            ->take(8);

        $reqByCode = Requirement::query()
            ->whereNotNull('table_code')
            ->get()
            ->keyBy('table_code');

        $recentActivities = collect()
            ->merge($recentDocSubs->map(fn (Submission $s) => [
                'type'       => 'led',
                'user_name'  => $s->user?->name ?? '-',
                'title'      => $s->requirement?->title ?? $s->original_filename,
                'meta'       => 'Dokumen LED · v' . $s->version,
                'updated_at' => $s->updated_at,
            ]))
            ->merge($recentLkpsSubs->map(function (LkpsSubmission $l) use ($reqByCode) {
                $req = $l->requirement ?? ($l->table_code ? $reqByCode->get($l->table_code) : null);
                $rows = is_array($l->table_rows) ? count($l->table_rows) : 0;

                return [
                    'type'       => 'lkps',
                    'user_name'  => $l->user?->name ?? '-',
                    'title'      => $req?->title ?? ('Tabel ' . $l->table_code . ($l->table_name ? ': ' . $l->table_name : '')),
                    'meta'       => 'Tabel LKPS ' . ($l->table_code ?? '') . " · {$rows} baris",
                    'updated_at' => $l->updated_at,
                ];
            }))
            ->sortByDesc('updated_at')
            ->take(8)
            ->values();

        $ledCount = Submission::query()
            ->latestForUnit()
            ->where('status', '!=', SubmissionStatus::Pending)
            ->count();

        $lkpsCount = LkpsSubmission::query()
            ->get(['id', 'table_rows'])
            ->filter(fn (LkpsSubmission $l) => ! empty($l->table_rows))
            ->count();

        return view('admin.dashboard', [
            'modules'           => $modules,
            'pertiCount'        => User::query()->where('role', UserRole::Perti)->count(),
            'unitCount'         => User::query()->where('role', UserRole::Prodi)->count(),
            'requirementsCount' => Requirement::query()->count(),
            'submissionsCount'  => $ledCount + $lkpsCount,
            'ledCount'          => $ledCount,
            'lkpsCount'         => $lkpsCount,
            'recentUsers'       => $recentUsers,
            'recentSubmissions' => $recentDocSubs,
            'recentActivities'  => $recentActivities,
        ]);
    }
}
