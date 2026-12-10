<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Prodi;
use App\Models\Submission;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function pdf(Request $request)
    {
        $filters = $this->resolveTargetFilters($request);

        if (! empty($filters['selectionRequired'])) {
            $pertis = User::query()
                ->where('role', UserRole::Perti)
                ->with('pertiProfile.prodis.user')
                ->orderBy('name')
                ->get();

            return view('admin.reports.pdf-select', compact('pertis'));
        }

        $summaries = $this->summariesForExport($filters['onlyUnit'], $filters['pertiId']);

        $filename = 'laporan-ringkasan-akreditasi';
        if (! empty($filters['onlyUnit'])) {
            $filename .= '-' . Str::slug($filters['onlyUnit']->name);
        } elseif (! empty($filters['pertiName'])) {
            $filename .= '-' . Str::slug($filters['pertiName']);
        }
        $filename .= '.pdf';

        $logoDataUri = null;
        $logoFile = public_path('images/logoname.png');
        if (is_file($logoFile)) {
            $raw = @file_get_contents($logoFile);
            if ($raw !== false) {
                $logoDataUri = 'data:image/png;base64,' . base64_encode($raw);
            }
        }

        return Pdf::loadView('reports.accreditation-summary', [
            'summaries'   => $summaries,
            'generatedAt' => now(),
            'pertiName'   => $filters['pertiName'] ?? null,
            'logoDataUri' => $logoDataUri,
        ])->setPaper('a4', 'portrait')->download($filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveTargetFilters(Request $request): array
    {
        $user = $request->user();

        if ($user->role === UserRole::Admin) {
            if ($request->filled('user_id')) {
                $unit = User::query()
                    ->where('id', $request->integer('user_id'))
                    ->where('role', UserRole::Prodi)
                    ->with('prodiProfile.perti.user')
                    ->firstOrFail();

                return [
                    'onlyUnit'  => $unit,
                    'pertiId'   => null,
                    'pertiName' => $unit->prodiProfile?->perti?->user?->name,
                ];
            }

            if ($request->filled('perti_id')) {
                $perti = User::query()
                    ->where('id', $request->integer('perti_id'))
                    ->where('role', UserRole::Perti)
                    ->firstOrFail();
                $pertiProfile = $perti->pertiProfile;

                return [
                    'onlyUnit'  => null,
                    'pertiId'   => $pertiProfile?->id,
                    'pertiName' => $perti->name,
                ];
            }

            return ['selectionRequired' => true];
        }

        if ($user->role === UserRole::Perti) {
            $pertiProfile = $user->pertiProfile;

            if ($request->filled('user_id') && $pertiProfile) {
                $allowedUserIds = Prodi::query()
                    ->where('perti_id', $pertiProfile->id)
                    ->pluck('user_id');

                if ($allowedUserIds->contains($request->integer('user_id'))) {
                    $unit = User::query()
                        ->where('id', $request->integer('user_id'))
                        ->with('prodiProfile.perti.user')
                        ->firstOrFail();

                    return [
                        'onlyUnit'  => $unit,
                        'pertiId'   => null,
                        'pertiName' => $user->name,
                    ];
                }
            }

            return [
                'onlyUnit'  => null,
                'pertiId'   => $pertiProfile?->id,
                'pertiName' => $user->name,
            ];
        }

        abort_unless($user->role === UserRole::Prodi, 403);

        $user->loadMissing('prodiProfile.perti.user');

        return [
            'onlyUnit'  => $user,
            'pertiId'   => null,
            'pertiName' => $user->prodiProfile?->perti?->user?->name,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function summariesForExport(?User $onlyUnit, ?int $pertiId = null): array
    {
        $units = User::query()
            ->where('role', UserRole::Prodi)
            ->with('prodiProfile.perti.user')
            ->when($onlyUnit, fn ($q) => $q->where('id', $onlyUnit->id))
            ->when($pertiId, function ($q) use ($pertiId) {
                $prodiUserIds = Prodi::query()
                    ->where('perti_id', $pertiId)
                    ->pluck('user_id');
                $q->whereIn('id', $prodiUserIds);
            })
            ->orderBy('name')
            ->get();

        $modules = Module::query()
            ->with(['requirements' => fn ($q) => $q->orderBy('sort_order')])
            ->orderBy('sort_order')
            ->get();

        $totalRequirements = (int) $modules->sum(fn (Module $m) => $m->requirements->count());

        return $units->map(function (User $unit) use ($modules, $totalRequirements) {
            $approvedTotalCount = 0;
            $revisionTotalCount = 0;
            $pendingValidationTotalCount = 0;
            $ledUploadedTotal = 0;
            $ledTotalAll = 0;
            $lkpsUploadedTotal = 0;
            $lkpsTotalAll = 0;

            $latestSubmissions = Submission::query()
                ->where('user_id', $unit->id)
                ->latestForUnit()
                ->get()
                ->keyBy('requirement_id');

            $lkpsSubmissions = LkpsSubmission::query()
                ->where('user_id', $unit->id)
                ->get();

            $lkpsByCode = $lkpsSubmissions->whereNotNull('table_code')->keyBy('table_code');
            $lkpsByReqId = $lkpsSubmissions->whereNotNull('requirement_id')->keyBy('requirement_id');

            $moduleRows = $modules->map(function (Module $module) use (
                $latestSubmissions,
                $lkpsByCode,
                $lkpsByReqId,
                &$approvedTotalCount,
                &$revisionTotalCount,
                &$pendingValidationTotalCount,
                &$ledUploadedTotal,
                &$ledTotalAll,
                &$lkpsUploadedTotal,
                &$lkpsTotalAll
            ) {
                $uploaded = 0;
                $approved = 0;
                $revision = 0;
                $pendingValidation = 0;
                $ledUploaded = 0;
                $ledTotal = 0;
                $lkpsUploaded = 0;
                $lkpsTotal = 0;
                $total = $module->requirements->count();

                $requirementDetails = [];
                $itemNumber = 0;

                foreach ($module->requirements as $requirement) {
                    $itemNumber++;
                    $tableCode = $requirement->table_code;
                    $isTableReq = $requirement->isTable() || ! empty($tableCode);

                    if ($isTableReq) {
                        $lkpsTotal++;
                        $lkpsTotalAll++;
                    } else {
                        $ledTotal++;
                        $ledTotalAll++;
                    }

                    $lkps = $isTableReq
                        ? (($tableCode ? $lkpsByCode->get($tableCode) : null) ?? $lkpsByReqId->get($requirement->id))
                        : null;

                    $submission = $latestSubmissions->get($requirement->id);

                    $hasLkps = $lkps && ! empty($lkps->table_rows);
                    $hasDoc = $submission && $submission->status !== SubmissionStatus::Pending;

                    $statusLabel = 'Belum Diisi';
                    $statusKey = 'pending';
                    $validationNotes = null;
                    $validatedAt = null;
                    $detailInfo = null;

                    $primaryType = $isTableReq
                        ? ($hasLkps ? 'lkps' : ($hasDoc ? 'doc' : null))
                        : ($hasDoc ? 'doc' : ($hasLkps ? 'lkps' : null));

                    if ($primaryType === 'lkps') {
                        $uploaded++;
                        if ($isTableReq) {
                            $lkpsUploaded++;
                            $lkpsUploadedTotal++;
                        } else {
                            $ledUploaded++;
                            $ledUploadedTotal++;
                        }

                        $rowCount = count($lkps->table_rows);
                        $detailInfo = "{$rowCount} baris data terisi";
                        $validationNotes = $lkps->validation_notes;
                        $validatedAt = $lkps->validated_at;

                        if ($lkps->status === 'approved') {
                            $approved++;
                            $approvedTotalCount++;
                            $statusLabel = 'Sesuai (Valid)';
                            $statusKey = 'approved';
                        } elseif ($lkps->status === 'revision') {
                            $revision++;
                            $revisionTotalCount++;
                            $statusLabel = 'Perlu Revisi';
                            $statusKey = 'revision';
                        } else {
                            $pendingValidation++;
                            $pendingValidationTotalCount++;
                            $statusLabel = 'Menunggu Validasi';
                            $statusKey = 'uploaded';
                        }
                    } elseif ($primaryType === 'doc') {
                        $uploaded++;
                        if ($isTableReq) {
                            $lkpsUploaded++;
                            $lkpsUploadedTotal++;
                        } else {
                            $ledUploaded++;
                            $ledUploadedTotal++;
                        }

                        $fileCount = is_array($submission->files) && count($submission->files) > 0
                            ? count($submission->files)
                            : 1;
                        $detailInfo = $fileCount > 1
                            ? "Versi {$submission->version} ({$fileCount} berkas/tautan)"
                            : "Versi {$submission->version}";

                        $validationNotes = $submission->validation_notes;
                        $validatedAt = $submission->validated_at;

                        if ($submission->status === SubmissionStatus::Approved) {
                            $approved++;
                            $approvedTotalCount++;
                            $statusLabel = 'Sesuai (Valid)';
                            $statusKey = 'approved';
                        } elseif ($submission->status === SubmissionStatus::Revision) {
                            $revision++;
                            $revisionTotalCount++;
                            $statusLabel = 'Perlu Revisi';
                            $statusKey = 'revision';
                        } else {
                            $pendingValidation++;
                            $pendingValidationTotalCount++;
                            $statusLabel = 'Menunggu Validasi';
                            $statusKey = 'uploaded';
                        }
                    }

                    $validatedAtFormatted = null;
                    if (! empty($validatedAt)) {
                        try {
                            $validatedAtFormatted = Carbon::parse($validatedAt)->translatedFormat('d M Y');
                        } catch (\Throwable) {
                            $validatedAtFormatted = null;
                        }
                    }

                    $requirementDetails[] = [
                        'no'               => $itemNumber,
                        'kind'             => $isTableReq ? 'lkps' : 'led',
                        'type_badge'       => $isTableReq ? ('LKPS' . ($tableCode ? ' ' . $tableCode : '')) : 'LED',
                        'title'            => $requirement->title,
                        'status_key'       => $statusKey,
                        'status_label'     => $statusLabel,
                        'validation_notes' => $validationNotes,
                        'validated_at'     => $validatedAtFormatted,
                        'detail_info'      => $detailInfo,
                    ];
                }

                return [
                    'module'            => $module,
                    'uploaded'          => $uploaded,
                    'approved'          => $approved,
                    'revision'          => $revision,
                    'pendingValidation' => $pendingValidation,
                    'ledUploaded'       => $ledUploaded,
                    'ledTotal'          => $ledTotal,
                    'lkpsUploaded'      => $lkpsUploaded,
                    'lkpsTotal'         => $lkpsTotal,
                    'total'             => $total,
                    'progressPercent'   => $total > 0 ? (int) round(($uploaded / $total) * 100) : 0,
                    'requirements'      => $requirementDetails,
                ];
            });

            $uploadedCount = (int) $moduleRows->sum('uploaded');
            $notUploadedCount = max(0, $totalRequirements - $uploadedCount);
            $pertiObj = $unit->prodiProfile?->perti;

            return [
                'user'                   => $unit,
                'universityName'         => $pertiObj?->user?->name,
                'kodePt'                 => $pertiObj?->kode_pt,
                'kodeProdi'              => $unit->prodiProfile?->kode_prodi,
                'modules'                => $moduleRows,
                'uploadedCount'          => $uploadedCount,
                'notUploadedCount'       => $notUploadedCount,
                'approvedCount'          => $approvedTotalCount,
                'revisionCount'          => $revisionTotalCount,
                'pendingValidationCount' => $pendingValidationTotalCount,
                'ledUploadedCount'       => $ledUploadedTotal,
                'ledTotalCount'          => $ledTotalAll,
                'lkpsUploadedCount'      => $lkpsUploadedTotal,
                'lkpsTotalCount'         => $lkpsTotalAll,
                'totalRequirements'      => $totalRequirements,
                'progressPercent'        => $totalRequirements > 0 ? (int) round(($uploadedCount / $totalRequirements) * 100) : 0,
            ];
        })->all();
    }
}
