<?php

namespace App\Http\Controllers\UnitKerja;

use App\Http\Controllers\Controller;
use App\Models\LkpsSubmission;
use App\Models\Requirement;
use App\Services\LkpsExcelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LkpsController extends Controller
{
    public function __construct(
        protected LkpsExcelService $excelService
    ) {}

    /**
     * Get LKPS table submission data for a table code.
     */
    public function show(string $tableCode): JsonResponse
    {
        $userId = auth()->id();
        $sub = LkpsSubmission::where('user_id', $userId)
            ->where('table_code', $tableCode)
            ->first();

        return response()->json([
            'success' => true,
            'table_code' => $tableCode,
            'submission' => $sub,
        ]);
    }

    /**
     * Dedicated Full Viewer & Editor for an LKPS table submission (Prodi view).
     */
    public function viewer(string $tableCode): \Illuminate\View\View
    {
        $userId = auth()->id();
        $submission = LkpsSubmission::where('user_id', $userId)
            ->where('table_code', $tableCode)
            ->first();

        $requirement = Requirement::with('module')->where('table_code', $tableCode)->first();

        $backUrl = $requirement?->module_id
            ? route('unit.submissions.module', [$requirement->module_id, 'tab' => 'lkps'])
            : route('unit.submissions.index');

        $relatedArchives = $requirement
            ? app(\App\Services\SupportingDocumentService::class)->getRelatedArchivesForRequirements(
                auth()->user(),
                [$requirement],
                null,
                'unit'
            )
            : ['by_requirement' => [], 'by_table_code' => []];
        $tableArchives = $relatedArchives['by_table_code'][$tableCode] ?? ($relatedArchives['by_requirement'][$requirement?->id] ?? []);

        return view('lkps.viewer', [
            'prodi'           => auth()->user()->prodiProfile,
            'tableCode'       => $tableCode,
            'submission'      => $submission,
            'requirement'     => $requirement,
            'backUrl'         => $backUrl,
            'routePrefix'     => 'unit',
            'relatedArchives' => $tableArchives,
        ]);
    }

    /**
     * Open dedicated full-size editor directly.
     */
    public function edit(string $tableCode): \Illuminate\View\View
    {
        request()->merge(['mode' => 'edit']);
        return $this->viewer($tableCode);
    }

    /**
     * Save web table data directly (inline/form editing).
     */
    public function save(Request $request, string $tableCode): JsonResponse|RedirectResponse
    {
        $userId = auth()->id();
        $rows = $request->input('rows', []);
        $rawHeaders = $request->input('dynamic_headers', []);
        $dynamicHeaders = array_values(array_map(
            fn ($h) => $h === null ? '' : (string) $h,
            is_array($rawHeaders) ? $rawHeaders : []
        ));
        $summary = $request->input('summary_data', []);
        if (!is_array($summary)) {
            $summary = [];
        }
        foreach (['header_structure', 'row_merges', 'has_total', 'has_average', 'has_percentage', 'total_label', 'average_label', 'percentage_label', 'calc_rows', 'pct_base_row', 'total_label_col', 'sum_cols', 'note', 'dtpr_counts', 'roadmap_link'] as $k) {
            if ($request->has($k) && !isset($summary[$k])) {
                $summary[$k] = $request->input($k);
            }
        }
        if (!empty($summary['header_structure']) && is_array($summary['header_structure'])) {
            foreach ($summary['header_structure'] as $tierIdx => $tierCols) {
                if (!is_array($tierCols)) {
                    continue;
                }
                foreach ($tierCols as $colKey => $colDef) {
                    if (is_array($colDef)) {
                        $summary['header_structure'][$tierIdx][$colKey]['label'] = (string) ($colDef['label'] ?? '');
                    }
                }
            }
        }
        $tableName = $request->input('table_name', "Tabel {$tableCode}");

        $requirement = Requirement::where('table_code', $tableCode)->first();
        $existing = LkpsSubmission::where('user_id', $userId)->where('table_code', $tableCode)->first();
        $summary['version'] = ((int) ($existing?->summary_data['version'] ?? 0)) + 1;

        $submission = LkpsSubmission::updateOrCreate(
            [
                'user_id' => $userId,
                'table_code' => $tableCode,
            ],
            [
                'requirement_id' => $requirement?->id,
                'table_name' => $tableName,
                'dynamic_headers' => $dynamicHeaders,
                'table_rows' => $rows,
                'summary_data' => $summary,
                'status' => 'submitted',
            ]
        );

        $this->notifyPertiLkpsUpdate($tableCode, $requirement, count($rows));

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Data {$tableCode} berhasil disimpan.",
                'submission' => $submission,
            ]);
        }

        return back()->with('status', "Data {$tableCode} berhasil disimpan.");
    }

    /**
     * Import sheet from uploaded Excel file.
     */
    public function import(Request $request, string $tableCode): JsonResponse|RedirectResponse
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls,bin'],
        ], [
            'excel_file.required' => 'Pilih file Excel terlebih dahulu.',
            'excel_file.mimes' => 'Format berkas harus berupa Excel (.xlsx atau .xls).',
        ]);

        $file = $request->file('excel_file');
        $includeStyles = $request->boolean('include_styles', false);

        try {
            $parsed = $this->excelService->parseSheet($file, $tableCode, $includeStyles);
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membaca sheet Excel: ' . $e->getMessage(),
                ], 422);
            }
            return back()->withErrors(['excel_file' => 'Gagal membaca sheet Excel: ' . $e->getMessage()]);
        }

        $userId = auth()->id();
        $requirement = Requirement::where('table_code', $tableCode)->first();
        $existing = LkpsSubmission::where('user_id', $userId)->where('table_code', $tableCode)->first();
        $importedSummary = $parsed['summary_data'] ?? [];
        if ($existing && isset($existing->summary_data['version'])) {
            $importedSummary['version'] = (int) $existing->summary_data['version'];
        }

        $submission = LkpsSubmission::updateOrCreate(
            [
                'user_id' => $userId,
                'table_code' => $tableCode,
            ],
            [
                'requirement_id' => $requirement?->id,
                'table_name' => $requirement?->title ?? "Tabel {$tableCode}",
                'dynamic_headers' => $parsed['dynamic_headers'] ?? [],
                'table_rows' => $parsed['table_rows'] ?? [],
                'summary_data' => $importedSummary,
                'status' => 'submitted',
            ]
        );

        $rowCount = count($parsed['table_rows'] ?? []);

        $this->notifyPertiLkpsUpdate($tableCode, $requirement, $rowCount);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Berhasil mengimpor {$rowCount} baris data untuk Tabel {$tableCode}.",
                'submission' => $submission,
            ]);
        }

        return back()->with('status', "Berhasil mengimpor {$rowCount} baris data untuk Tabel {$tableCode}.");
    }

    /**
     * Export LKPS table data to Excel.
     */
    public function export(string $tableCode): StreamedResponse|RedirectResponse
    {
        $userId = auth()->id();
        $submission = LkpsSubmission::where('user_id', $userId)
            ->where('table_code', $tableCode)
            ->first();

        if (!$submission || empty($submission->table_rows)) {
            return back()->withErrors(['export' => "Belum ada data untuk Tabel {$tableCode} yang dapat diunduh."]);
        }

        $headers = $submission->dynamic_headers ?? [];
        if (empty($headers) && !empty($submission->table_rows)) {
            $headers = array_keys($submission->table_rows[0] ?? []);
        }

        return $this->excelService->exportToExcel(
            $tableCode,
            $submission->table_name ?? "Tabel {$tableCode}",
            $headers,
            $submission->table_rows,
            $submission->summary_data
        );
    }

    /**
     * Show bulk workbook import page (1 Excel file -> all matching LKPS tables).
     */
    public function bulkImportPage(): \Illuminate\View\View
    {
        $userId = auth()->id();
        $requirements = Requirement::with('module')
            ->whereNotNull('table_code')
            ->get()
            ->sort(function ($a, $b) {
                $modCmp = ($a->module?->sort_order ?? 999) <=> ($b->module?->sort_order ?? 999);
                if ($modCmp !== 0) {
                    return $modCmp;
                }
                return strnatcasecmp((string) $a->table_code, (string) $b->table_code);
            })
            ->values();

        $groupedRequirements = $requirements->groupBy(fn ($req) => $req->module?->name ?? 'Lainnya');

        $submissions = LkpsSubmission::where('user_id', $userId)
            ->get()
            ->keyBy('table_code');

        return view('unit.lkps.bulk-import', [
            'requirements' => $requirements,
            'groupedRequirements' => $groupedRequirements,
            'submissions' => $submissions,
        ]);
    }

    /**
     * Import all matching sheets from a single uploaded LAM INFOKOM workbook.
     */
    public function bulkImport(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls,bin'],
        ], [
            'excel_file.required' => 'Pilih file Excel terlebih dahulu.',
            'excel_file.mimes' => 'Format berkas harus berupa Excel (.xlsx atau .xls).',
        ]);

        $userId = auth()->id();
        $file = $request->file('excel_file');
        $includeStyles = $request->boolean('include_styles', false);

        $requirements = Requirement::with('module')
            ->whereNotNull('table_code')
            ->orderBy('sort_order')
            ->get();

        $targetCodes = $requirements->pluck('table_code')->filter()->values()->all();
        if (empty($targetCodes)) {
            $targetCodes = ['1.A.1', '1.A.2', '1.A.3', '1.A.4', '1.A.5', '1.B', '2.A.1', '2.A.2', '2.A.3', '2.B.1', '2.B.2', '2.B.3', '2.B.4', '2.B.5', '2.B.6', '2.C', '2.D', '3.A.1', '3.A.2', '3.A.3', '3.C.1', '3.C.2', '3.C.3', '4.A.1', '4.A.2', '4.C.1', '4.C.2', '4.C.3', '5.1', '5.2', '6'];
        }

        try {
            $workbookResult = $this->excelService->parseWorkbook($file, $targetCodes, $includeStyles);
        } catch (\Throwable $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal membaca file workbook Excel: ' . $e->getMessage(),
                ], 422);
            }
            return back()->withErrors(['excel_file' => 'Gagal membaca file workbook Excel: ' . $e->getMessage()]);
        }

        $reqByCode = $requirements->keyBy('table_code');
        $existingSubmissions = LkpsSubmission::where('user_id', $userId)->get()->keyBy('table_code');
        $importedSummary = [];
        $totalRowsImported = 0;

        foreach ($workbookResult['imported'] as $tableCode => $entry) {
            $parsed = $entry['parsed'];
            $requirement = $reqByCode->get($tableCode);
            $existing = $existingSubmissions->get($tableCode);
            $summaryData = $parsed['summary_data'] ?? [];
            $summaryData['version'] = ((int) ($existing?->summary_data['version'] ?? 0)) + 1;

            $rows = $parsed['table_rows'] ?? [];
            $rowCount = count($rows);
            $totalRowsImported += $rowCount;

            LkpsSubmission::updateOrCreate(
                [
                    'user_id' => $userId,
                    'table_code' => $tableCode,
                ],
                [
                    'requirement_id' => $requirement?->id,
                    'table_name' => $requirement?->title ?? "Tabel {$tableCode}",
                    'dynamic_headers' => $parsed['dynamic_headers'] ?? [],
                    'table_rows' => $rows,
                    'summary_data' => $summaryData,
                    'status' => 'submitted',
                ]
            );

            $importedSummary[] = [
                'table_code' => $tableCode,
                'title' => $requirement?->title ?? "Tabel {$tableCode}",
                'sheet_name' => $entry['sheet_name'],
                'row_count' => $rowCount,
                'viewer_url' => route('unit.lkps.viewer', $tableCode),
            ];
        }

        if (count($importedSummary) > 0) {
            app(\App\Services\NotificationDispatcher::class)->notifyPertiProdiValidation(auth()->user());
        }

        $report = [
            'imported' => $importedSummary,
            'failed' => $workbookResult['failed'],
            'unmatched_sheets' => $workbookResult['unmatched_sheets'],
            'total_tables' => count($importedSummary),
            'total_rows' => $totalRowsImported,
        ];

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => count($importedSummary) > 0
                    ? 'Berhasil mengimpor ' . count($importedSummary) . " tabel LKPS ({$totalRowsImported} baris data)."
                    : 'Tidak ada sheet yang cocok dengan kode tabel LKPS.',
                'report' => $report,
            ]);
        }

        $statusMsg = count($importedSummary) > 0
            ? 'Berhasil mengimpor ' . count($importedSummary) . " tabel LKPS ({$totalRowsImported} baris data) secara otomatis!"
            : 'Tidak ada sheet yang cocok dengan kode tabel LKPS di dalam file tersebut.';

        return back()
            ->with('status', $statusMsg)
            ->with('bulk_import_report', $report);
    }

    private function notifyPertiLkpsUpdate(string $tableCode, ?Requirement $requirement, int $rowCount): void
    {
        app(\App\Services\NotificationDispatcher::class)->notifyPertiProdiValidation(auth()->user());
    }
}

