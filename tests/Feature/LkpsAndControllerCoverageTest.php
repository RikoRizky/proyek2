<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Perti;
use App\Models\Prodi;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use App\Services\LkpsExcelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class LkpsAndControllerCoverageTest extends TestCase
{
    use RefreshDatabase;

    private function makeXlsxFile(callable $builder, string $prefix = 'cov_'): string
    {
        $spreadsheet = new Spreadsheet();
        $builder($spreadsheet);
        $path = tempnam(sys_get_temp_dir(), $prefix) . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    public function test_admin_cannot_delete_last_admin_and_invalid_reset_token_redirects(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('delete');

        // Log out admin so guest middleware allows NewPasswordController::create invalid-token branch
        $this->post('/logout');

        $user = User::factory()->create([
            'role' => UserRole::Prodi,
            'email_verified_at' => now(),
        ]);

        $this->get('/reset-password/non-existent-token?email=' . urlencode($user->email))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');
    }

    public function test_admin_report_pdf_covers_uploaded_led_lkps_and_revision_submission_branches(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'email_verified_at' => now()]);
        $pertiUser = User::factory()->create(['role' => UserRole::Perti, 'email_verified_at' => now()]);
        $perti = Perti::create([
            'user_id' => $pertiUser->id,
            'name' => 'Universitas Coverage',
            'jenjang' => 'S1',
            'package' => 'Pro',
            'prodi_quota' => 5,
            'subscription_status' => 'active',
        ]);

        $prodiUser = User::factory()->create(['role' => UserRole::Prodi, 'email_verified_at' => now()]);
        Prodi::create([
            'user_id' => $prodiUser->id,
            'perti_id' => $perti->id,
            'name' => 'Prodi Coverage',
        ]);

        $mod = Module::create(['name' => 'Modul Coverage', 'description' => 'Desc', 'sort_order' => 1]);
        $reqLedUploaded = Requirement::create([
            'module_id' => $mod->id,
            'title' => 'LED Uploaded',
            'input_type' => 'file',
            'sort_order' => 1,
        ]);
        $reqLedRevision = Requirement::create([
            'module_id' => $mod->id,
            'title' => 'LED Revision',
            'input_type' => 'file',
            'sort_order' => 2,
        ]);
        $reqLkpsUploaded = Requirement::create([
            'module_id' => $mod->id,
            'title' => 'LKPS Uploaded',
            'table_code' => '1.A.1',
            'input_type' => 'table',
            'sort_order' => 3,
        ]);

        Submission::create([
            'user_id' => $prodiUser->id,
            'requirement_id' => $reqLedUploaded->id,
            'status' => 'uploaded',
            'version' => 1,
            'files_json' => [['original_name' => 'a.pdf', 'path' => 'submissions/a.pdf', 'size' => 100]],
        ]);
        Submission::create([
            'user_id' => $prodiUser->id,
            'requirement_id' => $reqLedRevision->id,
            'status' => 'revision',
            'version' => 2,
            'validation_notes' => 'Perbaiki berkas.',
            'files_json' => [['original_name' => 'b.pdf', 'path' => 'submissions/b.pdf', 'size' => 200]],
        ]);
        LkpsSubmission::create([
            'user_id' => $prodiUser->id,
            'requirement_id' => $reqLkpsUploaded->id,
            'table_code' => '1.A.1',
            'table_name' => 'Tabel 1.A.1',
            'dynamic_headers' => ['Unit Kerja'],
            'table_rows' => [['cells' => ['UPPS']]],
            'summary_data' => [],
            'status' => 'uploaded',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.pdf', ['perti_id' => $pertiUser->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Also cover ReportController cross-type fallback branches (L251-252, L279-280, L290, L318-319)
        $crossMod = Module::create(['name' => 'Cross Mod', 'description' => 'Desc', 'order' => 98]);
        $ledReqCross = Requirement::create([
            'module_id' => $crossMod->id,
            'title' => 'LED with LKPS only',
            'description' => 'Desc',
            'input_type' => 'file',
            'sort_order' => 1,
        ]);
        $tableReqCross = Requirement::create([
            'module_id' => $crossMod->id,
            'title' => 'Table with Doc only',
            'description' => 'Desc',
            'input_type' => 'table',
            'table_code' => '1.A.1',
            'sort_order' => 2,
        ]);
        $lkpsCross = LkpsSubmission::create([
            'user_id' => $prodiUser->id,
            'requirement_id' => $ledReqCross->id,
            'table_code' => '9.9.9',
            'table_name' => 'Pimpinan',
            'dynamic_headers' => ['Unit'],
            'table_rows' => [['cells' => ['Rektorat']]],
            'summary_data' => ['total' => 1],
            'status' => 'approved',
            'validated_at' => now(),
        ]);

        Submission::create([
            'user_id' => $prodiUser->id,
            'requirement_id' => $tableReqCross->id,
            'file_path' => 'submissions/a.pdf',
            'original_filename' => 'a.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'files' => [
                ['file_path' => 'submissions/a.pdf', 'original_filename' => 'a.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100],
                ['file_path' => 'submissions/b.pdf', 'original_filename' => 'b.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100],
            ],
            'status' => \App\Enums\SubmissionStatus::Approved,
            'version' => 1,
            'is_latest' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.pdf', ['perti_id' => $pertiUser->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Cover UserController::destroy last-admin guard when invoked with non-self caller
        $this->actingAs($pertiUser);
        $respLastAdmin = app(\App\Http\Controllers\Admin\UserController::class)->destroy($admin);
        $this->assertTrue($respLastAdmin->isRedirect());

        // Cover LkpsController::bulkImport non-JSON response when 0 sheets match (L376)
        $noMatchPath = $this->makeXlsxFile(function (Spreadsheet $sp) {
            $sh = $sp->getActiveSheet();
            $sh->setTitle('SheetAcak');
            $sh->fromArray([['Kolom'], ['Isi']], null, 'A1');
        }, 'nomatch_');
        $noMatchUpload = new UploadedFile($noMatchPath, 'nomatch.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($prodiUser)
            ->post(route('unit.lkps.bulk_import.store'), ['excel_file' => $noMatchUpload])
            ->assertRedirect()
            ->assertSessionHas('status');
        @unlink($noMatchPath);
    }

    public function test_lkps_controller_covers_version_preserve_bulk_import_form_and_corrupt_file_errors(): void
    {
        $pertiUser = User::factory()->create(['role' => UserRole::Perti, 'email_verified_at' => now()]);
        $perti = Perti::create([
            'user_id' => $pertiUser->id,
            'name' => 'Univ LKPS',
            'jenjang' => 'S1',
            'package' => 'Pro',
            'prodi_quota' => 5,
            'subscription_status' => 'active',
        ]);
        $prodiUser = User::factory()->create(['role' => UserRole::Prodi, 'email_verified_at' => now()]);
        Prodi::create([
            'user_id' => $prodiUser->id,
            'perti_id' => $perti->id,
            'name' => 'Prodi LKPS',
        ]);

        // Existing submission with version 3 so single-table import preserves version
        LkpsSubmission::create([
            'user_id' => $prodiUser->id,
            'table_code' => '6',
            'table_name' => 'Tabel 6',
            'dynamic_headers' => ['Visi PT', 'Visi UPPS', 'Visi Keilmuan PS', 'Misi PT', 'Misi UPPS'],
            'table_rows' => [['cells' => ['A', 'B', 'C', 'D', 'E']]],
            'summary_data' => ['version' => 3],
            'status' => 'submitted',
        ]);

        $path6 = $this->makeXlsxFile(function (Spreadsheet $sp) {
            $sh = $sp->getActiveSheet();
            $sh->setTitle('6');
            $sh->fromArray([
                ['Tabel 6'],
                ['Visi PT', 'Visi UPPS', 'Visi Keilmuan PS'],
                ['V1', 'V2', 'V3'],
                ['Misi PT', 'Misi UPPS', ''],
                ['M1', 'M2', ''],
            ], null, 'A1');
        }, 't6_ver_');

        $up6 = new UploadedFile($path6, 't6.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($prodiUser)->post(route('unit.lkps.import', '6'), ['excel_file' => $up6])->assertRedirect();
        $sub6 = LkpsSubmission::where('user_id', $prodiUser->id)->where('table_code', '6')->firstOrFail();
        $this->assertSame(3, $sub6->summary_data['version']);

        // Bulk import when NO requirements exist (falls back to getAllTableSchemas) via non-JSON form POST
        $upBulk = new UploadedFile($path6, 'bulk6.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($prodiUser)
            ->post(route('unit.lkps.bulk_import.store'), ['excel_file' => $upBulk])
            ->assertRedirect()
            ->assertSessionHas('bulk_import_report');

        // Bulk import page with 2 different modules so module sort_order comparison is exercised
        $m1 = Module::create(['name' => 'Mod A', 'description' => 'A', 'sort_order' => 1]);
        $m2 = Module::create(['name' => 'Mod B', 'description' => 'B', 'sort_order' => 2]);
        Requirement::create(['module_id' => $m2->id, 'title' => 'T6', 'table_code' => '6', 'input_type' => 'table', 'sort_order' => 1]);
        Requirement::create(['module_id' => $m1->id, 'title' => 'T1A1', 'table_code' => '1.A.1', 'input_type' => 'table', 'sort_order' => 1]);
        $this->actingAs($prodiUser)->get(route('unit.lkps.bulk_import'))->assertOk();

        @unlink($path6);
    }

    public function test_lkps_bulk_import_handles_unreadable_workbook_exception(): void
    {
        $pertiUser = User::factory()->create(['role' => UserRole::Perti, 'email_verified_at' => now()]);
        $perti = Perti::create([
            'user_id' => $pertiUser->id,
            'name' => 'Univ Err',
            'jenjang' => 'S1',
            'package' => 'Pro',
            'prodi_quota' => 5,
            'subscription_status' => 'active',
        ]);
        $prodiUser = User::factory()->create(['role' => UserRole::Prodi, 'email_verified_at' => now()]);
        Prodi::create(['user_id' => $prodiUser->id, 'perti_id' => $perti->id, 'name' => 'Prodi Err']);

        $this->mock(LkpsExcelService::class, function ($mock) {
            $mock->shouldReceive('parseWorkbook')->andThrow(new \RuntimeException('Workbook rusak'));
        });

        $path = $this->makeXlsxFile(function (Spreadsheet $sp) {
            $sp->getActiveSheet()->setTitle('6')->setCellValue('A1', 'X');
        }, 'err_wb_');

        $badUp1 = new UploadedFile($path, 'bad.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($prodiUser)
            ->postJson(route('unit.lkps.bulk_import.store'), ['excel_file' => $badUp1])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $badUp2 = new UploadedFile($path, 'bad2.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($prodiUser)
            ->post(route('unit.lkps.bulk_import.store'), ['excel_file' => $badUp2])
            ->assertRedirect()
            ->assertSessionHasErrors('excel_file');

        @unlink($path);
    }

    public function test_lkps_excel_service_covers_remaining_parser_and_workbook_branches(): void
    {
        $service = new LkpsExcelService();

        // 1. Workbook with trimmed case-insensitive sheet, short numeric 'Tabel 6', 2B1/2B2/2B3/1A5/1B/2A1/2B5/3A1/3A3/5.2 edge cases
        $path = $this->makeXlsxFile(function (Spreadsheet $sp) {
            // Sheet 1: ' 1.a.4 ' (leading/trailing space so getSheetByName misses and foreach strcasecmp hits L732)
            $sh1a4 = $sp->getActiveSheet();
            $sh1a4->setTitle(' 1.a.4 ');
            $sh1a4->fromArray([
                ['Tabel 1.A.4 EWMP'],
                ['No', 'Nama DTPR', 'PS Sendiri', 'PS Lain', 'Total'],
                ['1', 'Dr. A', '6', '2', '8'],
                ['2', ''],
            ], null, 'A1');

            // Sheet 2: 'Tabel 6' (short numeric code regex match)
            $sh6 = $sp->createSheet();
            $sh6->setTitle('Tabel 6');
            $sh6->fromArray([
                ['Visi PT', 'Visi UPPS', 'Visi Keilmuan PS'],
                ['VPT', 'VUPPS', 'VPS'],
                ['Misi PT', 'Misi UPPS', ''],
                ['MPT', 'MUPPS', ''],
            ], null, 'A1');

            // Sheet 3: '2.B.1' with multi-line notes
            $sh2b1 = $sp->createSheet();
            $sh2b1->setTitle('2.B.1');
            $sh2b1->fromArray([
                ['Tabel 2.B.1'],
                ['No', 'MK', 'SKS', 'Sem', 'PL1'],
                ['1', 'Algoritma', '3', '1', '√'],
                ['Keterangan: Baris catatan 1'],
                ['Lanjutan catatan 2'],
            ], null, 'A1');

            // Sheet 4: '2.B.2' with empty row, bullet note_start without prefix, and note continuation
            $sh2b2 = $sp->createSheet();
            $sh2b2->setTitle('2.B.2');
            $sh2b2->fromArray([
                ['Tabel 2.B.2'],
                ['CPL', 'PL1'],
                ['', ''],
                ['CPL 01', '√'],
                ['● Catatan penting tanpa awalan'],
                ['Lanjutan catatan 2B2'],
            ], null, 'A1');

            // Sheet 5: '2.B.3' without CPL+CPMK header & note_start at row 4 (hits L1012)
            $sh2b3 = $sp->createSheet();
            $sh2b3->setTitle('2.B.3');
            $sh2b3->fromArray([
                ['Tabel 2.B.3'],
                ['Kolom A', 'Kolom B'],
                ['', ''],
                ['Keterangan: selesai'],
            ], null, 'A1');

            // Sheet 6: '1.A.5' WITHOUT merged cells and with Rata-rata on row 8 (hits L1245-1246)
            $sh1a5 = $sp->createSheet();
            $sh1a5->setTitle('1.A.5');
            $sh1a5->fromArray([
                ['Tabel 1.A.5'],
                ['No', 'Nama DTPR'],
                ['', ''],
                ['1', 'Nama DTPR'],
                ['2', 'Staff Lab', '1', '0', '0', '0', '0', '0', '0', '0', 'Lab'],
                ['3', 'Staff Admin', '1', '0', '0', '0', '0', '0', '0', '0', 'Admin'],
                ['4', 'Staff IT', '1', '0', '0', '0', '0', '0', '0', '0', 'IT'],
                ['', 'Rata-rata', '1', '0', '0', '0', '0', '0', '0', '0', ''],
            ], null, 'A1');

            // Sheet 7: '1.B' with 8 headers, empty row, and data row (hits L1328 & L1334-1345)
            $sh1b = $sp->createSheet();
            $sh1b->setTitle('1.B');
            $sh1b->fromArray([
                ['Tabel 1.B'],
                ['Unit', 'Nama', 'C', 'D', 'E', 'F', 'G', 'H'],
                ['', ''],
                ['Lab TI', 'Ketua Lab', '1', '2', '3', '4', '5', '6'],
            ], null, 'A1');

            // Sheet 8: '2.A.1' where flex returns empty table_rows so fallback L1383+ runs
            $sh2a1 = $sp->createSheet();
            $sh2a1->setTitle('2.A.1');
            $sh2a1->fromArray([
                ['Tabel 2.A.1'],
                [''],
                [''],
                [''],
                [''],
                ['Rata-rata'],
                ['', 'no ts'],
                ['Keterangan: cat 2A1'],
                ['lanjutan cat'],
            ], null, 'A1');

            // Sheet 9: '2.B.5' WITHOUT merged cells + empty ts + Rata-rata row
            $sh2b5 = $sp->createSheet();
            $sh2b5->setTitle('2.B.5');
            $sh2b5->fromArray([
                ['1'], ['2'], ['3'], ['4'],
                ['', ''],
                ['TS-2', '10', '8', '6', '2', '0', 'https://drive.google.com/2b5'],
                ['Rata-rata', '10', '8', '6', '2', '0', ''],
            ], null, 'A1');

            // Sheet 10: '3.A.1' with completely empty row (hits L1592), empty col A + non-empty col B (hits L1614) & bullet note_start
            $sh3a1 = $sp->createSheet();
            $sh3a1->setTitle('3.A.1');
            $sh3a1->fromArray([
                ['Tabel 3.A.1'],
                ['Nama Prasarana', 'Daya Tampung'],
                ['', ''],
                ['', '30'],
                ['Lab Riset', '30'],
                ['● Prasarana riset'],
            ], null, 'A1');

            // Sheet 11: '3.A.3' with empty row & only Keterangan (hits L1745 & default_rows L1752)
            $sh3a3 = $sp->createSheet();
            $sh3a3->setTitle('3.A.3');
            $sh3a3->fromArray([
                ['Tabel 3.A.3'],
                ['Tahun Akademik', '', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
                ['Jumlah Dosen DTPR', '', '10', '10', '10', ''],
                ['Jenis Pengembangan DTPR', 'Nama DTPR', 'Jumlah', '', '', ''],
                ['', '', '', '', '', ''],
                ['Keterangan: Catatan 3A3'],
            ], null, 'A1');

            // Sheet 12: '5.2' with header row on row 3, empty row, '...', duplicate header, and Keterangan + continuation
            $sh52 = $sp->createSheet();
            $sh52->setTitle('5.2');
            $sh52->fromArray([
                ['Tabel 5.2 Sarpras'],
                ['', ''],
                ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m2)', 'Milik', 'Lisensi', 'Perangkat', 'Link'],
                ['', ''],
                ['...'],
                ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m2)', 'Milik', 'Lisensi', 'Perangkat', 'Link'],
                ['Lab AI', '40', '80', 'M', 'L', 'PC', 'https://drive.google.com/52'],
                ['Keterangan: Info sarpras 5.2'],
                ['Lanjutan info 5.2'],
            ], null, 'A1');

            // Sheet 13: '2.A.3' with 2-tier header where columns have NO horizontal merge
            $sh2a3 = $sp->createSheet();
            $sh2a3->setTitle('2.A.3');
            $sh2a3->fromArray([
                ['Tabel 2.A.3'],
                ['Kondisi', 'Tahun'],
                ['Kondisi', 'TS'],
                ['Lulus', '50'],
            ], null, 'A1');
            $sh2a3->mergeCells('A1:B1');
            $sh2a3->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFFFFFF');
            $sh2a3->getStyle('A2')->getFont()->getColor()->setARGB('FF000000');
        }, 'cov_wb_');

        $uploaded = new UploadedFile($path, 'cov.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        // parseWorkbook across all target codes
        $wb = $service->parseWorkbook($uploaded, ['1.A.4', '6', '2.B.1', '2.B.2', '2.B.3', '1.A.5', '1.B', '2.A.1', '2.B.5', '3.A.1', '3.A.3', '5.2', '2.A.3'], true);
        $this->assertCount(13, $wb['imported']);

        // Also verify parseSheet directly for 1.a.4 (case-insensitive) & Tabel 6
        $p1a4 = $service->parseSheet($uploaded, '1.A.4');
        $this->assertNotEmpty($p1a4['table_rows']);
        $p6 = $service->parseSheet($uploaded, '6');
        $this->assertSame('VPT', $p6['table_rows'][0]['cells'][0]);

        @unlink($path);

        // 2. Additional flexible parser: 3-tier & 2-tier mixed merges, 1-tier header color, '...' row, and exportToExcel edge cases
        $path2 = $this->makeXlsxFile(function (Spreadsheet $sp) {
            // Sheet A: '2.A.1' with 3-tier header (A2:A4 merged so headerEndRow=4, F unmerged, mid==bot, mid!=bot)
            $sh3tier = $sp->getActiveSheet();
            $sh3tier->setTitle('2.A.1');
            $sh3tier->fromArray([
                ['Tabel 2.A.1'],
                ['No', 'Grup Utama', '', '', '', 'Akhir'],
                ['', 'Sub Grup', '', 'MidSama', 'MidBeda', 'Akhir'],
                ['', 'Leaf 1', 'Leaf 2', '', 'Leaf Beda', 'Akhir'],
                ['1', 'A', 'B', 'C', 'D', 'E'],
            ], null, 'A1');
            $sh3tier->mergeCells('A2:A4');
            $sh3tier->mergeCells('B2:E2');
            $sh3tier->mergeCells('B3:C3');
            $sh3tier->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDBEAFE');

            // Sheet B: '2.B.3' with CPL+CPMK header and 0 data rows (hits break at L1002)
            $sh2b3Empty = $sp->createSheet();
            $sh2b3Empty->setTitle('2.B.3');
            $sh2b3Empty->fromArray([
                ['Tabel 2.B.3'],
                ['CPL', 'CPMK'],
            ], null, 'A1');
        }, 'cov_wb2_');

        $uploaded2 = new UploadedFile($path2, 'cov2.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $p2a1Flex = $service->parseSheet($uploaded2, '2.A.1');
        $this->assertNotEmpty($p2a1Flex['summary_data']['header_structure']);
        $p2b3Empty = $service->parseSheet($uploaded2, '2.B.3');
        $this->assertSame([], $p2b3Empty['table_rows']);
        @unlink($path2);

        // 2b. '2.A.1' with 2-tier unmerged subheader (hits L2158, L2384-2405, L2490)
        $path2b = $this->makeXlsxFile(function (Spreadsheet $sp) {
            $sh2tier = $sp->getActiveSheet();
            $sh2tier->setTitle('2.A.1');
            $sh2tier->fromArray([
                ['Tabel 2.A.1'],
                ['Tahun', 'Reguler', 'RPL'],
                ['', 'Daya', 'Pendaftar'],
                ['...'],
                ['TS', '10', '20'],
                ['Jumlah', '10', '20'],
                ['Persentase', '100%', '100%'],
            ], null, 'A1');

            // Second sheet: horizontal merges in row 3 extending minColIdx (L2187) and maxColIdx (L2190)
            $shExt = $sp->createSheet();
            $shExt->setTitle('2.A.2');
            $shExt->fromArray([
                ['Tabel 2.A.2'],
                ['', 'Col B', 'Col C', 'Col D'],
                ['', '', '', ''],
                ['1', '2', '3', '4', '5'],
            ], null, 'A1');
            $shExt->mergeCells('D2:D3');
            $shExt->mergeCells('A3:B3');
            $shExt->mergeCells('D3:E3');
        }, 'cov_wb2b_');
        $uploaded2b = new UploadedFile($path2b, 'cov2b.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $p2a1_2tier = $service->parseSheet($uploaded2b, '2.A.1');
        $this->assertNotEmpty($p2a1_2tier['table_rows']);
        $p2a2Ext = $service->parseSheet($uploaded2b, '2.A.2');
        $this->assertNotEmpty($p2a2Ext['table_rows']);
        @unlink($path2b);

        // 2c. '2.A.1' 1-tier header with color (hits L2554) and 3-tier with empty tier2 (hits L2348-2349)
        $path2c = $this->makeXlsxFile(function (Spreadsheet $sp) {
            $sh1tier = $sp->getActiveSheet();
            $sh1tier->setTitle('2.A.1');
            $sh1tier->fromArray([
                ['Tabel 2.A.1'],
                ['Tahun', 'Nilai'],
                ['TS', '100'],
            ], null, 'A1');
            $sh1tier->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFFEF08A');

            $sh3tNoTier2 = $sp->createSheet();
            $sh3tNoTier2->setTitle('2.A.2');
            $sh3tNoTier2->fromArray([
                ['Tabel 2.A.2'],
                ['No', 'Grup', ''],
                ['', 'Sub A', 'Sub B'],
                ['', '', ''],
                ['1', '10', '20'],
            ], null, 'A1');
            $sh3tNoTier2->mergeCells('A2:A4');
            $sh3tNoTier2->mergeCells('B2:C2');
        }, 'cov_wb2c_');
        $uploaded2c = new UploadedFile($path2c, 'cov2c.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->assertNotEmpty($service->parseSheet($uploaded2c, '2.A.1')['table_rows']);
        $this->assertNotEmpty($service->parseSheet($uploaded2c, '2.A.2')['table_rows']);
        @unlink($path2c);

        // Direct private method coverage for defensive guards in parseWorksheetFlexibly & extractCellColorStyle
        $flexMethod = new \ReflectionMethod($service, 'parseWorksheetFlexibly');
        $this->assertSame([], $flexMethod->invoke($service, [], '2.A.1', null)['table_rows']);
        $this->assertSame([], $flexMethod->invoke($service, [1 => ['A' => null]], '2.A.1', null)['table_rows']);

        $styleMethod = new \ReflectionMethod($service, 'extractCellColorStyle');
        $this->assertNull($styleMethod->invoke($service, null, 'A1'));
        $throwingSheet = $this->createMock(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::class);
        $throwingSheet->method('getStyle')->willThrowException(new \RuntimeException('Invalid coord'));
        $this->assertNull($styleMethod->invoke($service, $throwingSheet, 'INVALID'));

        // 3. '2.A.1' with bullet note_start for L1403-1404, '5.2' with bullet note_start for L1994-1995, & exportToExcel with non-array tierCells (L2841)
        $path3 = $this->makeXlsxFile(function (Spreadsheet $sp) {
            $sh = $sp->getActiveSheet();
            $sh->setTitle('2.A.1');
            $sh->fromArray([
                ['Tabel 2.A.1'],
                [''], [''], [''],
                ['● Catatan bullet 2A1'],
            ], null, 'A1');

            $sh52b = $sp->createSheet();
            $sh52b->setTitle('5.2');
            $sh52b->fromArray([
                ['Tabel 5.2 Sarpras'],
                ['Nama Prasarana', 'Daya Tampung'],
                ['', ''],
                ['● Catatan bullet 52'],
            ], null, 'A1');
        }, 'cov_wb3_');
        $uploaded3 = new UploadedFile($path3, 'cov3.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $p2a1Bullet = $service->parseSheet($uploaded3, '2.A.1');
        $this->assertStringContainsString('Catatan bullet 2A1', $p2a1Bullet['summary_data']['note'] ?? '');
        $p52Bullet = $service->parseSheet($uploaded3, '5.2');
        $this->assertStringContainsString('Catatan bullet 52', $p52Bullet['summary_data']['note'] ?? '');
        @unlink($path3);

        $exported = $service->exportToExcel(
            '2.A.1',
            'Data Mahasiswa',
            ['A'],
            [['cells' => ['1']]],
            ['header_structure' => ['invalid_tier', [['label' => 'A', 'colIdx' => 0]]]]
        );
        $this->assertSame(200, $exported->getStatusCode());
    }

    public function test_parse_workbook_captures_per_sheet_exceptions(): void
    {
        $service = new class extends LkpsExcelService {
            protected function parseWorksheetByCode(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, string $tableCode, bool $includeStyles = true): array
            {
                throw new \RuntimeException('Simulated sheet error');
            }
        };

        $path = $this->makeXlsxFile(function (Spreadsheet $sp) {
            $sh = $sp->getActiveSheet();
            $sh->setTitle('1.A.1');
            $sh->fromArray([['Unit', 'Ketua', '2024', 'S3', 'Lektor', 'Tugas']], null, 'A1');
        }, 'cov_err_');

        $up = new UploadedFile($path, 'err.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $res = $service->parseWorkbook($up, ['1.A.1']);
        $this->assertCount(1, $res['failed']);
        $this->assertSame('Simulated sheet error', $res['failed'][0]['error']);

        @unlink($path);
    }
}
