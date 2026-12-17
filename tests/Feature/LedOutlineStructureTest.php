<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LedOutlineStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_led_modules_follow_the_official_outline_without_identity_section(): void
    {
        $this->seed();

        $this->assertSame([
            'I. Pendahuluan',
            'II.A: Kondisi Eksternal',
            'II.B: Profil Unit Pengelola Program Studi',
            'C.1: Budaya Mutu',
            'C.2: Relevansi Pendidikan',
            'C.3: Relevansi Penelitian',
            'C.4: Relevansi Pengabdian kepada Masyarakat',
            'C.5: Akuntabilitas',
            'C.6: Diferensiasi Misi',
            'D. Suplemen Program Studi',
            'E. Penutup',
        ], Module::query()->orderBy('sort_order')->pluck('name')->all());

        $this->assertDatabaseMissing('modules', [
            'name' => 'Bagian 0: Identitas Pengusul & Tim',
        ]);
    }

    public function test_criteria_include_the_instrument_subpoints_and_keep_lkps_tables(): void
    {
        $this->seed();

        $criteria = Module::query()
            ->whereIn('name', [
                'C.1: Budaya Mutu',
                'C.2: Relevansi Pendidikan',
                'C.3: Relevansi Penelitian',
                'C.4: Relevansi Pengabdian kepada Masyarakat',
                'C.5: Akuntabilitas',
                'C.6: Diferensiasi Misi',
            ])
            ->withCount(['requirements' => fn ($query) => $query->where('input_type', 'document')])
            ->orderBy('sort_order')
            ->get();

        $this->assertSame([10, 20, 15, 15, 10, 5], $criteria->pluck('requirements_count')->all());

        $this->assertDatabaseHas('requirements', [
            'title' => '2.1 [PENETAPAN] D. Prestasi mahasiswa dan kompetensi lulusan',
        ]);
        $this->assertDatabaseHas('requirements', [
            'title' => '3.1 [PENETAPAN] B. Pelaksanaan peta jalan dan keterlibatan mahasiswa',
        ]);
        $this->assertDatabaseHas('requirements', [
            'title' => '6.1 [PENETAPAN] VMTS dan ciri khas keilmuan',
        ]);

        $this->assertSame(31, Requirement::query()
            ->whereIn('input_type', ['table', 'matrix'])
            ->whereNotNull('table_code')
            ->distinct('table_code')
            ->count('table_code'));

        $cultureModule = Module::query()->where('name', 'C.1: Budaya Mutu')->firstOrFail();
        $lastDocumentOrder = Requirement::query()
            ->where('module_id', $cultureModule->id)
            ->where('input_type', 'document')
            ->max('sort_order');
        $firstTableOrder = Requirement::query()
            ->where('module_id', $cultureModule->id)
            ->whereIn('input_type', ['table', 'matrix'])
            ->min('sort_order');

        $this->assertGreaterThan($lastDocumentOrder, $firstTableOrder);
    }

    public function test_profile_module_contains_exactly_the_eight_requested_sections(): void
    {
        $this->seed();

        $profileModule = Module::query()
            ->where('name', 'II.B: Profil Unit Pengelola Program Studi')
            ->firstOrFail();

        $this->assertSame([
            'B.1 Sejarah Unit Pengelola Program Studi',
            'B.2 Visi, Misi, Tujuan, Strategi, dan Tata Nilai',
            'B.3 Organisasi dan Tata Kerja',
            'B.4 Mahasiswa dan Lulusan',
            'B.5 Dosen dan Tenaga Kependidikan',
            'B.6 Keuangan, Sarana, dan Prasarana',
            'B.7 Sistem Penjaminan Mutu',
            'B.8 Kinerja Unit Pengelola Program Studi dan Program Studi yang Diakreditasi',
        ], $profileModule->requirements()->orderBy('sort_order')->pluck('title')->all());
    }

    public function test_profile_section_migration_merges_old_b8_uploads_without_losing_versions(): void
    {
        $user = User::factory()->create(['role' => UserRole::Prodi]);
        $module = Module::query()->create([
            'name' => 'II.B: Profil Unit Pengelola Program Studi',
            'sort_order' => 3,
        ]);
        $performance = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'B.8.1 Kinerja UPPS dan Program Studi',
            'input_type' => 'document',
            'sort_order' => 8,
        ]);
        $analysis = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'B.8.2 Analisis Kekuatan, Kelemahan, Peluang, Ancaman, dan Kelayakan',
            'input_type' => 'document',
            'sort_order' => 9,
        ]);

        $firstSubmission = Submission::query()->create([
            'requirement_id' => $performance->id,
            'user_id' => $user->id,
            'file_path' => 'submissions/profile-b8-v1.pdf',
            'original_filename' => 'profile-b8-v1.pdf',
            'status' => 'uploaded',
            'version' => 1,
            'is_latest' => true,
        ]);
        $latestSubmission = Submission::query()->create([
            'requirement_id' => $analysis->id,
            'user_id' => $user->id,
            'file_path' => 'submissions/profile-b8-v2.pdf',
            'original_filename' => 'profile-b8-v2.pdf',
            'status' => 'uploaded',
            'version' => 1,
            'is_latest' => true,
        ]);
        $latestSubmission->update(['created_at' => now()->addSecond()]);

        $migration = require database_path('migrations/2026_12_17_000001_merge_profile_performance_requirements.php');
        $migration->up();

        $profileRequirements = Requirement::query()
            ->where('module_id', $module->id)
            ->orderBy('sort_order')
            ->get();
        $merged = $profileRequirements->firstWhere(
            'title',
            'B.8 Kinerja Unit Pengelola Program Studi dan Program Studi yang Diakreditasi'
        );
        $this->assertNotNull($merged, $profileRequirements->pluck('title')->implode(', '));

        $this->assertSame(1, Requirement::query()
            ->where('module_id', $module->id)
            ->where('sort_order', '>=', 8)
            ->count());
        $this->assertEqualsCanonicalizing(
            [$firstSubmission->id, $latestSubmission->id],
            $merged->submissions()->pluck('id')->all()
        );
        $this->assertSame([1, 2], $merged->submissions()->orderBy('version')->pluck('version')->all());
        $this->assertSame(1, $merged->submissions()->where('is_latest', true)->count());
        $this->assertDatabaseMissing('requirements', ['id' => $analysis->id]);
    }

    public function test_prodi_sidebar_separates_led_and_lkps_module_navigation(): void
    {
        $this->seed();

        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $ledModule = Module::query()->where('name', 'I. Pendahuluan')->firstOrFail();
        $lkpsModule = Module::query()->where('name', 'C.1: Budaya Mutu')->firstOrFail();

        $response = $this->actingAs($prodi)->get(route('unit.submissions.module', [
            'module' => $ledModule,
            'tab' => 'led',
        ]));

        $response->assertOk();
        $response->assertSee('LED</span>', false);
        $response->assertSee('LKPS</span>', false);
        $response->assertDontSee('Dokumen &amp; LKPS', false);
        $response->assertSee(route('unit.submissions.module', [
            'module' => $lkpsModule,
            'tab' => 'lkps',
        ]), false);
    }
}
