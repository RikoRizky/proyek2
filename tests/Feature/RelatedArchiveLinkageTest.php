<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\SupportingDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RelatedArchiveLinkageTest extends TestCase
{
    use RefreshDatabase;

    private function createPertiAndProdi(string $suffix = '1'): array
    {
        $pertiUser = User::factory()->create([
            'name' => "Universitas Uji {$suffix}",
            'role' => UserRole::Perti,
        ]);
        $perti = $pertiUser->pertiProfile()->firstOrFail();

        $prodiUser = User::factory()->create([
            'name' => "Prodi Teknik Informatika {$suffix}",
            'role' => UserRole::Prodi,
        ]);
        $prodi = $prodiUser->prodiProfile()->firstOrFail();
        $prodi->update(['perti_id' => $perti->id]);

        return [$pertiUser, $perti->fresh(), $prodiUser, $prodi->fresh()];
    }

    public function test_related_archive_appears_in_module_view_when_linked_to_requirement(): void
    {
        Storage::fake('local');
        [$pertiUser, $perti, $prodiUser, $prodi] = $this->createPertiAndProdi('1');

        $module = Module::query()->create([
            'name' => 'Kriteria 1: Budaya Mutu',
            'sort_order' => 1,
        ]);

        $req = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.1 [PENETAPAN] Sistem Tata Kelola & Fungsi SPMI',
            'input_type' => 'document',
            'sort_order' => 1,
        ]);

        // Belum ada arsip yang dikaitkan (tidak boleh ada badge/tombol Arsip Terkait)
        $resWithoutArchive = $this->actingAs($prodiUser)->get(route('unit.submissions.module', $module));
        $resWithoutArchive->assertOk();
        $resWithoutArchive->assertDontSee('Arsip Terkait (');

        // Buat arsip yang dikaitkan ke requirement 1.1
        $file = UploadedFile::fake()->create('sk_spmi.pdf', 100, 'application/pdf');
        $storedPath = $file->store('supporting_docs', 'local');

        SupportingDocument::query()->create([
            'perti_id' => $perti->id,
            'prodi_id' => $prodi->id,
            'uploaded_by' => $prodiUser->id,
            'category' => 'SK & Legalitas Identitas Pengusul',
            'title' => 'SK SPMI dan Manual Mutu UPPS',
            'academic_year' => 'TS',
            'description' => 'Bukti kebijakan penetapan SPMI.',
            'requirement_id' => $req->id,
            'table_code' => null,
            'files' => [
                [
                    'file_path' => $storedPath,
                    'original_filename' => 'sk_spmi.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 102400,
                ],
            ],
            'google_drive_links' => [
                ['name' => 'Folder SK Rektor', 'url' => 'https://drive.google.com/test'],
            ],
        ]);

        // Akses modul sebagai prodi
        $resWithArchive = $this->actingAs($prodiUser)->get(route('unit.submissions.module', $module));
        $resWithArchive->assertOk();
        $resWithArchive->assertSee('Arsip Terkait (1)');
        $resWithArchive->assertSee('SK SPMI dan Manual Mutu UPPS');

        // Akses modul sebagai perti yang me-review prodi tersebut
        $resPerti = $this->actingAs($pertiUser)->get(route('perti.prodis.modul', [$prodi->id, $module->id]));
        $resPerti->assertOk();
        $resPerti->assertSee('Arsip Terkait (1)');
        $resPerti->assertSee('SK SPMI dan Manual Mutu UPPS');
    }

    public function test_related_archive_appears_in_lkps_table_when_linked_by_table_code(): void
    {
        Storage::fake('local');
        [$pertiUser, $perti, $prodiUser, $prodi] = $this->createPertiAndProdi('2');

        $module = Module::query()->create([
            'name' => 'Kriteria 2: Tata Pamong',
            'sort_order' => 2,
        ]);

        Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'Data Kerjasama Tridharma',
            'input_type' => 'table',
            'table_code' => '1.A.1',
            'sort_order' => 1,
        ]);

        // Buat arsip yang dikaitkan ke tabel 1.A.1
        SupportingDocument::query()->create([
            'perti_id' => $perti->id,
            'prodi_id' => $prodi->id,
            'uploaded_by' => $prodiUser->id,
            'category' => 'Dokumen Lainnya',
            'title' => 'MoU Kerjasama Industri',
            'academic_year' => 'TS',
            'requirement_id' => null,
            'table_code' => '1.A.1',
            'files' => [],
            'google_drive_links' => [
                ['name' => 'Tautan MoU', 'url' => 'https://drive.google.com/mou'],
            ],
        ]);

        $res = $this->actingAs($prodiUser)->get(route('unit.submissions.module', [$module, 'tab' => 'lkps']));
        $res->assertOk();
        $res->assertSee('Arsip Terkait (1)');
        $res->assertSee('MoU Kerjasama Industri');
    }

    public function test_submission_viewer_shows_related_archives(): void
    {
        Storage::fake('local');
        [$pertiUser, $perti, $prodiUser, $prodi] = $this->createPertiAndProdi('3');

        $module = Module::query()->create([
            'name' => 'Kriteria 1',
            'sort_order' => 1,
        ]);

        $req = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.2 [PELAKSANAAN] SPMI',
            'input_type' => 'document',
            'sort_order' => 1,
        ]);

        $submission = Submission::query()->create([
            'requirement_id' => $req->id,
            'user_id' => $prodiUser->id,
            'file_path' => 'accreditation/test.pdf',
            'original_filename' => 'test.pdf',
            'status' => SubmissionStatus::Uploaded,
            'version' => 1,
            'is_latest' => true,
        ]);

        // Buat arsip terkait
        SupportingDocument::query()->create([
            'perti_id' => $perti->id,
            'prodi_id' => $prodi->id,
            'uploaded_by' => $prodiUser->id,
            'category' => 'Dokumen Lainnya',
            'title' => 'Laporan Audit Mutu Internal',
            'academic_year' => 'TS',
            'requirement_id' => $req->id,
            'table_code' => null,
            'files' => [],
            'google_drive_links' => [],
        ]);

        // Viewer Prodi
        $resProdi = $this->actingAs($prodiUser)->get(route('unit.submissions.view', $submission));
        $resProdi->assertOk();
        $resProdi->assertSee('Arsip Terkait (1)');
        $resProdi->assertSee('Laporan Audit Mutu Internal');

        // Viewer Perti
        $resPerti = $this->actingAs($pertiUser)->get(route('perti.submissions.view', $submission));
        $resPerti->assertOk();
        $resPerti->assertSee('Arsip Terkait (1)');
        $resPerti->assertSee('Laporan Audit Mutu Internal');
    }
}
