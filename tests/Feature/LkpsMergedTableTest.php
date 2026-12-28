<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\User;
use App\Services\LkpsExcelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LkpsMergedTableTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Requirement $requirement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => UserRole::Prodi,
        ]);

        $module = Module::create([
            'name' => 'Kriteria 1: Budaya Mutu',
            'sort_order' => 1,
        ]);

        $this->requirement = Requirement::create([
            'module_id' => $module->id,
            'title' => 'Tabel 1.A.5: Kualifikasi Tenaga Kependidikan',
            'input_type' => 'table',
            'table_code' => '1.A.5',
            'sort_order' => 10,
        ]);
    }

    public function test_lkps_service_parses_table_1a5_with_merged_headers_and_totals(): void
    {
        $filePath = storage_path('app/LKPS_LAM_INFOKOM_Status_Unggul_S1Tr.xlsx');
        if (!file_exists($filePath)) {
            $this->markTestSkipped('Sample file not found in storage/app.');
        }

        $service = new LkpsExcelService();
        $file = new UploadedFile($filePath, 'LKPS_LAM_INFOKOM_Status_Unggul_S1Tr.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $parsed = $service->parseSheet($file, '1.A.5');

        $this->assertIsArray($parsed);
        $this->assertArrayHasKey('dynamic_headers', $parsed);
        $this->assertArrayHasKey('table_rows', $parsed);
        $this->assertArrayHasKey('summary_data', $parsed);

        // 11 leaf headers
        $this->assertCount(11, $parsed['dynamic_headers']);
        $this->assertContains('Jenis Tenaga Kependidikan', $parsed['dynamic_headers']);
        $this->assertContains('S3', $parsed['dynamic_headers']);
        $this->assertContains('SMA/SMK/MA', $parsed['dynamic_headers']);
        $this->assertContains('Unit Kerja', $parsed['dynamic_headers']);

        // 4 rows of data (Pustakawan, Laboran/Teknisi, Administrasi, Lainnya)
        $this->assertCount(4, $parsed['table_rows']);
        $this->assertStringContainsString('Pustakawan', (string)$parsed['table_rows'][0]['cells'][1]);

        // Multi-level header structure
        $this->assertArrayHasKey('header_structure', $parsed['summary_data']);
        $this->assertCount(2, $parsed['summary_data']['header_structure']);
        $row1 = $parsed['summary_data']['header_structure'][0];
        $mergedGroup = null;
        foreach ($row1 as $col) {
            if (isset($col['label']) && str_contains($col['label'], 'Jumlah Tenaga Kependidikan')) {
                $mergedGroup = $col;
                break;
            }
        }
        $this->assertNotNull($mergedGroup, 'Should find merged header column in row 1');
        $this->assertEquals(8, $mergedGroup['colspan']);

        // Check total configuration & note
        $this->assertTrue($parsed['summary_data']['has_total']);
        $this->assertNotEmpty($parsed['summary_data']['note']);
        $this->assertStringContainsString('Pustakawan', $parsed['summary_data']['note']);
    }

    public function test_prodi_can_save_table_with_merged_header_structure(): void
    {
        $headers = ['No', 'Jenis Tenaga Kependidikan', 'S3', 'S2', 'S1', 'D4', 'D3', 'D2', 'D1', 'SMA/SMK/MA', 'Unit Kerja'];
        $rows = [
            [
                'cells' => ['1', 'Pustakawan *)', '0', '1', '2', '0', '0', '0', '0', '0', 'Perpustakaan'],
                'No' => '1',
                'Jenis Tenaga Kependidikan' => 'Pustakawan *)',
            ],
            [
                'cells' => ['2', 'Laboran/Teknisi', '0', '0', '3', '2', '1', '0', '0', '0', 'Lab Komputer'],
                'No' => '2',
                'Jenis Tenaga Kependidikan' => 'Laboran/Teknisi',
            ],
        ];
        $headerStructure = [
            [
                ['label' => 'No', 'rowspan' => 2, 'colspan' => 1],
                ['label' => 'Jenis Tenaga Kependidikan', 'rowspan' => 2, 'colspan' => 1],
                ['label' => 'Jumlah Tenaga Kependidikan dengan Pendidikan Terakhir', 'rowspan' => 1, 'colspan' => 8],
                ['label' => 'Unit Kerja', 'rowspan' => 2, 'colspan' => 1],
            ],
            [
                ['label' => 'S3'], ['label' => 'S2'], ['label' => 'S1'], ['label' => 'D4'],
                ['label' => 'D3'], ['label' => 'D2'], ['label' => 'D1'], ['label' => 'SMA/SMK/MA'],
            ]
        ];

        $response = $this->actingAs($this->user)->postJson(route('unit.lkps.save', '1.A.5'), [
            'table_code' => '1.A.5',
            'dynamic_headers' => $headers,
            'rows' => $rows,
            'header_structure' => $headerStructure,
            'has_total' => true,
            'total_label_col' => 1,
            'sum_cols' => [2, 3, 4, 5, 6, 7, 8, 9],
            'note' => 'Catatan staf kependidikan',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $submission = LkpsSubmission::where('user_id', $this->user->id)
            ->where('table_code', '1.A.5')
            ->first();

        $this->assertNotNull($submission);
        $this->assertIsArray($submission->summary_data);
        $this->assertArrayHasKey('header_structure', $submission->summary_data);
        $this->assertEquals(8, $submission->summary_data['header_structure'][0][2]['colspan']);
        $this->assertTrue($submission->summary_data['has_total']);
        $this->assertEquals('Catatan staf kependidikan', $submission->summary_data['note']);
    }

    public function test_viewer_displays_merged_headers_and_total_row(): void
    {
        $headers = ['No', 'Jenis Tenaga Kependidikan', 'S3', 'S2', 'S1', 'D4', 'D3', 'D2', 'D1', 'SMA/SMK/MA', 'Unit Kerja'];
        $rows = [
            [
                'cells' => ['1', 'Pustakawan *)', '0', '1', '2', '0', '0', '0', '0', '0', 'Perpustakaan'],
                'No' => '1',
                'Jenis Tenaga Kependidikan' => 'Pustakawan *)',
            ],
        ];
        $headerStructure = [
            [
                ['label' => 'No', 'rowspan' => 2, 'colspan' => 1],
                ['label' => 'Jenis Tenaga Kependidikan', 'rowspan' => 2, 'colspan' => 1],
                ['label' => 'Jumlah Tenaga Kependidikan dengan Pendidikan Terakhir', 'rowspan' => 1, 'colspan' => 8],
                ['label' => 'Unit Kerja', 'rowspan' => 2, 'colspan' => 1],
            ],
            [
                ['label' => 'S3'], ['label' => 'S2'], ['label' => 'S1'], ['label' => 'D4'],
                ['label' => 'D3'], ['label' => 'D2'], ['label' => 'D1'], ['label' => 'SMA/SMK/MA'],
            ]
        ];

        LkpsSubmission::create([
            'user_id' => $this->user->id,
            'table_code' => '1.A.5',
            'status' => 'submitted',
            'dynamic_headers' => $headers,
            'table_rows' => $rows,
            'summary_data' => [
                'header_structure' => $headerStructure,
                'has_total' => true,
                'total_label_col' => 1,
                'sum_cols' => [2, 3, 4, 5, 6, 7, 8, 9],
                'note' => 'Catatan verifikasi staf',
            ],
        ]);

        $response = $this->actingAs($this->user)->get(route('unit.lkps.viewer', '1.A.5'));

        $response->assertOk();
        $response->assertSee('Jumlah Tenaga Kependidikan dengan Pendidikan Terakhir');
        $response->assertSee('colspan="8"', false);
        $response->assertSee('Pustakawan *)');
        $response->assertSee('Total');
        $response->assertSee('Catatan verifikasi staf');
    }

    public function test_export_to_excel_includes_merged_cells_matching_template(): void
    {
        $headers = ['No', 'Jenis Tenaga Kependidikan', 'S3', 'S2', 'S1', 'D4', 'D3', 'D2', 'D1', 'SMA/SMK/MA', 'Unit Kerja'];
        $rows = [
            [
                'cells' => ['1', 'Pustakawan *)', '0', '1', '2', '0', '0', '0', '0', '0', 'Perpustakaan'],
            ],
            [
                'cells' => ['2', 'Laboran/Teknisi', '0', '0', '3', '2', '1', '0', '0', '0', 'Lab Komputer'],
            ],
        ];
        $headerStructure = [
            [
                ['label' => 'No', 'rowspan' => 2, 'colspan' => 1],
                ['label' => 'Jenis Tenaga Kependidikan', 'rowspan' => 2, 'colspan' => 1],
                ['label' => 'Jumlah Tenaga Kependidikan dengan Pendidikan Terakhir', 'rowspan' => 1, 'colspan' => 8],
                ['label' => 'Unit Kerja', 'rowspan' => 2, 'colspan' => 1],
            ],
            [
                ['label' => 'S3'], ['label' => 'S2'], ['label' => 'S1'], ['label' => 'D4'],
                ['label' => 'D3'], ['label' => 'D2'], ['label' => 'D1'], ['label' => 'SMA/SMK/MA'],
            ]
        ];

        LkpsSubmission::create([
            'user_id' => $this->user->id,
            'table_code' => '1.A.5',
            'status' => 'submitted',
            'dynamic_headers' => $headers,
            'table_rows' => $rows,
            'summary_data' => [
                'header_structure' => $headerStructure,
                'has_total' => true,
                'total_label_col' => 1,
                'sum_cols' => [2, 3, 4, 5, 6, 7, 8, 9],
                'note' => 'Catatan staf perpustakaan',
            ],
        ]);

        $response = $this->actingAs($this->user)->get(route('unit.lkps.export', '1.A.5'));

        $response->assertOk();
        $this->assertEquals('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('content-type'));

        // Save content to temp file and inspect with PhpSpreadsheet
        $tempPath = tempnam(sys_get_temp_dir(), 'lkps_test_') . '.xlsx';
        file_put_contents($tempPath, $response->streamedContent());

        $spreadsheet = IOFactory::load($tempPath);
        $sheet = $spreadsheet->getActiveSheet();
        $mergedCells = $sheet->getMergeCells();

        // Must have merged cells (e.g. C2:J2 or C3:J3, A2:A3, etc.)
        $this->assertNotEmpty($mergedCells);

        // Find the C2:J2 or C3:J3 merge range
        $hasEducationMergedHeader = false;
        foreach (array_keys($mergedCells) as $range) {
            if (preg_match('/C\d+:J\d+/', $range)) {
                $hasEducationMergedHeader = true;
                break;
            }
        }
        $this->assertTrue($hasEducationMergedHeader, 'Expected C...:J... merge range for header in exported Excel');

        @unlink($tempPath);
    }

    public function test_prodi_can_save_and_export_table_with_multi_row_and_multi_column_merges(): void
    {
        $headers = ['No', 'Unit Kerja', 'S3', 'S2', 'S1'];
        $rows = [
            ['cells' => ['1', 'Fakultas Terapan', '1', '2', '3']],
            ['cells' => ['2', 'Fakultas Terapan', '0', '1', '4']],
            ['cells' => ['3', 'Fakultas Terapan', '2', '0', '1']],
            ['cells' => ['4', 'Fakultas Rekayasa', '1', '1', '2']],
        ];
        $headerStructure = [
            [
                ['label' => 'No', 'rowspan' => 2, 'colspan' => 1],
                ['label' => 'Unit Kerja', 'rowspan' => 2, 'colspan' => 1],
                ['label' => 'Pendidikan Terakhir', 'rowspan' => 1, 'colspan' => 3],
            ],
            [
                ['label' => 'S3'], ['label' => 'S2'], ['label' => 'S1'],
            ]
        ];
        $rowMerges = [
            [
                'colIdx' => 1,
                'colName' => 'Unit Kerja',
                'startRow' => 0,
                'endRow' => 2,
                'rowspan' => 3,
                'value' => 'Fakultas Terapan'
            ]
        ];

        // 1. Test Saving
        $response = $this->actingAs($this->user)->postJson(route('unit.lkps.save', '1.A.5'), [
            'table_code' => '1.A.5',
            'dynamic_headers' => $headers,
            'rows' => $rows,
            'header_structure' => $headerStructure,
            'row_merges' => $rowMerges,
            'has_total' => true,
            'total_label_col' => 1,
            'sum_cols' => [2, 3, 4],
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $submission = LkpsSubmission::where('user_id', $this->user->id)->where('table_code', '1.A.5')->first();
        $this->assertNotNull($submission);
        $this->assertArrayHasKey('row_merges', $submission->summary_data);
        $this->assertEquals(3, $submission->summary_data['row_merges'][0]['rowspan']);

        // 2. Test Export to Excel
        $exportResponse = $this->actingAs($this->user)->get(route('unit.lkps.export', '1.A.5'));
        $exportResponse->assertOk();

        $tempPath = tempnam(sys_get_temp_dir(), 'lkps_row_merge_') . '.xlsx';
        file_put_contents($tempPath, $exportResponse->streamedContent());

        $spreadsheet = IOFactory::load($tempPath);
        $sheet = $spreadsheet->getActiveSheet();
        $mergedCells = $sheet->getMergeCells();

        // Must find vertical row merge on column B (B4:B6)
        $hasRowMerge = false;
        foreach (array_keys($mergedCells) as $range) {
            if (preg_match('/B4:B6/', $range)) {
                $hasRowMerge = true;
                break;
            }
        }
        $this->assertTrue($hasRowMerge, 'Expected B4:B6 vertical row merge in exported Excel');

        @unlink($tempPath);
    }

    public function test_excel_import_excludes_yellow_cell_styles_by_default_and_includes_when_requested(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('2.A.2');
        $sheet->fromArray([
            ['Tabel 2.A.2 Keragaman Asal Mahasiswa'],
            ['Asal Mahasiswa', 'Jumlah Mahasiswa Baru', '', '', ''],
            ['', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            ['Kota/Kab sama dengan PS', '45', '52', '58', 'https://drive.google.com/a'],
        ], null, 'A1');
        $sheet->mergeCells('A1:E1');
        $sheet->mergeCells('A2:A3');
        $sheet->mergeCells('B2:E2');
        $sheet->getStyle('B4:E4')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFFF00');

        $tempPath = tempnam(sys_get_temp_dir(), 'lkps_styles_') . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($tempPath);

        $uploadedDefault = new UploadedFile($tempPath, '2a2.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($this->user)->post(route('unit.lkps.import', '2.A.2'), [
            'excel_file' => $uploadedDefault,
        ])->assertRedirect();

        $submissionDefault = LkpsSubmission::where('user_id', $this->user->id)->where('table_code', '2.A.2')->firstOrFail();
        $this->assertSame([], $submissionDefault->summary_data['cell_styles'] ?? null);
        $this->assertSame([], $submissionDefault->summary_data['header_styles'] ?? null);

        $uploadedWithStyles = new UploadedFile($tempPath, '2a2_styled.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->actingAs($this->user)->post(route('unit.lkps.import', '2.A.2'), [
            'excel_file' => $uploadedWithStyles,
            'include_styles' => '1',
        ])->assertRedirect();

        $submissionStyled = LkpsSubmission::where('user_id', $this->user->id)->where('table_code', '2.A.2')->firstOrFail();
        $this->assertNotEmpty($submissionStyled->summary_data['cell_styles'] ?? []);

        @unlink($tempPath);
    }

    public function test_table_3a3_matches_official_three_tier_structure_and_dtpr_counts(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('3.A.3');
        $sheet->fromArray([
            ['Tabel 3.A.3 Pengembangan DTPR di Bidang Penelitian'],
            ['Tahun Akademik', '', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            ['Jumlah Dosen DTPR', '', '10', '12', '14', ''],
            ['Jenis Pengembangan DTPR', 'Nama DTPR', 'Jumlah', '', '', ''],
            ['Tugas Belajar S3', 'Dr. Budi', '1', '1', '1', 'https://drive.google.com/3a3'],
            ['Keterangan: Pengisian data tidak berulang, jika dosen dikirim tugas belajar di tahun TS-3, maka tidak lagi dihitung di TS-2.'],
        ], null, 'A1');

        $tempPath = tempnam(sys_get_temp_dir(), 'lkps_3a3_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);
        $uploaded = new UploadedFile($tempPath, '3a3.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->user)->post(route('unit.lkps.import', '3.A.3'), [
            'excel_file' => $uploaded,
        ])->assertRedirect();

        $submission = LkpsSubmission::where('user_id', $this->user->id)->where('table_code', '3.A.3')->firstOrFail();
        $this->assertSame(['10', '12', '14'], $submission->summary_data['dtpr_counts'] ?? null);
        $this->assertCount(3, $submission->summary_data['header_structure'] ?? []);
        $this->assertSame('Tahun Akademik', $submission->summary_data['header_structure'][0][0]['label'] ?? null);
        $this->assertSame('Jumlah Dosen DTPR', $submission->summary_data['header_structure'][1][0]['label'] ?? null);

        $viewerResponse = $this->actingAs($this->user)->get(route('unit.lkps.viewer', '3.A.3'));
        $viewerResponse->assertOk();
        $viewerResponse->assertSee('Tahun Akademik');
        $viewerResponse->assertSee('Jumlah Dosen DTPR');
        $viewerResponse->assertSee('Jenis Pengembangan DTPR');

        @unlink($tempPath);
    }

    public function test_table_3c2_counts_checkmarks_in_preview_and_excel_export(): void
    {
        $headers = ['No', 'Nama DTPR', 'Judul Publikasi', 'Jenis Publikasi', 'TS-2', 'TS-1', 'TS', 'Link Bukti'];
        $rows = [
            ['cells' => ['1', 'Dr. Budi', 'Publikasi A', 'S2', '', '√', '√', 'https://drive.google.com/1']],
            ['cells' => ['2', 'Ir. Siti', 'Publikasi B', 'IB', '√', '', '√', 'https://drive.google.com/2']],
        ];

        $this->actingAs($this->user)->postJson(route('unit.lkps.save', '3.C.2'), [
            'table_code' => '3.C.2',
            'dynamic_headers' => $headers,
            'rows' => $rows,
            'has_total' => true,
            'total_label' => 'Jumlah Publikasi',
            'total_label_col' => 1,
            'sum_cols' => [4, 5, 6],
        ])->assertOk();

        $viewerResponse = $this->actingAs($this->user)->get(route('unit.lkps.viewer', '3.C.2'));
        $viewerResponse->assertOk();
        $viewerResponse->assertSee('Jumlah Publikasi');
        $viewerResponse->assertSee('>2<', false);

        $exportResponse = $this->actingAs($this->user)->get(route('unit.lkps.export', '3.C.2'));
        $exportResponse->assertOk();

        $tempPath = tempnam(sys_get_temp_dir(), 'lkps_3c2_') . '.xlsx';
        file_put_contents($tempPath, $exportResponse->streamedContent());
        $spreadsheet = IOFactory::load($tempPath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();
        $foundFormula = false;
        for ($r = 1; $r <= $highestRow; $r++) {
            $val = (string) $sheet->getCell('G' . $r)->getValue();
            if (str_contains($val, 'COUNTIF')) {
                $foundFormula = true;
                break;
            }
        }
        $this->assertTrue($foundFormula, 'Expected COUNTIF formula for checkmark column G in exported Excel');

        @unlink($tempPath);
    }

    public function test_table_4c2_can_be_imported_with_one_tier_header_and_jumlah_judul_pkm(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('4.C.2');
        $sheet->fromArray([
            ['Tabel 4.C.2 Diseminasi Hasil PkM'],
            ['No', 'Nama DTPR (Ketua)', 'Judul', 'Diseminasi Hasil PkM (L/N/I)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            ['1', 'Dr. Budi', 'Pelatihan IoT', 'N', '√', '', '√', 'https://drive.google.com/4c2'],
            ['Jumlah Judul PkM', '', '1', '', '', '', '', ''],
        ], null, 'A1');

        $tempPath = tempnam(sys_get_temp_dir(), 'lkps_4c2_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);
        $uploaded = new UploadedFile($tempPath, '4c2.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->user)->post(route('unit.lkps.import', '4.C.2'), [
            'excel_file' => $uploaded,
        ])->assertRedirect();

        $submission = LkpsSubmission::where('user_id', $this->user->id)->where('table_code', '4.C.2')->firstOrFail();
        $this->assertCount(1, $submission->table_rows);
        $this->assertNull($submission->summary_data['header_structure'] ?? null);
        $this->assertSame('Jumlah Diseminasi Hasil PkM', $submission->summary_data['total_label'] ?? null);

        @unlink($tempPath);
    }

    public function test_table_6_imports_visi_misi_when_blank_row_precedes_headers(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('6');
        $sheet->fromArray([
            ['Tabel 6. Kesesuaian Visi, Misi'],
            ['', '', ''],
            ['Visi PT', 'Visi UPPS', 'Visi Keilmuan PS'],
            ['Visi PT Dummy', 'Visi UPPS Dummy', 'Visi PS Dummy'],
            ['Misi PT', 'Misi UPPS', ''],
            ['Misi PT Dummy', 'Misi UPPS Dummy', 'Misi PS Dummy'],
        ], null, 'A1');

        $tempPath = tempnam(sys_get_temp_dir(), 'lkps_t6_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);
        $uploaded = new UploadedFile($tempPath, 't6.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($this->user)->post(route('unit.lkps.import', '6'), [
            'excel_file' => $uploaded,
        ])->assertRedirect();

        $submission = LkpsSubmission::where('user_id', $this->user->id)->where('table_code', '6')->firstOrFail();
        $cells = $submission->table_rows[0]['cells'] ?? [];
        $this->assertSame('Visi PT Dummy', $cells[0] ?? null);
        $this->assertSame('Visi UPPS Dummy', $cells[1] ?? null);
        $this->assertSame('Visi PS Dummy', $cells[2] ?? null);
        $this->assertSame('Misi PT Dummy', $cells[3] ?? null);
        $this->assertSame('Misi UPPS Dummy', $cells[4] ?? null);
        $this->assertSame('Misi PS Dummy', $cells[5] ?? null);

        @unlink($tempPath);
    }

    public function test_prodi_can_bulk_import_multiple_lkps_sheets_from_one_workbook(): void
    {
        $module = \App\Models\Module::create([
            'name' => 'Test Bulk LKPS',
            'description' => 'Test module',
            'sort_order' => 1,
        ]);
        \App\Models\Requirement::create([
            'module_id' => $module->id,
            'title' => 'Tabel 4.C.2: Diseminasi Hasil PkM',
            'table_code' => '4.C.2',
            'input_type' => 'table',
            'sort_order' => 1,
        ]);
        \App\Models\Requirement::create([
            'module_id' => $module->id,
            'title' => 'Tabel 6: Kesesuaian Visi, Misi',
            'table_code' => '6',
            'input_type' => 'table',
            'sort_order' => 2,
        ]);

        $this->actingAs($this->user)
            ->get(route('unit.lkps.bulk_import'))
            ->assertOk()
            ->assertSee('Import Massal Workbook LKPS');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh4c2 = $spreadsheet->getActiveSheet();
        $sh4c2->setTitle('4.C.2');
        $sh4c2->fromArray([
            ['Tabel 4.C.2 Diseminasi Hasil PkM'],
            ['No', 'Nama DTPR (Ketua)', 'Judul', 'Diseminasi Hasil PkM (L/N/I)', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            ['1', 'Dr. Budi', 'Pelatihan Web', 'N', '√', '', '√', 'https://drive.google.com/4c2'],
        ], null, 'A1');

        $sh6 = $spreadsheet->createSheet();
        $sh6->setTitle('6');
        $sh6->fromArray([
            ['Tabel 6. Kesesuaian Visi, Misi'],
            ['', '', ''],
            ['Visi PT', 'Visi UPPS', 'Visi Keilmuan PS'],
            ['Visi PT A', 'Visi UPPS B', 'Visi PS C'],
            ['Misi PT', 'Misi UPPS', ''],
            ['Misi PT A', 'Misi UPPS B', 'Misi PS C'],
        ], null, 'A1');

        $shExtra = $spreadsheet->createSheet();
        $shExtra->setTitle('Sheet1');
        $shExtra->fromArray([['Catatan Umum']], null, 'A1');

        $tempPath = tempnam(sys_get_temp_dir(), 'lkps_bulk_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);
        $uploaded = new UploadedFile($tempPath, 'bulk.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->actingAs($this->user)->postJson(route('unit.lkps.bulk_import.store'), [
            'excel_file' => $uploaded,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'report' => [
                'total_tables' => 2,
                'total_rows' => 2,
                'unmatched_sheets' => ['Sheet1'],
            ],
        ]);

        $this->assertDatabaseHas('lkps_submissions', [
            'user_id' => $this->user->id,
            'table_code' => '4.C.2',
        ]);
        $this->assertDatabaseHas('lkps_submissions', [
            'user_id' => $this->user->id,
            'table_code' => '6',
        ]);

        @unlink($tempPath);
    }
}
