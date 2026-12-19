<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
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
            'A. Kondisi Eksternal',
            'B. Profil Unit Pengelola Program Studi',
            'Budaya Mutu',
            'Relevansi Pendidikan',
            'Relevansi Penelitian',
            'Relevansi Pengabdian kepada Masyarakat',
            'Akuntabilitas',
            'Diferensiasi Misi',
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
                'Budaya Mutu',
                'Relevansi Pendidikan',
                'Relevansi Penelitian',
                'Relevansi Pengabdian kepada Masyarakat',
                'Akuntabilitas',
                'Diferensiasi Misi',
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

        $cultureModule = Module::query()->where('name', 'Budaya Mutu')->firstOrFail();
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
            ->where('name', 'B. Profil Unit Pengelola Program Studi')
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

    public function test_module_name_migration_removes_redundant_chapter_and_criterion_prefixes(): void
    {
        $legacyNames = [
            'II.A: Kondisi Eksternal',
            'II.B: Profil Unit Pengelola Program Studi',
            'C.1: Budaya Mutu',
            'C.2: Relevansi Pendidikan',
            'C.3: Relevansi Penelitian',
            'C.4: Relevansi Pengabdian kepada Masyarakat',
            'C.5: Akuntabilitas',
            'C.6: Diferensiasi Misi',
        ];

        $legacyCultureModule = null;
        foreach ($legacyNames as $index => $name) {
            $module = Module::query()->create(['name' => $name, 'sort_order' => $index + 1]);
            if ($name === 'C.1: Budaya Mutu') {
                $legacyCultureModule = $module;
            }
        }

        $canonicalCultureModule = Module::query()->create(['name' => 'Budaya Mutu', 'sort_order' => 4]);
        $canonicalRequirement = Requirement::query()->create([
            'module_id' => $canonicalCultureModule->id,
            'title' => 'Dokumen migrasi penyatuan modul',
            'input_type' => 'document',
            'sort_order' => 1,
        ]);
        $legacyRequirement = Requirement::query()->create([
            'module_id' => $legacyCultureModule->id,
            'title' => 'Dokumen migrasi penyatuan modul',
            'input_type' => 'document',
            'sort_order' => 1,
        ]);
        $user = User::factory()->create(['role' => UserRole::Prodi]);
        Submission::query()->create([
            'requirement_id' => $canonicalRequirement->id,
            'user_id' => $user->id,
            'file_path' => 'submissions/standardize-canonical.pdf',
            'original_filename' => 'standardize-canonical.pdf',
            'status' => 'uploaded',
            'version' => 1,
            'is_latest' => true,
        ]);
        $legacySubmission = Submission::query()->create([
            'requirement_id' => $legacyRequirement->id,
            'user_id' => $user->id,
            'file_path' => 'submissions/standardize-legacy.pdf',
            'original_filename' => 'standardize-legacy.pdf',
            'status' => 'uploaded',
            'version' => 1,
            'is_latest' => true,
        ]);
        $legacySubmission->update(['created_at' => now()->addSecond()]);

        $migration = require database_path('migrations/2026_12_17_000002_standardize_led_module_names.php');
        $migration->up();

        $canonicalNames = [
            'A. Kondisi Eksternal',
            'B. Profil Unit Pengelola Program Studi',
            'Budaya Mutu',
            'Relevansi Pendidikan',
            'Relevansi Penelitian',
            'Relevansi Pengabdian kepada Masyarakat',
            'Akuntabilitas',
            'Diferensiasi Misi',
        ];

        foreach ($canonicalNames as $name) {
            $this->assertSame(1, Module::query()->where('name', $name)->count(), $name);
        }

        foreach ($legacyNames as $name) {
            $this->assertDatabaseMissing('modules', ['name' => $name]);
        }

        $this->assertSame(1, Module::query()->where('name', 'Budaya Mutu')->count());
        $mergedRequirement = Requirement::query()
            ->where('title', 'Dokumen migrasi penyatuan modul')
            ->firstOrFail();
        $this->assertSame(2, $mergedRequirement->submissions()->count());
        $this->assertSame(1, $mergedRequirement->submissions()->where('is_latest', true)->count());
    }

    public function test_profile_section_migration_merges_old_b8_uploads_without_losing_versions(): void
    {
        $user = User::factory()->create(['role' => UserRole::Prodi]);
        $module = Module::query()->create([
            'name' => 'B. Profil Unit Pengelola Program Studi',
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
        $lkpsModule = Module::query()->where('name', 'Budaya Mutu')->firstOrFail();

        $response = $this->actingAs($prodi)->get(route('unit.submissions.module', [
            'module' => $ledModule,
            'tab' => 'led',
        ]));

        $response->assertOk();
        $response->assertSee('LED</span>', false);
        $response->assertSee('LKPS</span>', false);
        $response->assertDontSee('Dokumen &amp; LKPS', false);
        $response->assertSee('BAB I', false);
        $response->assertSee('BAB II', false);
        $response->assertSee('Budaya Mutu');
        $response->assertDontSee('II.B: Profil Unit Pengelola Program Studi');
        $response->assertSee(route('unit.submissions.module', [
            'module' => $ledModule,
            'tab' => 'led',
        ]).'#req-'.$ledModule->requirements()->orderBy('sort_order')->value('id'), false);
        $response->assertSee(route('unit.submissions.module', [
            'module' => $lkpsModule,
            'tab' => 'lkps',
        ]), false);

        $profileModule = Module::query()->where('name', 'B. Profil Unit Pengelola Program Studi')->firstOrFail();
        $profileFirstRequirementId = $profileModule->requirements()->orderBy('sort_order')->value('id');
        $profileResponse = $this->get(route('unit.submissions.module', [
            'module' => $profileModule,
            'tab' => 'led',
        ]));

        $profileResponse->assertOk();
        $profileResponse->assertSee(route('unit.submissions.module', [
            'module' => $profileModule,
            'tab' => 'led',
        ]).'#req-'.$profileFirstRequirementId, false);

        $cultureModule = Module::query()->where('name', 'Budaya Mutu')->firstOrFail();
        $ledResponse = $this->get(route('unit.submissions.module', [
            'module' => $cultureModule,
            'tab' => 'led',
        ]));
        $ledResponse->assertSee('>C.1: Budaya Mutu</h1>', false);
        $ledResponse->assertSee('C. Kriteria');
        $ledResponse->assertSee('C.1: Budaya Mutu');
        $ledResponse->assertSee('1.1 [PENETAPAN] A. Kebijakan dan standar sistem tata kelola');
        $this->assertLessThan(
            strpos($ledResponse->getContent(), 'D. Suplemen Program Studi'),
            strpos($ledResponse->getContent(), 'C. Kriteria')
        );

        $lkpsResponse = $this->get(route('unit.submissions.module', [
            'module' => $cultureModule,
            'tab' => 'lkps',
        ]));
        $lkpsResponse->assertSee('>Budaya Mutu</h1>', false);
        $lkpsResponse->assertDontSee('Tabel Kinerja LKPS (Data & Excel)</span>', false);
    }

    public function test_perti_validation_navigation_separates_led_and_lkps_like_prodi(): void
    {
        $this->seed();

        $pertiUser = User::factory()->create(['role' => UserRole::Perti]);
        $prodiUser = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi = $prodiUser->prodiProfile;
        $prodi->update(['perti_id' => $pertiUser->pertiProfile->id]);
        $cultureModule = Module::query()->where('name', 'Budaya Mutu')->firstOrFail();

        $ledResponse = $this->actingAs($pertiUser)->get(route('perti.prodis.modul', [
            $prodi->id,
            $cultureModule->id,
            'tab' => 'led',
        ]));

        $ledResponse->assertOk();
        $ledResponse->assertSee('LED</span>', false);
        $ledResponse->assertSee('LKPS</span>', false);
        $ledResponse->assertSee('BAB I', false);
        $ledResponse->assertSee('BAB II', false);
        $ledResponse->assertSee('C. Kriteria');
        $ledResponse->assertSee('Dokumen Evaluasi Diri (Siklus PPEPP)');
        $ledResponse->assertDontSee('Tabel Kinerja LKPS (Data Tabel)</span>', false);
        $ledResponse->assertSee('>C.1: Budaya Mutu</h1>', false);
        $ledResponse->assertSee(route('perti.prodis.modul', [
            $prodi->id,
            $cultureModule->id,
            'tab' => 'lkps',
        ]), false);

        $lkpsResponse = $this->get(route('perti.prodis.modul', [
            $prodi->id,
            $cultureModule->id,
            'tab' => 'lkps',
        ]));

        $lkpsResponse->assertOk();
        $lkpsResponse->assertSee('>Budaya Mutu</h1>', false);
        $lkpsResponse->assertDontSee('Tabel Kinerja LKPS (Data Tabel)</span>', false);
    }

    public function test_module_progress_counts_only_the_active_led_or_lkps_section(): void
    {
        $this->seed();

        $pertiUser = User::factory()->create(['role' => UserRole::Perti]);
        $prodiUser = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi = $prodiUser->prodiProfile;
        $prodi->update(['perti_id' => $pertiUser->pertiProfile->id]);
        $module = Module::query()->where('name', 'Diferensiasi Misi')->firstOrFail();
        $documentRequirement = $module->requirements()->where('input_type', 'document')->firstOrFail();
        $module->requirements()->where('table_code', '6')->firstOrFail();
        $documentTotal = $module->requirements()->where('input_type', 'document')->count();

        Submission::query()->create([
            'requirement_id' => $documentRequirement->id,
            'user_id' => $prodiUser->id,
            'file_path' => 'accreditation/led.pdf',
            'original_filename' => 'led.pdf',
            'status' => SubmissionStatus::Approved,
            'version' => 1,
            'is_latest' => true,
        ]);

        $this->assertSame(1, $module->requirements()->whereIn('input_type', ['table', 'matrix'])->count());

        $prodiLkpsResponse = $this->actingAs($prodiUser)->get(route('unit.submissions.module', [
            'module' => $module,
            'tab' => 'lkps',
        ]));
        $prodiLkpsResponse->assertOk();
        $prodiLkpsResponse->assertSee('0/1', false);
        $prodiLkpsResponse->assertSee('0% terpenuhi');
        $prodiLkpsResponse->assertDontSee('1/6', false);

        $prodiLedResponse = $this->get(route('unit.submissions.module', [
            'module' => $module,
            'tab' => 'led',
        ]));
        $prodiLedResponse->assertOk();
        $prodiLedResponse->assertSee('1/'.$documentTotal, false);

        $pertiLkpsResponse = $this->actingAs($pertiUser)->get(route('perti.prodis.modul', [
            $prodi->id,
            $module->id,
            'tab' => 'lkps',
        ]));
        $pertiLkpsResponse->assertOk();
        $pertiLkpsResponse->assertSee('0/1', false);
        $pertiLkpsResponse->assertSee('(0%)', false);
        $pertiLkpsResponse->assertDontSee('1/6', false);

        $pertiLedResponse = $this->get(route('perti.prodis.modul', [
            $prodi->id,
            $module->id,
            'tab' => 'led',
        ]));
        $pertiLedResponse->assertOk();
        $pertiLedResponse->assertSee('1/'.$documentTotal, false);
    }
}
