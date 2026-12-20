<?php

namespace App\Support;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Prodi;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Collection;

class UploadProgress
{
    public static function totalRequirements(): int
    {
        return Requirement::query()->count();
    }

    public static function modulesWithRequirements(): Collection
    {
        return Module::query()
            ->with(['requirements' => fn ($q) => $q->orderBy('sort_order')->select([
                'id',
                'module_id',
                'input_type',
                'table_code',
                'sort_order',
            ])])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'sort_order']);
    }

    /**
     * @return array{
     *     uploaded: int,
     *     approved: int,
     *     revision: int,
     *     pending_validation: int,
     *     led_uploaded: int,
     *     led_total: int,
     *     lkps_uploaded: int,
     *     lkps_total: int,
     *     total: int,
     *     percent: int,
     *     approved_percent: int,
     *     modules: list<array<string, mixed>>
     * }
     */
    public static function forUnit(User $unit): array
    {
        $modules = self::modulesWithRequirements();
        $totalReq = (int) $modules->sum(fn (Module $m) => $m->requirements->count());

        $latestSubmissions = Submission::query()
            ->where('user_id', $unit->id)
            ->latestForUnit()
            ->get()
            ->keyBy('requirement_id');

        $lkpsRecords = LkpsSubmission::query()
            ->where('user_id', $unit->id)
            ->get();

        $lkpsByCode = $lkpsRecords->whereNotNull('table_code')->keyBy('table_code');
        $lkpsByReqId = $lkpsRecords->whereNotNull('requirement_id')->keyBy('requirement_id');

        $moduleRows = $modules->map(function (Module $module) use ($latestSubmissions, $lkpsByCode, $lkpsByReqId) {
            $total = $module->requirements->count();

            $uploaded = 0;
            $approved = 0;
            $revision = 0;
            $pendingValidation = 0;

            $ledTotal = 0;
            $ledUploaded = 0;
            $ledApproved = 0;
            $ledRevision = 0;
            $ledPendingVal = 0;
            $lkpsTotal = 0;
            $lkpsUploaded = 0;
            $lkpsApproved = 0;
            $lkpsRevision = 0;
            $lkpsPendingVal = 0;

            foreach ($module->requirements as $requirement) {
                $tableCode = $requirement->table_code;
                $isTableReq = $requirement->isTable() || ! empty($tableCode);

                if ($isTableReq) {
                    $lkpsTotal++;
                } else {
                    $ledTotal++;
                }

                $lkps = $isTableReq
                    ? (($tableCode ? $lkpsByCode->get($tableCode) : null) ?? $lkpsByReqId->get($requirement->id))
                    : null;
                $sub = $latestSubmissions->get($requirement->id);

                $hasLkps = $lkps && ! empty($lkps->table_rows);
                $hasDoc = $sub && $sub->status !== SubmissionStatus::Pending;

                $primaryType = $isTableReq
                    ? ($hasLkps ? 'lkps' : ($hasDoc ? 'doc' : null))
                    : ($hasDoc ? 'doc' : ($hasLkps ? 'lkps' : null));

                if ($primaryType === 'lkps') {
                    $uploaded++;
                    if ($isTableReq) {
                        $lkpsUploaded++;
                    } else {
                        $ledUploaded++;
                    }

                    if ($lkps->status === 'approved') {
                        $approved++;
                        if ($isTableReq) {
                            $lkpsApproved++;
                        } else {
                            $ledApproved++;
                        }
                    } elseif ($lkps->status === 'revision') {
                        $revision++;
                        if ($isTableReq) {
                            $lkpsRevision++;
                        } else {
                            $ledRevision++;
                        }
                    } else {
                        $pendingValidation++;
                        if ($isTableReq) {
                            $lkpsPendingVal++;
                        } else {
                            $ledPendingVal++;
                        }
                    }
                } elseif ($primaryType === 'doc') {
                    $uploaded++;
                    if ($isTableReq) {
                        $lkpsUploaded++;
                    } else {
                        $ledUploaded++;
                    }

                    if ($sub->status === SubmissionStatus::Approved) {
                        $approved++;
                        if ($isTableReq) {
                            $lkpsApproved++;
                        } else {
                            $ledApproved++;
                        }
                    } elseif ($sub->status === SubmissionStatus::Revision) {
                        $revision++;
                        if ($isTableReq) {
                            $lkpsRevision++;
                        } else {
                            $ledRevision++;
                        }
                    } else {
                        $pendingValidation++;
                        if ($isTableReq) {
                            $lkpsPendingVal++;
                        } else {
                            $ledPendingVal++;
                        }
                    }
                }
            }

            $percent = $total > 0 ? (int) round(($uploaded / $total) * 100) : 0;
            $approvedPercent = $total > 0 ? (int) round(($approved / $total) * 100) : 0;

            return [
                'module_id'               => $module->id,
                'name'                    => $module->name,
                'led_label'               => $module->ledLabel(),
                'short_label'             => $module->shortLabel(),
                'uploaded'                => $uploaded,
                'approved'                => $approved,
                'revision'                => $revision,
                'pending_validation'      => $pendingValidation,
                'led_uploaded'            => $ledUploaded,
                'led_approved'            => $ledApproved,
                'led_revision'            => $ledRevision,
                'led_total'               => $ledTotal,
                'led_pending_validation'  => $ledPendingVal,
                'lkps_uploaded'           => $lkpsUploaded,
                'lkps_approved'           => $lkpsApproved,
                'lkps_revision'           => $lkpsRevision,
                'lkps_total'              => $lkpsTotal,
                'lkps_pending_validation' => $lkpsPendingVal,
                'total'              => $total,
                'percent'            => $percent,
                'approved_percent'   => $approvedPercent,
            ];
        })->values()->all();

        $col = collect($moduleRows);
        $uploadedTotal = (int) $col->sum('uploaded');
        $approvedTotal = (int) $col->sum('approved');
        $revisionTotal = (int) $col->sum('revision');
        $pendingValidationTotal = (int) $col->sum('pending_validation');
        $ledUploadedTotal = (int) $col->sum('led_uploaded');
        $ledTotalAll = (int) $col->sum('led_total');
        $ledPendingTotal = (int) $col->sum('led_pending_validation');
        $lkpsUploadedTotal = (int) $col->sum('lkps_uploaded');
        $lkpsTotalAll = (int) $col->sum('lkps_total');
        $lkpsPendingTotal = (int) $col->sum('lkps_pending_validation');

        return [
            'uploaded'                => $uploadedTotal,
            'approved'                => $approvedTotal,
            'revision'                => $revisionTotal,
            'pending_validation'      => $pendingValidationTotal,
            'led_uploaded'            => $ledUploadedTotal,
            'led_total'               => $ledTotalAll,
            'led_pending_validation'  => $ledPendingTotal,
            'lkps_uploaded'           => $lkpsUploadedTotal,
            'lkps_total'              => $lkpsTotalAll,
            'lkps_pending_validation' => $lkpsPendingTotal,
            'total'              => $totalReq,
            'percent'            => $totalReq > 0 ? (int) round(($uploadedTotal / $totalReq) * 100) : 0,
            'approved_percent'   => $totalReq > 0 ? (int) round(($approvedTotal / $totalReq) * 100) : 0,
            'modules'            => $moduleRows,
        ];
    }

    /**
     * @return array{
     *     total_requirements: int,
     *     units: list<array<string, mixed>>,
     *     summary: array<string, int|float>
     * }
     */
    public static function forAllUnits(): array
    {
        $totalReq = self::totalRequirements();
        $units = User::query()
            ->where('role', UserRole::Prodi)
            ->with('prodiProfile.perti.user')
            ->orderBy('name')
            ->get();

        $rows = $units->map(function (User $unit) use ($totalReq) {
            $progress = self::forUnit($unit);
            $uniName = $unit->prodiProfile?->perti?->user?->name ?? 'Lainnya';

            return [
                'id'                 => $unit->id,
                'prodi_id'           => $unit->prodiProfile?->id,
                'name'               => $unit->name,
                'university_name'    => $uniName,
                'uploaded'           => $progress['uploaded'],
                'approved'           => $progress['approved'],
                'revision'           => $progress['revision'],
                'pending_validation' => $progress['pending_validation'],
                'led_uploaded'       => $progress['led_uploaded'],
                'led_total'          => $progress['led_total'],
                'lkps_uploaded'      => $progress['lkps_uploaded'],
                'lkps_total'         => $progress['lkps_total'],
                'total'              => $totalReq,
                'percent'            => $progress['percent'],
                'modules'            => $progress['modules'],
            ];
        })->values()->all();

        $collection = collect($rows);

        return [
            'total_requirements' => $totalReq,
            'units' => $rows,
            'summary' => [
                'unit_count'               => $collection->count(),
                'complete_count'           => $collection->where('percent', 100)->count(),
                'in_progress_count'        => $collection->where(fn (array $row) => $row['percent'] > 0 && $row['percent'] < 100)->count(),
                'empty_count'              => $collection->where('percent', 0)->count(),
                'average_percent'          => $collection->isEmpty() ? 0.0 : round($collection->avg('percent'), 1),
                'total_uploaded'           => (int) $collection->sum('uploaded'),
                'total_approved'           => (int) $collection->sum('approved'),
                'total_revision'           => (int) $collection->sum('revision'),
                'total_pending_validation' => (int) $collection->sum('pending_validation'),
                'total_led_uploaded'       => (int) $collection->sum('led_uploaded'),
                'total_lkps_uploaded'      => (int) $collection->sum('lkps_uploaded'),
            ],
        ];
    }

    /**
     * @return array{
     *     total_requirements: int,
     *     units: list<array<string, mixed>>,
     *     summary: array<string, int|float>
     * }
     */
    public static function forAllUnitsOfPerti(User $perti): array
    {
        $totalReq = self::totalRequirements();

        $pertiProfile = $perti->pertiProfile;
        if (is_null($pertiProfile)) {
            return [
                'total_requirements' => $totalReq,
                'units' => [],
                'summary' => [
                    'unit_count'               => 0,
                    'complete_count'           => 0,
                    'in_progress_count'        => 0,
                    'empty_count'              => 0,
                    'average_percent'          => 0.0,
                    'total_uploaded'           => 0,
                    'total_approved'           => 0,
                    'total_revision'           => 0,
                    'total_pending_validation' => 0,
                    'total_led_uploaded'       => 0,
                    'total_lkps_uploaded'      => 0,
                ],
            ];
        }

        $prodiRecords = Prodi::query()
            ->where('perti_id', $pertiProfile->id)
            ->get()
            ->keyBy('user_id');

        $units = User::query()
            ->whereIn('id', $prodiRecords->keys())
            ->orderBy('name')
            ->get(['id', 'name']);

        $rows = $units->map(function (User $unit) use ($totalReq, $prodiRecords) {
            $progress = self::forUnit($unit);
            $prodiRecord = $prodiRecords->get($unit->id);

            return [
                'id'                 => $unit->id,
                'prodi_id'           => $prodiRecord?->id,
                'name'               => $unit->name,
                'uploaded'           => $progress['uploaded'],
                'approved'           => $progress['approved'],
                'revision'           => $progress['revision'],
                'pending_validation' => $progress['pending_validation'],
                'led_uploaded'       => $progress['led_uploaded'],
                'led_total'          => $progress['led_total'],
                'lkps_uploaded'      => $progress['lkps_uploaded'],
                'lkps_total'         => $progress['lkps_total'],
                'total'              => $totalReq,
                'percent'            => $progress['percent'],
                'modules'            => $progress['modules'],
            ];
        })->values()->all();

        $collection = collect($rows);

        return [
            'total_requirements' => $totalReq,
            'units' => $rows,
            'summary' => [
                'unit_count'               => $collection->count(),
                'complete_count'           => $collection->where('percent', 100)->count(),
                'in_progress_count'        => $collection->where(fn (array $row) => $row['percent'] > 0 && $row['percent'] < 100)->count(),
                'empty_count'              => $collection->where('percent', 0)->count(),
                'average_percent'          => $collection->isEmpty() ? 0.0 : round($collection->avg('percent'), 1),
                'total_uploaded'           => (int) $collection->sum('uploaded'),
                'total_approved'           => (int) $collection->sum('approved'),
                'total_revision'           => (int) $collection->sum('revision'),
                'total_pending_validation' => (int) $collection->sum('pending_validation'),
                'total_led_uploaded'       => (int) $collection->sum('led_uploaded'),
                'total_lkps_uploaded'      => (int) $collection->sum('lkps_uploaded'),
            ],
        ];
    }
}
