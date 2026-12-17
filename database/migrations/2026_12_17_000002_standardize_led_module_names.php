<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $renames = [
            'A. Kondisi Eksternal' => [
                'II.A: Kondisi Eksternal',
                'BAB II.A: Kondisi Eksternal',
            ],
            'B. Profil Unit Pengelola Program Studi' => [
                'II.B: Profil Unit Pengelola Program Studi',
                'II.B: Profil UPPS dan Program Studi',
                'BAB II.B: Profil UPPS & PS',
            ],
            'Budaya Mutu' => ['C.1: Budaya Mutu', 'Kriteria 1: Budaya Mutu'],
            'Relevansi Pendidikan' => ['C.2: Relevansi Pendidikan', 'Kriteria 2: Relevansi Pendidikan'],
            'Relevansi Penelitian' => ['C.3: Relevansi Penelitian', 'Kriteria 3: Relevansi Penelitian'],
            'Relevansi Pengabdian kepada Masyarakat' => [
                'C.4: Relevansi Pengabdian kepada Masyarakat',
                'Kriteria 4: Relevansi Pengabdian kepada Masyarakat',
            ],
            'Akuntabilitas' => ['C.5: Akuntabilitas', 'Kriteria 5: Akuntabilitas'],
            'Diferensiasi Misi' => ['C.6: Diferensiasi Misi', 'Kriteria 6: Diferensiasi Misi'],
        ];

        DB::transaction(function () use ($renames): void {
            foreach ($renames as $newName => $oldNames) {
                $modules = DB::table('modules')
                    ->whereIn('name', [...$oldNames, $newName])
                    ->orderByRaw('CASE WHEN name = ? THEN 0 ELSE 1 END', [$newName])
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

                if ($modules->isEmpty()) {
                    continue;
                }

                $target = $modules->first();
                $now = now();

                DB::table('modules')->where('id', $target->id)->update([
                    'name' => $newName,
                    'updated_at' => $now,
                ]);

                foreach ($modules->skip(1) as $duplicate) {
                    $this->mergeModuleRequirements($duplicate->id, $target->id, $now);
                    DB::table('modules')->where('id', $duplicate->id)->delete();
                }
            }
        });
    }

    private function mergeModuleRequirements(int $sourceModuleId, int $targetModuleId, mixed $now): void
    {
        $requirements = DB::table('requirements')
            ->where('module_id', $sourceModuleId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $nextSortOrder = DB::table('requirements')
            ->where('module_id', $targetModuleId)
            ->max('sort_order') + 1;

        foreach ($requirements as $source) {
            $target = DB::table('requirements')
                ->where('module_id', $targetModuleId)
                ->where('title', $source->title)
                ->where('input_type', $source->input_type)
                ->where('table_code', $source->table_code)
                ->first();

            if (! $target) {
                DB::table('requirements')->where('id', $source->id)->update([
                    'module_id' => $targetModuleId,
                    'sort_order' => $nextSortOrder++,
                    'updated_at' => $now,
                ]);

                continue;
            }

            $this->mergeSubmissions($source->id, $target->id, $now);
            $this->mergeLkpsSubmissions($source->id, $target->id, $now);
            DB::table('supporting_documents')
                ->where('requirement_id', $source->id)
                ->update(['requirement_id' => $target->id, 'updated_at' => $now]);
            DB::table('requirements')->where('id', $source->id)->delete();
        }
    }

    private function mergeSubmissions(int $sourceRequirementId, int $targetRequirementId, mixed $now): void
    {
        $submissions = DB::table('submissions')
            ->whereIn('requirement_id', [$sourceRequirementId, $targetRequirementId])
            ->orderBy('user_id')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($submissions->groupBy('user_id') as $userSubmissions) {
            $latest = $userSubmissions
                ->filter(fn ($submission) => $submission->is_latest)
                ->sort(function ($left, $right) {
                    $dateOrder = strcmp($right->created_at, $left->created_at);

                    return $dateOrder !== 0 ? $dateOrder : (int) $right->id <=> (int) $left->id;
                })
                ->first();
            $latestId = $latest?->id ?? $userSubmissions->last()->id;
            $temporaryVersion = $userSubmissions->max('version') + $userSubmissions->count() + 1;

            foreach ($userSubmissions->values() as $index => $submission) {
                DB::table('submissions')->where('id', $submission->id)->update([
                    'version' => $temporaryVersion + $index,
                    'is_latest' => false,
                    'updated_at' => $now,
                ]);
                DB::table('submissions')->where('id', $submission->id)->update([
                    'requirement_id' => $targetRequirementId,
                ]);
            }

            foreach ($userSubmissions->values() as $index => $submission) {
                DB::table('submissions')->where('id', $submission->id)->update([
                    'version' => $index + 1,
                    'is_latest' => (int) $submission->id === (int) $latestId,
                ]);
            }
        }
    }

    private function mergeLkpsSubmissions(int $sourceRequirementId, int $targetRequirementId, mixed $now): void
    {
        $sourceRows = DB::table('lkps_submissions')
            ->where('requirement_id', $sourceRequirementId)
            ->get();

        foreach ($sourceRows as $source) {
            $target = DB::table('lkps_submissions')
                ->where('user_id', $source->user_id)
                ->where('table_code', $source->table_code)
                ->first();

            if (! $target) {
                DB::table('lkps_submissions')->where('id', $source->id)->update([
                    'requirement_id' => $targetRequirementId,
                    'updated_at' => $now,
                ]);

                continue;
            }

            if ((int) $target->id === (int) $source->id) {
                DB::table('lkps_submissions')->where('id', $source->id)->update([
                    'requirement_id' => $targetRequirementId,
                    'updated_at' => $now,
                ]);

                continue;
            }

            $sourceRows = json_decode($source->table_rows ?? 'null', true);
            $targetRows = json_decode($target->table_rows ?? 'null', true);
            $sourceHasData = is_array($sourceRows) && $sourceRows !== [];
            $targetHasData = is_array($targetRows) && $targetRows !== [];

            if ($sourceHasData && $targetHasData && $source->table_rows !== $target->table_rows) {
                throw new RuntimeException(
                    "Tabel LKPS {$source->table_code} memiliki dua isian berbeda. Satukan data tabel sebelum menjalankan migration."
                );
            }

            if ($sourceHasData && ! $targetHasData) {
                DB::table('lkps_submissions')->where('id', $target->id)->update([
                    'requirement_id' => $targetRequirementId,
                    'table_name' => $source->table_name,
                    'dynamic_headers' => $source->dynamic_headers,
                    'table_rows' => $source->table_rows,
                    'summary_data' => $source->summary_data,
                    'status' => $source->status,
                    'validation_notes' => $source->validation_notes,
                    'validated_at' => $source->validated_at,
                    'validated_by' => $source->validated_by,
                    'updated_at' => $source->updated_at,
                ]);
            }

            DB::table('lkps_submissions')->where('id', $source->id)->delete();
        }
    }

    public function down(): void
    {
        // Keep standardized names and merged evidence intact.
    }
};
