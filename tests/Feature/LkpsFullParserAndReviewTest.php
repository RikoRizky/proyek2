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
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class LkpsFullParserAndReviewTest extends TestCase
{
    use RefreshDatabase;

    private function createMultiSheetWorkbook(): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        $sheetsData = [
            '1.A.1 - Pimpinan' => [
                1 => ['A' => 'Tabel 1.A.1'],
                4 => ['A' => 'UPPS Teknik', 'B' => 'Dr. Andi', 'C' => '2024-2028', 'D' => 'S3', 'E' => 'Lektor Kepala', 'F' => 'Memimpin UPPS'],
                5 => ['A' => 'Keterangan: termasuk UPM'],
            ],
            '1.A.2' => [
                1 => ['A' => 'Sumber Pendanaan', 'B' => 'TS-2', 'C' => 'TS-1', 'D' => 'TS', 'E' => 'Link Bukti'],
                2 => ['A' => 'SPP Mahasiswa', 'B' => '100', 'C' => '120', 'D' => '150', 'E' => 'https://drive.google.com'],
            ],
            '1.A.4' => [
                4 => ['A' => '1', 'B' => 'Dr. Budi', 'C' => '6', 'D' => '3', 'E' => '0', 'F' => '2', 'G' => '1', 'H' => '0', 'I' => '0', 'J' => '12'],
                5 => ['A' => 'Jumlah', 'B' => 'Total'],
            ],
            '1.A.5' => [
                4 => ['A' => '1.', 'B' => 'Pustakawan *)', 'C' => '0', 'D' => '1', 'E' => '2'],
                8 => ['A' => '5.', 'B' => 'Pranata Komputer', 'C' => '0', 'D' => '0', 'E' => '1'],
                9 => ['A' => '*) Keterangan pustakawan khusus'],
            ],
            '1.B' => [
                5 => ['A' => 'LPM Kampus', 'B' => 'SK-01/2025', 'C' => '10 Jan 2025', 'D' => '3', 'E' => '2', 'F' => 'Auditor Mutu', 'G' => 'https://bukti', 'H' => 'Aktif'],
                6 => ['A' => '...'],
            ],
            '2.A.1' => [
                5 => ['A' => 'TS-2', 'B' => '100', 'C' => '250', 'D' => '10', 'E' => '2', 'F' => '90', 'I' => '5', 'L' => '280', 'O' => '12'],
                6 => ['A' => 'Jumlah'],
            ],
            '2.B.1' => [
                4 => ['E' => 'PL 1', 'F' => 'PL 2', 'G' => '...'],
                5 => ['A' => '1', 'B' => 'Algoritma Pemrograman', 'C' => '3', 'D' => '1', 'E' => 'v', 'F' => ''],
                6 => ['A' => '...'],
            ],
            '2.B.2' => [
                3 => ['B' => 'PL 1', 'C' => 'PL 2'],
                4 => ['A' => 'CPL-01', 'B' => 'v', 'C' => ''],
                5 => ['A' => 'CPL n'],
            ],
            '2.B.3' => [
                4 => ['A' => 'CPL-01', 'B' => 'CPMK-01', 'C' => 'MK1', 'D' => 'MK2'],
                5 => ['A' => '', 'B' => 'CPMK-02', 'E' => 'MK3'],
                6 => ['A' => '...'],
            ],
            '2.B.5' => [
                5 => ['A' => 'TS-2', 'B' => '80', 'C' => '75', 'D' => '5', 'E' => '70', 'F' => '10', 'G' => '45', 'H' => '20'],
                6 => ['A' => 'Jumlah'],
            ],
            '2.B.6' => [
                4 => ['A' => '1', 'B' => 'Etika', 'C' => '85', 'D' => '15', 'E' => '0', 'F' => '0', 'G' => 'Pertahankan'],
            ],
            '3.A.1' => [
                3 => ['A' => 'Lab AI', 'B' => '40', 'C' => '80', 'D' => 'M', 'E' => 'L', 'F' => 'PC GPU', 'H' => 'https://bukti'],
                4 => ['A' => 'Keterangan: M = Milik'],
            ],
            '3.A.2' => [
                5 => ['A' => '1', 'B' => 'Dr. Citra', 'C' => 'Riset NLP', 'D' => '2', 'E' => 'Hibah Dikti', 'F' => 'Unggulan', 'G' => '2025', 'H' => '50', 'I' => '100', 'J' => '0', 'K' => 'https://bukti'],
                6 => ['A' => '...'],
            ],
            '4.A.2' => [
                5 => ['A' => '1', 'B' => 'Dr. Dedi', 'C' => 'PkM Desa Digital', 'D' => '3', 'E' => 'Mandiri', 'F' => 'Lokal', 'G' => '2025', 'H' => '10', 'I' => '20', 'J' => '0', 'K' => 'https://bukti'],
            ],
            '3.C.1' => [
                4 => ['A' => '1', 'B' => 'Kerjasama Riset IoT', 'C' => 'PT Telkom', 'D' => 'Nasional', 'E' => '2', 'F' => '25', 'G' => '50', 'H' => '0', 'I' => 'https://mou'],
                5 => ['A' => 'Jumlah'],
            ],
            '3.C.2' => [
                4 => ['A' => '1', 'B' => 'Dr. Eka', 'C' => 'Paper Deep Learning', 'D' => 'Jurnal Internasional', 'E' => '2024', 'F' => '2025', 'G' => '', 'H' => 'https://doi.org'],
                5 => ['A' => '…'],
            ],
            '3.C.3' => [
                4 => ['A' => '1', 'B' => 'Hak Cipta SILADATA', 'C' => 'HKI Hak Cipta', 'D' => 'Dr. Fajar', 'E' => '2024', 'F' => '2025', 'G' => '', 'H' => 'https://hki'],
            ],
            '5.1' => [
                4 => ['A' => '1', 'B' => 'Akademik', 'C' => 'SIAKAD Terpadu', 'D' => 'Internet', 'E' => 'UPT TIK', 'F' => 'https://siakad'],
                5 => ['B' => '...'],
            ],
            '5.2' => [
                3 => ['A' => 'Ruang Kuliah Pintar', 'B' => '50', 'C' => '72', 'D' => 'M', 'E' => 'L', 'F' => 'Smartboard', 'H' => 'https://sarpras'],
                4 => ['A' => 'Keterangan:'],
            ],
            '6' => [
                3 => ['A' => 'Visi Universitas Unggul', 'B' => 'Visi Fakultas Digital', 'C' => 'Visi Prodi Informatika'],
                5 => ['A' => 'Misi Universitas', 'B' => 'Misi Fakultas'],
            ],
            '9.Z.9' => [
                1 => ['A' => 'Kolom A', 'B' => 'Kolom B', 'C' => 'Kolom C'],
                2 => ['A' => 'Nilai 1', 'B' => 'Nilai 2', 'C' => 'Nilai 3'],
            ],
        ];

        foreach ($sheetsData as $title => $rows) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($title);
            foreach ($rows as $rowNum => $cols) {
                foreach ($cols as $colLetter => $val) {
                    $sheet->setCellValue($colLetter.$rowNum, $val);
                }
            }
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'lkps_all_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return new UploadedFile(
            $tmpPath,
            'lkps-lengkap.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    private function createSingleSheet1A1Workbook(): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('1.A.1');
        $sheet->setCellValue('A4', 'UPPS Teknik');
        $sheet->setCellValue('B4', 'Dr. Andi');

        $tmpPath = tempnam(sys_get_temp_dir(), 'lkps_1a1_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $tmpPath;
    }

    private function createFallbackWorkbook(): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $firstSheet = $spreadsheet->getActiveSheet();
        $firstSheet->setTitle('2.B.1');
        $firstSheet->setCellValue('A5', '...');
        $firstSheet->setCellValue('B5', 'Baris yang dilewati');

        foreach ([
            '2.B.2' => [],
            '2.B.3' => [4 => ['C' => 'penanda baris kosong']],
            '1.A.1' => [4 => ['G' => 'penanda baris kosong']],
            '1.B' => [5 => ['C' => 'penanda baris kosong']],
            '2.B.5' => [],
            '2.B.6' => [],
            '3.A.2' => [5 => ['A' => '...', 'B' => 'Baris yang dilewati']],
            '3.C.3' => [4 => ['A' => 'jumlah', 'B' => 'Baris yang dilewati']],
            '1.A.2' => [5 => ['A' => 'Data generik']],
            '9.Z.9' => [],
        ] as $title => $rows) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($title);

            foreach ($rows as $rowNumber => $columns) {
                foreach ($columns as $column => $value) {
                    $sheet->setCellValue($column.$rowNumber, $value);
                }
            }
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'lkps_fallback_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return new UploadedFile(
            $tmpPath,
            'lkps-fallback.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_lkps_excel_service_parses_all_table_schemas_and_exports_totals(): void
    {
        $service = app(LkpsExcelService::class);
        $file = $this->createMultiSheetWorkbook();

        $codes = [
            '1.A.1', '1.A.2', '1.A.4', '1.A.5', '1.B',
            '2.A.1', '2.B.1', '2.B.2', '2.B.3', '2.B.5', '2.B.6',
            '3.A.1', '3.A.2', '4.A.2', '3.C.1', '3.C.2', '3.C.3',
            '5.1', '5.2', '6', '9.Z.9',
        ];

        foreach ($codes as $code) {
            $parsed = $service->parseSheet($file, $code);
            $this->assertArrayHasKey('dynamic_headers', $parsed, "Missing dynamic_headers for {$code}");
            $this->assertArrayHasKey('table_rows', $parsed, "Missing table_rows for {$code}");
            $this->assertNotEmpty($parsed['table_rows'], "Empty rows for {$code}");
        }

        // Export with has_total => true and row_merges to cover total formula & merge cells export branches
        $response = $service->exportToExcel(
            '1.A.2',
            'Sumber Pendanaan',
            ['Sumber Pendanaan', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            [
                ['cells' => ['SPP', '100', '150', '200', 'https://bukti']],
                ['cells' => ['Hibah', '50', '75', '100', 'https://bukti2']],
            ],
            [
                'has_total' => true,
                'total_label_col' => 0,
                'sum_cols' => [1, 2, 3],
                'note' => 'Catatan dana dalam juta rupiah.',
                'row_merges' => [
                    '0_0' => ['rowspan' => 1, 'colspan' => 1],
                ],
            ]
        );
        $this->assertSame(200, $response->getStatusCode());

        $this->expectException(\Exception::class);
        $service->parseSheet($file, 'TIDAK_ADA');
    }

    public function test_lkps_excel_service_uses_parser_fallbacks_for_sparse_sheets(): void
    {
        $service = app(LkpsExcelService::class);
        $file = $this->createFallbackWorkbook();

        $this->assertSame(4, count($service->parseSheet($file, '2.B.1')['dynamic_headers']));
        $this->assertSame([], $service->parseSheet($file, '2.B.1')['table_rows']);
        $this->assertSame(4, count($service->parseSheet($file, '2.B.2')['dynamic_headers']));
        $this->assertSame([], $service->parseSheet($file, '2.B.3')['table_rows']);
        $this->assertSame([], $service->parseSheet($file, '1.A.1')['table_rows']);
        $this->assertNotEmpty($service->parseSheet($file, '1.B')['table_rows']);
        $this->assertNotEmpty($service->parseSheet($file, '2.B.5')['table_rows']);
        $this->assertNotEmpty($service->parseSheet($file, '2.B.6')['table_rows']);
        $this->assertSame([], $service->parseSheet($file, '3.A.2')['table_rows']);
        $this->assertSame([], $service->parseSheet($file, '3.C.3')['table_rows']);
        $this->assertNotEmpty($service->parseSheet($file, '1.A.2')['dynamic_headers']);
        $this->assertCount(1, $service->parseSheet($file, '1.A.2')['table_rows']);
        $this->assertSame([], $service->parseSheet($file, '9.Z.9')['table_rows']);
    }

    public function test_lkps_excel_export_handles_row_shapes_and_valid_custom_merges(): void
    {
        $response = app(LkpsExcelService::class)->exportToExcel(
            '1.A.1',
            'Pimpinan',
            ['first' => 'Nama', 'second' => 'Jabatan'],
            [
                ['Nama' => ['Ketua', 'UPPS'], 'second' => 'Dekan'],
                ['UPPS', 'Rektor'],
                ['Nama' => 'Prodi', 'Jabatan' => 'Kaprodi'],
            ],
            [
                'header_structure' => [],
                'row_merges' => [
                    ['colIdx' => 0, 'startRow' => 0, 'endRow' => 1, 'endCol' => 1, 'value' => 'Gabungan'],
                    ['colIdx' => 0, 'startRow' => 1, 'endRow' => 2],
                ],
            ]
        );

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_prodi_and_perti_lkps_controllers_handle_import_show_viewer_and_errors(): void
    {
        $pertiUser = User::factory()->create(['role' => UserRole::Perti]);
        $otherPertiUser = User::factory()->create(['role' => UserRole::Perti]);
        $prodiUser = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi = $prodiUser->prodiProfile()->firstOrFail();
        $prodi->update(['perti_id' => $pertiUser->pertiProfile->id]);

        $module = Module::query()->create(['name' => 'Kriteria 1', 'sort_order' => 1]);
        Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'Tabel 1.A.1 Pimpinan',
            'input_type' => 'table',
            'table_code' => '1.A.1',
            'sort_order' => 1,
        ]);

        // Export before data exists -> redirect with error
        $this->actingAs($prodiUser)
            ->from('/dashboard')
            ->get(route('unit.lkps.export', '1.A.1'))
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('export');

        $this->actingAs($pertiUser)
            ->from('/dashboard')
            ->get(route('perti.prodis.lkps.export', [$prodi->id, '1.A.1']))
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('export');

        // Import valid Excel sheet via JSON & standard HTTP using lightweight 1-sheet file
        $singlePath = $this->createSingleSheet1A1Workbook();
        $makeUpload = fn () => new UploadedFile(
            $singlePath,
            'lkps-1a1.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->actingAs($prodiUser)
            ->postJson(route('unit.lkps.import', '1.A.1'), ['excel_file' => $makeUpload()])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($prodiUser)
            ->from('/dashboard')
            ->post(route('unit.lkps.import', '1.A.1'), ['excel_file' => $makeUpload()])
            ->assertRedirect('/dashboard')
            ->assertSessionHas('status');

        // Import missing sheet -> JSON 422 & HTTP redirect with errors
        $this->actingAs($prodiUser)
            ->postJson(route('unit.lkps.import', '9.9.9'), ['excel_file' => $makeUpload()])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->actingAs($prodiUser)
            ->from('/dashboard')
            ->post(route('unit.lkps.import', '9.9.9'), ['excel_file' => $makeUpload()])
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors('excel_file');

        // Prodi show JSON
        $this->actingAs($prodiUser)
            ->getJson(route('unit.lkps.show', '1.A.1'))
            ->assertOk()
            ->assertJsonPath('table_code', '1.A.1');

        // Perti show JSON, viewer, non-JSON validate redirect, and 403 unauthorized Perti
        $this->actingAs($pertiUser)
            ->getJson(route('perti.prodis.lkps.show', [$prodi->id, '1.A.1']))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($pertiUser)
            ->get(route('perti.prodis.lkps.viewer', [$prodi->id, '1.A.1']))
            ->assertOk();

        $this->actingAs($pertiUser)
            ->from(route('perti.prodis.modul', [$prodi->id, $module->id]))
            ->post(route('perti.prodis.lkps.validate', [$prodi->id, '1.A.1']), [
                'status' => 'approved',
                'validation_notes' => 'Tabel lengkap.',
            ])
            ->assertRedirect(route('perti.prodis.modul', [$prodi->id, $module->id, 'tab' => 'lkps']));

        $this->actingAs($pertiUser)
            ->from(route('perti.prodis.lkps.viewer', [$prodi->id, '1.A.1']))
            ->post(route('perti.prodis.lkps.validate', [$prodi->id, '1.A.1']), [
                'status' => 'revision',
                'validation_notes' => 'Cek kembali baris 1.',
            ])
            ->assertRedirect(route('perti.prodis.lkps.viewer', [$prodi->id, '1.A.1']));

        $this->actingAs($otherPertiUser)
            ->getJson(route('perti.prodis.lkps.show', [$prodi->id, '1.A.1']))
            ->assertForbidden();

        // Status badge & label helpers on LkpsSubmission
        $sub = LkpsSubmission::query()->where('user_id', $prodiUser->id)->firstOrFail();
        foreach (['approved', 'revision', 'submitted', 'draft', 'unknown'] as $st) {
            $sub->status = $st;
            $this->assertNotEmpty($sub->statusBadgeClass());
            $this->assertNotEmpty($sub->statusLabel());
        }
    }
}
