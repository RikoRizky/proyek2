<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Perti;
use App\Models\Prodi;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\SupportingDocument;
use App\Models\User;
use App\Services\SupportingDocumentService;
use App\Services\UnifiedSearchService;
use App\Support\UploadProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SupportingDocumentArchiveTest extends TestCase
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

    public function test_prodi_can_store_view_inline_download_update_and_delete_supporting_documents(): void
    {
        Storage::fake('local');
        [, $perti, $prodiUser, $prodi] = $this->createPertiAndProdi('1');

        $response = $this->actingAs($prodiUser)->post(route('unit.archives.store'), [
            'title' => 'Kumpulan Data Mahasiswa Aktif 2025',
            'category' => '__custom__',
            'custom_category' => 'Data Mahasiswa Khusus',
            'academic_year' => 'TS',
            'description' => 'Rekapitulasi mahasiswa aktif semester ganjil dan transkrip.',
            'table_code' => '2.A.1',
            'documents' => [
                UploadedFile::fake()->create('data_mahasiswa.xlsx', 128, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
                UploadedFile::fake()->create('bagan_organisasi.png', 64, 'image/png'),
                UploadedFile::fake()->create('daftar_nilai.docx', 90, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            ],
            'google_drive_links' => [
                ['name' => 'Folder Backup Drive', 'url' => 'drive.google.com/drive/folders/abc'],
            ],
        ]);

        $response->assertRedirect(route('unit.archives.index'));
        $response->assertSessionHasNoErrors();

        $doc = SupportingDocument::query()->first();
        $this->assertNotNull($doc);
        $this->assertSame($perti->id, $doc->perti_id);
        $this->assertSame($prodi->id, $doc->prodi_id);
        $this->assertSame('Data Mahasiswa Khusus', $doc->category);
        $this->assertSame('TS', $doc->academic_year);
        $this->assertSame('2.A.1', $doc->table_code);
        $this->assertCount(3, $doc->files);
        $this->assertSame('https://drive.google.com/drive/folders/abc', $doc->google_drive_links[0]['url']);

        foreach ($doc->files as $fileMeta) {
            Storage::disk('local')->assertExists($fileMeta['file_path']);
        }

        $this->actingAs($prodiUser)->get(route('unit.archives.index'))
            ->assertOk()
            ->assertSee('Kumpulan Data Mahasiswa Aktif 2025')
            ->assertSee('Data Mahasiswa Khusus');

        $this->actingAs($prodiUser)->get(route('unit.archives.view', [$doc, 'file' => 1]))
            ->assertOk()
            ->assertSee('bagan_organisasi.png')
            ->assertSee('archive-viewer-split')
            ->assertSee('archive-image-preview');

        $this->actingAs($prodiUser)->get(route('unit.archives.inline', [$doc, 'file' => 0]))
            ->assertOk();

        $this->actingAs($prodiUser)->get(route('unit.archives.inline', [$doc, 'file' => 1]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($prodiUser)->get(route('unit.archives.download', [$doc, 'file' => 2]))
            ->assertOk()
            ->assertDownload('daftar_nilai.docx');

        // Keep only file index 0 and add 1 new CSV
        $keptPath = $doc->files[0]['file_path'];
        $removedPath1 = $doc->files[1]['file_path'];
        $removedPath2 = $doc->files[2]['file_path'];

        $updateResponse = $this->actingAs($prodiUser)->put(route('unit.archives.update', $doc), [
            'title' => 'Kumpulan Data Mahasiswa & Nilai Revisi',
            'category' => 'Data Nilai & CPL',
            'academic_year' => 'TS-1',
            'keep_files' => [$keptPath],
            'documents' => [
                UploadedFile::fake()->create('nilai_cpl.csv', 40, 'text/csv'),
            ],
            'google_drive_links' => [],
        ]);

        $updateResponse->assertRedirect(route('unit.archives.index'));
        $updateResponse->assertSessionHasNoErrors();

        $doc->refresh();
        $this->assertSame('Kumpulan Data Mahasiswa & Nilai Revisi', $doc->title);
        $this->assertSame('Data Nilai & CPL', $doc->category);
        $this->assertCount(2, $doc->files);
        Storage::disk('local')->assertExists($keptPath);
        Storage::disk('local')->assertMissing($removedPath1);
        Storage::disk('local')->assertMissing($removedPath2);
        Storage::disk('local')->assertExists($doc->files[1]['file_path']);

        $newCsvPath = $doc->files[1]['file_path'];

        $this->actingAs($prodiUser)->delete(route('unit.archives.destroy', $doc))
            ->assertRedirect(route('unit.archives.index'));

        $this->assertDatabaseMissing('supporting_documents', ['id' => $doc->id]);
        Storage::disk('local')->assertMissing($keptPath);
        Storage::disk('local')->assertMissing($newCsvPath);
    }

    public function test_perti_and_prodi_authorization_and_shared_documents(): void
    {
        Storage::fake('local');
        [$pertiUser1, $perti1, $prodiUser1, $prodi1] = $this->createPertiAndProdi('1');
        [$pertiUser2, , $prodiUser2] = $this->createPertiAndProdi('2');

        // Perti 1 uploads PT/UPPS-wide shared document
        $this->actingAs($pertiUser1)->post(route('perti.archives.store'), [
            'title' => 'SK Pendirian Perguruan Tinggi',
            'category' => 'SK & Legalitas Identitas Pengusul',
            'academic_year' => 'Umum',
            'prodi_id' => 'shared',
            'documents' => [
                UploadedFile::fake()->create('sk_pendirian_pt.pdf', 120, 'application/pdf'),
            ],
        ])->assertRedirect(route('perti.archives.index'));

        $sharedDoc = SupportingDocument::query()->firstOrFail();
        $this->assertNull($sharedDoc->prodi_id);

        // Prodi under Perti 1 can view & download shared doc, but cannot edit or delete it
        $this->actingAs($prodiUser1)->get(route('unit.archives.index'))
            ->assertOk()
            ->assertSee('SK Pendirian Perguruan Tinggi');
        $this->actingAs($prodiUser1)->get(route('unit.archives.view', $sharedDoc))
            ->assertOk();
        $this->actingAs($prodiUser1)->get(route('unit.archives.download', $sharedDoc))
            ->assertOk();

        $this->actingAs($prodiUser1)->put(route('unit.archives.update', $sharedDoc), [
            'title' => 'Attempt Hijack',
            'category' => 'Dokumen Lainnya',
            'keep_files' => [$sharedDoc->files[0]['file_path']],
        ])->assertForbidden();

        $this->actingAs($prodiUser1)->delete(route('unit.archives.destroy', $sharedDoc))
            ->assertForbidden();

        // Another Perti or another Prodi outside Perti 1 cannot view or download
        $this->actingAs($pertiUser2)->get(route('perti.archives.view', $sharedDoc))->assertForbidden();
        $this->actingAs($pertiUser2)->get(route('perti.archives.download', $sharedDoc))->assertForbidden();
        $this->actingAs($prodiUser2)->get(route('unit.archives.view', $sharedDoc))->assertForbidden();

        // Prodi 1 uploads its own doc; Perti 1 can view/download/edit it
        $this->actingAs($prodiUser1)->post(route('unit.archives.store'), [
            'title' => 'Data Nilai Semester Prodi 1',
            'category' => 'Data Nilai & CPL',
            'documents' => [
                UploadedFile::fake()->create('nilai_prodi1.pdf', 100, 'application/pdf'),
            ],
        ])->assertRedirect(route('unit.archives.index'));

        $prodiDoc = SupportingDocument::query()->where('prodi_id', $prodi1->id)->firstOrFail();
        $this->actingAs($pertiUser1)->get(route('perti.archives.view', $prodiDoc))
            ->assertOk()
            ->assertSee('archive-pdf-frame')
            ->assertSee(route('perti.archives.inline', [$prodiDoc, 'file' => 0]), false);
        $this->actingAs($pertiUser1)->get(route('perti.archives.inline', [$prodiDoc, 'file' => 0]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($pertiUser1)->get(route('perti.archives.download', $prodiDoc))->assertOk();

        // Perti 1 can update & delete its own shared document
        $this->actingAs($pertiUser1)->put(route('perti.archives.update', $sharedDoc), [
            'title' => 'SK Pendirian PT Diperbarui',
            'category' => 'SK & Legalitas Identitas Pengusul',
            'academic_year' => 'Umum',
            'prodi_id' => 'shared',
            'keep_files' => [$sharedDoc->files[0]['file_path']],
        ])->assertRedirect(route('perti.archives.index'));

        $this->assertDatabaseHas('supporting_documents', [
            'id' => $sharedDoc->id,
            'title' => 'SK Pendirian PT Diperbarui',
        ]);

        $this->actingAs($pertiUser1)->delete(route('perti.archives.destroy', $sharedDoc))
            ->assertRedirect(route('perti.archives.index'));

        $this->assertDatabaseMissing('supporting_documents', ['id' => $sharedDoc->id]);
    }

    public function test_supporting_documents_do_not_distort_mandatory_upload_progress(): void
    {
        Module::query()->delete();
        Storage::fake('local');
        [, , $prodiUser] = $this->createPertiAndProdi('1');

        $module = Module::query()->create(['name' => 'Kriteria 1: Budaya Mutu', 'sort_order' => 1]);
        Requirement::query()->create(['module_id' => $module->id, 'title' => 'LED 1.1', 'sort_order' => 1, 'input_type' => 'document']);
        Requirement::query()->create(['module_id' => $module->id, 'title' => 'Tabel 1.A.1', 'sort_order' => 2, 'input_type' => 'table', 'table_code' => '1.A.1']);

        $this->actingAs($prodiUser)->post(route('unit.archives.store'), [
            'title' => 'Data Mahasiswa Tambahan',
            'category' => 'Dokumen Mahasiswa',
            'documents' => [
                UploadedFile::fake()->create('mhs.xlsx', 50, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            ],
        ])->assertRedirect(route('unit.archives.index'));

        $progress = UploadProgress::forUnit($prodiUser);
        $this->assertSame(2, $progress['total']);
        $this->assertSame(0, $progress['uploaded']);
        $this->assertSame(0, $progress['percent']);
    }

    public function test_starter_package_blocks_archive_file_upload_but_allows_drive_links(): void
    {
        Storage::fake('local');
        [$pertiUser, , $prodiUser] = $this->createPertiAndProdi('1');
        $pertiUser->update(['active_package' => 'Starter']);

        $this->actingAs($prodiUser)->post(route('unit.archives.store'), [
            'title' => 'Data Mahasiswa Starter File',
            'category' => 'Dokumen Mahasiswa',
            'documents' => [
                UploadedFile::fake()->create('mhs.pdf', 50, 'application/pdf'),
            ],
        ])->assertSessionHasErrors('documents');

        $this->assertDatabaseCount('supporting_documents', 0);

        $this->actingAs($prodiUser)->post(route('unit.archives.store'), [
            'title' => 'Data Mahasiswa Starter Drive',
            'category' => 'Dokumen Mahasiswa',
            'google_drive_links' => [
                ['name' => 'Drive Mahasiswa', 'url' => 'https://drive.google.com/file/d/123/view'],
            ],
        ])->assertRedirect(route('unit.archives.index'));

        $this->assertDatabaseCount('supporting_documents', 1);
    }

    public function test_unified_search_for_prodi_and_perti_indexes_archives_and_submission_filenames(): void
    {
        Storage::fake('local');
        [$pertiUser, , $prodiUser, $prodi] = $this->createPertiAndProdi('1');

        $module = Module::query()->create(['name' => 'Kriteria 2: Relevansi Pendidikan', 'sort_order' => 2]);
        $ledReq = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '[PENETAPAN] Kurikulum & Pembelajaran',
            'sort_order' => 1,
            'input_type' => 'document',
        ]);
        Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'Mahasiswa Aktif',
            'sort_order' => 2,
            'input_type' => 'table',
            'table_code' => '2.A.1',
        ]);

        $ledPath = UploadedFile::fake()->create('SK_Kurikulum_Prodi.pdf', 100, 'application/pdf')
            ->store("accreditation/{$prodiUser->id}/{$ledReq->id}", 'local');

        $submission = Submission::query()->create([
            'requirement_id' => $ledReq->id,
            'user_id' => $prodiUser->id,
            'file_path' => $ledPath,
            'original_filename' => 'SK_Kurikulum_Prodi.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 102400,
            'status' => SubmissionStatus::Uploaded,
            'version' => 1,
            'is_latest' => true,
            'files' => [[
                'file_path' => $ledPath,
                'original_filename' => 'SK_Kurikulum_Prodi.pdf',
                'mime_type' => 'application/pdf',
                'file_size' => 102400,
            ]],
        ]);

        $this->actingAs($prodiUser)->post(route('unit.archives.store'), [
            'title' => 'Kumpulan Data Mahasiswa & Nilai',
            'category' => 'Dokumen Mahasiswa',
            'academic_year' => 'TS',
            'documents' => [
                UploadedFile::fake()->create('rekap_mahasiswa_ts.xlsx', 120, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
                UploadedFile::fake()->create('rekap_nilai_cpl.csv', 45, 'text/csv'),
            ],
        ])->assertRedirect(route('unit.archives.index'));

        $archive = SupportingDocument::query()->firstOrFail();

        $prodiSearchResponse = $this->actingAs($prodiUser)->get(route('unit.search'))
            ->assertOk();

        $prodiItems = $prodiSearchResponse->viewData('items');
        $prodiArchiveItem = $prodiItems->firstWhere('unique_key', 'arc-'.$archive->id);
        $prodiLedItem = $prodiItems->firstWhere('unique_key', 'req-'.$ledReq->id.'-u');

        $this->assertNotNull($prodiArchiveItem);
        $this->assertCount(2, $prodiArchiveItem['files']);
        $this->assertSame('rekap_mahasiswa_ts.xlsx', $prodiArchiveItem['files'][0]['filename']);
        $this->assertSame('rekap_nilai_cpl.csv', $prodiArchiveItem['files'][1]['filename']);
        $this->assertSame(route('unit.archives.view', [$archive, 'file' => 0]), $prodiArchiveItem['files'][0]['view_url']);
        $this->assertSame(route('unit.archives.download', [$archive, 'file' => 0]), $prodiArchiveItem['files'][0]['download_url']);

        $this->assertNotNull($prodiLedItem);
        $this->assertStringContainsString('sk_kurikulum_prodi.pdf', $prodiLedItem['search_text']);
        $this->assertSame(route('unit.submissions.view', [$submission, 'file' => 0]), $prodiLedItem['files'][0]['view_url']);
        $this->assertSame(route('unit.submissions.download', [$submission, 'file' => 0]), $prodiLedItem['files'][0]['download_url']);

        $pertiSearchResponse = $this->actingAs($pertiUser)->get(route('perti.search', ['prodi_id' => $prodi->id]))
            ->assertOk();

        $pertiItems = $pertiSearchResponse->viewData('items');
        $pertiArchiveItem = $pertiItems->firstWhere('unique_key', 'arc-'.$archive->id);
        $pertiLedItem = $pertiItems->firstWhere('unique_key', 'req-'.$ledReq->id.'-'.$prodi->id);

        $this->assertNotNull($pertiArchiveItem);
        $this->assertSame(route('perti.archives.view', [$archive, 'file' => 0]), $pertiArchiveItem['files'][0]['view_url']);
        $this->assertSame(route('perti.archives.download', [$archive, 'file' => 0]), $pertiArchiveItem['files'][0]['download_url']);
        $this->assertNotNull($pertiLedItem);
        $this->assertSame('SK_Kurikulum_Prodi.pdf', $pertiLedItem['files'][0]['filename']);
    }

    public function test_supporting_document_service_handles_legacy_files_links_and_perti_linkage(): void
    {
        Storage::fake('local');
        [$pertiUser, , , $prodi] = $this->createPertiAndProdi('service');
        $service = new SupportingDocumentService;

        $legacySubmission = new Submission([
            'file_path' => 'legacy/arsip.pdf',
            'original_filename' => 'arsip.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
        ]);
        $this->assertSame('legacy/arsip.pdf', $service->extractStoredFiles($legacySubmission)[0]['file_path']);

        $links = $service->sanitizeDriveLinks([
            'abaikan',
            ['url' => '   '],
            ['url' => 'drive.google.com/folder/abc'],
            ['url' => ' https://drive.google.com/file/xyz ', 'name' => ' Folder Utama '],
        ]);
        $this->assertSame([
            ['name' => 'Tautan Dokumen #1', 'url' => 'https://drive.google.com/folder/abc'],
            ['name' => 'Folder Utama', 'url' => 'https://drive.google.com/file/xyz'],
        ], $links);

        $module = Module::query()->create(['name' => 'Kriteria 3', 'sort_order' => 3]);
        $requirement = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'Tabel Penelitian',
            'input_type' => 'table',
            'table_code' => '3.A.1',
            'sort_order' => 1,
        ]);

        $document = $service->storeForUser($pertiUser, [
            'title' => 'Arsip Penelitian',
            'category' => '',
            'custom_category' => ' Arsip Khusus ',
            'academic_year' => 'TS',
            'description' => 'Bukti penelitian.',
            'prodi_id' => (string) $prodi->id,
            'requirement_id' => $requirement->id,
            'google_drive_links' => [['url' => 'drive.google.com/penelitian']],
        ]);

        $this->assertSame($prodi->id, $document->prodi_id);
        $this->assertSame('Arsip Khusus', $document->category);
        $this->assertSame('3.A.1', $document->table_code);

        $documentWithIgnoredFile = $service->storeForUser($pertiUser, [
            'title' => 'Arsip dengan input yang diabaikan',
            'google_drive_links' => [['url' => 'drive.google.com/ignored-file']],
        ], ['bukan-file']);
        $this->assertSame([], $documentWithIgnoredFile->files);

        $related = $service->getRelatedArchivesForRequirements($pertiUser, [$requirement], routePrefix: 'perti');
        $this->assertCount(1, $related['by_requirement'][$requirement->id]);
        $this->assertCount(1, $related['by_table_code']['3.A.1']);
        $this->assertSame([], $service->getRelatedArchivesForRequirements($pertiUser, [])['by_requirement']);
        $tableOnly = $service->getRelatedArchivesForRequirements(
            $pertiUser,
            [(object) ['id' => 0, 'table_code' => '3.A.1']],
            routePrefix: 'perti'
        );
        $this->assertCount(1, $tableOnly['by_table_code']['3.A.1']);

        try {
            $service->updateForUser($document, $pertiUser, [
                'title' => 'Arsip kosong',
                'category' => 'Arsip Khusus',
            ]);
            $this->fail('An updated archive must keep a file or a link.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('documents', $exception->errors());
        }

        try {
            $service->storeForUser($pertiUser, [
                'title' => 'Arsip Prodi tidak valid',
                'prodi_id' => '999999',
                'google_drive_links' => [['url' => 'drive.google.com/invalid-prodi']],
            ]);
            $this->fail("A Perti user cannot assign an archive to another institution's Prodi.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('prodi_id', $exception->errors());
        }

        try {
            $service->sanitizeDriveLinks([['url' => 'http://[invalid']]);
            $this->fail('Invalid Google Drive URLs must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('google_drive_links', $exception->errors());
        }

        try {
            $service->storeForUser($pertiUser, [
                'title' => 'Arsip tanpa tautan',
                'google_drive_links' => [],
            ]);
            $this->fail('An archive must include a file or a link.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('documents', $exception->errors());
        }

        $pertiUser->update(['active_package' => 'Pro']);
        $fakePartial = UploadedFile::fake()->create('partial.pdf', 10, 'application/pdf');
        $partialUpload = new UploadedFile(
            $fakePartial->getPathname(),
            'partial.pdf',
            'application/pdf',
            UPLOAD_ERR_PARTIAL,
            false
        );

        try {
            $service->storeForUser($pertiUser, [
                'title' => 'Arsip terunggah sebagian',
                'google_drive_links' => [],
            ], [$partialUpload]);
            $this->fail('Partial uploads must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('documents', $exception->errors());
        }

        try {
            $service->storeForUser($pertiUser, [
                'title' => 'Arsip dengan format tidak didukung',
                'google_drive_links' => [],
            ], [UploadedFile::fake()->create('program.exe', 10, 'application/octet-stream')]);
            $this->fail('Unsupported archive formats must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('documents', $exception->errors());
        }

        $orphanPerti = User::factory()->make(['role' => UserRole::Perti]);
        $orphanArchives = $service->getRelatedArchivesForRequirements(
            $orphanPerti,
            [(object) ['id' => 1, 'table_code' => '3.A.1']]
        );
        $this->assertSame([], $orphanArchives['by_requirement']);
    }

    public function test_supporting_document_service_rejects_archive_access_for_other_roles(): void
    {
        $service = new SupportingDocumentService;
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->expectException(HttpException::class);
        $service->visibleQueryFor($admin);
    }

    public function test_unified_search_handles_archive_criterion_fallback_and_empty_perti_selection(): void
    {
        [, $perti, $prodiUser, $prodi] = $this->createPertiAndProdi('search-fallback');
        $document = SupportingDocument::query()->create([
            'perti_id' => $perti->id,
            'prodi_id' => $prodi->id,
            'uploaded_by' => $prodiUser->id,
            'category' => 'Penelitian',
            'title' => 'Arsip Penelitian Kriteria 3',
            'table_code' => '3.C.1',
            'files' => [],
            'google_drive_links' => [],
        ]);

        $prodiResult = app(UnifiedSearchService::class)->buildForProdi($prodiUser);
        $archiveItem = $prodiResult['items']->firstWhere('unique_key', 'arc-'.$document->id);
        $this->assertSame(3, $archiveItem['module_order']);

        $emptyPerti = User::factory()->create(['role' => UserRole::Perti]);
        $pertiResult = app(UnifiedSearchService::class)->buildForPerti($emptyPerti, 'not-a-prodi');
        $this->assertSame('all', $pertiResult['selectedProdiId']);
        $this->assertCount(0, $pertiResult['prodis']);
    }

    public function test_unified_search_maps_lkps_review_statuses_for_prodi_and_perti(): void
    {
        [$pertiUser, , $prodiUser, $prodi] = $this->createPertiAndProdi('search-status');
        $module = Module::query()->create(['name' => 'Kriteria 3', 'sort_order' => 3]);
        $statuses = [
            ['approved', 'Sesuai'],
            ['revision', 'Perlu Revisi'],
            ['submitted', 'Menunggu Validasi'],
            ['draft', 'Draft Tersimpan'],
            ['unknown-status', 'Menunggu Validasi'],
        ];
        $requirementIds = [];

        foreach ($statuses as $index => [$status, $label]) {
            $tableCode = '3.C.'.($index + 1);
            $requirement = Requirement::query()->create([
                'module_id' => $module->id,
                'title' => 'Tabel '.$tableCode,
                'input_type' => 'table',
                'table_code' => $tableCode,
                'sort_order' => $index + 1,
            ]);
            $requirementIds[$index] = $requirement->id;

            LkpsSubmission::query()->create([
                'user_id' => $prodiUser->id,
                'requirement_id' => $requirement->id,
                'table_code' => $tableCode,
                'table_name' => $requirement->title,
                'table_rows' => [['cells' => ['Data']]],
                'status' => $status,
                'validation_notes' => 'Catatan '.$index,
            ]);
        }

        $service = app(UnifiedSearchService::class);
        $prodiItems = $service->buildForProdi($prodiUser)['items'];
        $pertiItems = $service->buildForPerti($pertiUser, (string) $prodi->id)['items'];

        foreach ($statuses as $index => [, $expectedLabel]) {
            $key = 'req-'.$requirementIds[$index].'-u';
            $prodiItem = $prodiItems->firstWhere('unique_key', $key);
            $this->assertSame($expectedLabel, $prodiItem['status_label']);
            $this->assertStringContainsString('catatan '.$index, $prodiItem['search_text']);

            $pertiKey = 'req-'.$requirementIds[$index].'-'.$prodi->id;
            $pertiItem = $pertiItems->firstWhere('unique_key', $pertiKey);
            $this->assertSame($expectedLabel, $pertiItem['status_label']);
            $this->assertNotNull($pertiItem['export_url']);
        }
    }
}
