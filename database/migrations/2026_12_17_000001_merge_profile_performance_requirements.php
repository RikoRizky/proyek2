<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $modules = DB::table('modules')
            ->whereIn('name', [
                'B. Profil Unit Pengelola Program Studi',
                'II.B: Profil Unit Pengelola Program Studi',
                'II.B: Profil UPPS dan Program Studi',
                'BAB II.B: Profil UPPS & PS',
            ])
            ->orderBy('id')
            ->get();

        $now = now();

        foreach ($modules as $module) {
            $this->mergeRequirement(
                $module->id,
                'B.5 Dosen dan Tenaga Kependidikan',
                [
                    'II.B.5 Dosen (DTPR) & Tenaga Kependidikan',
                    'II.B.5 Dosen (DTPR) & Tendik',
                ],
                'Jelaskan jumlah, kualifikasi, kecukupan, kinerja, dan prestasi dosen serta tenaga kependidikan.',
                5,
                $now
            );

            $this->mergeRequirement(
                $module->id,
                'B.8 Kinerja Unit Pengelola Program Studi dan Program Studi yang Diakreditasi',
                [
                    'B.8.1 Kinerja UPPS dan Program Studi',
                    'II.B.8 Kinerja Unggulan UPPS & PS',
                    'B.8.2 Analisis Kekuatan, Kelemahan, Peluang, Ancaman, dan Kelayakan',
                    'II.B.9 Analisis SWOT & Kelayakan',
                ],
                'Jelaskan kinerja Unit Pengelola Program Studi dan program studi yang diakreditasi, termasuk capaian utama, analisis kekuatan, kelemahan, peluang, ancaman, serta kelayakan pengembangan.',
                8,
                $now
            );
        }
    }

    private function mergeRequirement(
        int $moduleId,
        string $targetTitle,
        array $sourceTitles,
        string $description,
        int $sortOrder,
        mixed $now
    ): void {
        $targetId = DB::table('requirements')
            ->where('module_id', $moduleId)
            ->where('title', $targetTitle)
            ->value('id');

        $requirementIds = DB::table('requirements')
            ->where('module_id', $moduleId)
            ->whereIn('title', [...$sourceTitles, $targetTitle])
            ->orderBy('id')
            ->pluck('id');

        if (! $targetId) {
            foreach ($sourceTitles as $sourceTitle) {
                $targetId = DB::table('requirements')
                    ->where('module_id', $moduleId)
                    ->where('title', $sourceTitle)
                    ->value('id');

                if ($targetId) {
                    break;
                }
            }
        }

        if (! $targetId) {
            $targetId = DB::table('requirements')->insertGetId([
                'module_id' => $moduleId,
                'title' => $targetTitle,
                'description' => $description,
                'input_type' => 'document',
                'table_code' => null,
                'sort_order' => $sortOrder,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $sourceIds = $requirementIds
            ->reject(fn ($id) => (int) $id === (int) $targetId)
            ->values();

        if ($sourceIds->isNotEmpty()) {
            $this->moveSubmissions($requirementIds, $sourceIds, (int) $targetId, $now);

            DB::table('lkps_submissions')
                ->whereIn('requirement_id', $sourceIds)
                ->update(['requirement_id' => $targetId, 'updated_at' => $now]);

            DB::table('supporting_documents')
                ->whereIn('requirement_id', $sourceIds)
                ->update(['requirement_id' => $targetId, 'updated_at' => $now]);

            DB::table('requirements')->whereIn('id', $sourceIds)->delete();
        }

        DB::table('requirements')->where('id', $targetId)->update([
            'title' => $targetTitle,
            'description' => $description,
            'input_type' => 'document',
            'table_code' => null,
            'sort_order' => $sortOrder,
            'updated_at' => $now,
        ]);
    }

    private function moveSubmissions(Collection $requirementIds, Collection $sourceIds, int $targetId, mixed $now): void
    {
        $sourceIdValues = $sourceIds->map(fn ($id) => (int) $id)->all();
        $submissions = DB::table('submissions')
            ->whereIn('requirement_id', $requirementIds)
            ->orderBy('user_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($submissions->groupBy('user_id') as $userSubmissions) {
            $latestSubmission = $userSubmissions
                ->filter(fn ($submission) => $submission->is_latest)
                ->sort(function ($left, $right) {
                    $createdAtOrder = strcmp($right->created_at, $left->created_at);

                    return $createdAtOrder !== 0
                        ? $createdAtOrder
                        : (int) $right->id <=> (int) $left->id;
                })
                ->first();
            $latestId = $latestSubmission?->id ?? $userSubmissions->last()->id;

            $sourceSubmissions = $userSubmissions
                ->filter(fn ($submission) => in_array((int) $submission->requirement_id, $sourceIdValues, true))
                ->values();
            $temporaryVersion = $userSubmissions->max('version') + $userSubmissions->count() + 1;

            foreach ($sourceSubmissions as $index => $submission) {
                DB::table('submissions')->where('id', $submission->id)->update([
                    'version' => $temporaryVersion + $index,
                    'updated_at' => $now,
                ]);
                DB::table('submissions')->where('id', $submission->id)->update([
                    'requirement_id' => $targetId,
                ]);
            }

            $mergedSubmissions = DB::table('submissions')
                ->where('requirement_id', $targetId)
                ->where('user_id', $userSubmissions->first()->user_id)
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();
            $versionOffset = $mergedSubmissions->max('version') + $mergedSubmissions->count() + 1;

            foreach ($mergedSubmissions as $submission) {
                DB::table('submissions')->where('id', $submission->id)->update([
                    'version' => $submission->version + $versionOffset,
                    'is_latest' => false,
                    'updated_at' => $now,
                ]);
            }

            foreach ($mergedSubmissions->values() as $index => $submission) {
                DB::table('submissions')->where('id', $submission->id)->update([
                    'version' => $index + 1,
                    'is_latest' => (int) $submission->id === (int) $latestId,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep the consolidated requirements and submitted evidence intact.
    }
};
