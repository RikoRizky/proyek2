<?php

use App\Support\LedInstrumentCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $identityModule = DB::table('modules')
            ->where('name', 'Bagian 0: Identitas Pengusul & Tim')
            ->first();

        if ($identityModule) {
            $requirementIds = DB::table('requirements')
                ->where('module_id', $identityModule->id)
                ->pluck('id');

            $hasSubmissions = DB::table('submissions')->whereIn('requirement_id', $requirementIds)->exists()
                || DB::table('lkps_submissions')->whereIn('requirement_id', $requirementIds)->exists();

            if ($hasSubmissions) {
                throw new RuntimeException(
                    'Bagian 0 masih memiliki unggahan. Pindahkan atau arsipkan unggahan tersebut sebelum menghapus bagian ini.'
                );
            }

            DB::table('modules')->where('id', $identityModule->id)->delete();
        }

        $now = now();

        foreach (LedInstrumentCatalog::sections() as $section) {
            $module = DB::table('modules')->where('name', $section['name'])->first();

            if (! $module) {
                $module = DB::table('modules')->where('name', $section['legacy_name'])->first();
            }

            $moduleValues = [
                'name' => $section['name'],
                'description' => $section['description'],
                'sort_order' => $section['sort_order'],
                'updated_at' => $now,
            ];

            if ($module) {
                DB::table('modules')->where('id', $module->id)->update($moduleValues);
                $moduleId = $module->id;
            } else {
                $moduleId = DB::table('modules')->insertGetId([
                    ...$moduleValues,
                    'created_at' => $now,
                ]);
            }

            foreach ($section['requirements'] as $index => $requirement) {
                $legacyTitle = $requirement['legacy_title'] ?? null;

                if ($legacyTitle && $legacyTitle !== $requirement['title']) {
                    DB::table('requirements')
                        ->where('module_id', $moduleId)
                        ->where('title', $legacyTitle)
                        ->update([
                            'title' => $requirement['title'],
                            'description' => $requirement['description'],
                            'input_type' => 'document',
                            'table_code' => null,
                            'sort_order' => $index + 1,
                            'updated_at' => $now,
                        ]);
                }

                $requirementValues = [
                    'description' => $requirement['description'],
                    'input_type' => 'document',
                    'table_code' => null,
                    'sort_order' => $index + 1,
                    'updated_at' => $now,
                ];
                $existingRequirement = DB::table('requirements')
                    ->where('module_id', $moduleId)
                    ->where('title', $requirement['title'])
                    ->first();

                if ($existingRequirement) {
                    DB::table('requirements')
                        ->where('id', $existingRequirement->id)
                        ->update($requirementValues);
                } else {
                    DB::table('requirements')->insert([
                        'module_id' => $moduleId,
                        'title' => $requirement['title'],
                        ...$requirementValues,
                        'created_at' => $now,
                    ]);
                }
            }

            $sortOrder = DB::table('requirements')
                ->where('module_id', $moduleId)
                ->where('input_type', 'document')
                ->count() + 1;

            $tables = DB::table('requirements')
                ->where('module_id', $moduleId)
                ->whereIn('input_type', ['table', 'matrix'])
                ->orderBy('sort_order')
                ->get(['id']);

            foreach ($tables as $table) {
                DB::table('requirements')->where('id', $table->id)->update([
                    'sort_order' => $sortOrder++,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep the official outline and uploaded documents intact on rollback.
    }
};
