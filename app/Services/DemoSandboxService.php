<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\LkpsSubmission;
use App\Models\Perti;
use App\Models\Prodi;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\SupportingDocument;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DemoSandboxService
{
    public const DEMO_PERTI_EMAIL = 'demo.perti@siladata.id';
    public const DEMO_PRODI_EMAIL = 'demo.prodi@siladata.id';

    /**
     * Pastikan akun demo Perti & Prodi tersedia beserta data contoh awal.
     *
     * @return array{perti: User, prodi: User}
     */
    public function ensureReady(bool $forceReset = false): array
    {
        $pertiUser = User::query()->updateOrCreate(
            ['email' => self::DEMO_PERTI_EMAIL],
            [
                'name' => 'Universitas Demo SILADATA',
                'password' => Hash::make(Str::random(32)),
                'role' => UserRole::Perti,
                'email_verified_at' => now(),
                'active_package' => 'Enterprise',
                'package_valid_until' => now()->addYear(),
            ]
        );

        $pertiProfile = Perti::query()->updateOrCreate(
            ['user_id' => $pertiUser->id],
            [
                'kode_pt' => '990001',
                'alamat' => 'Bandung, Jawa Barat (Akun Demo)',
            ]
        );

        $prodiUser = User::query()->updateOrCreate(
            ['email' => self::DEMO_PRODI_EMAIL],
            [
                'name' => 'S1 Teknologi Informasi (Demo)',
                'password' => Hash::make(Str::random(32)),
                'role' => UserRole::Prodi,
                'email_verified_at' => now(),
            ]
        );

        $prodiProfile = Prodi::query()->updateOrCreate(
            ['user_id' => $prodiUser->id],
            [
                'perti_id' => $pertiProfile->id,
                'kode_prodi' => 'DEMO-TI',
            ]
        );

        if ($forceReset) {
            $this->clearDemoWorkspace($pertiUser, $pertiProfile, $prodiUser, $prodiProfile);
        }

        $this->seedSampleDataIfEmpty($pertiUser, $prodiUser);

        return [
            'perti' => $pertiUser->fresh(),
            'prodi' => $prodiUser->fresh(),
        ];
    }

    private function clearDemoWorkspace(User $pertiUser, Perti $pertiProfile, User $prodiUser, Prodi $prodiProfile): void
    {
        LkpsSubmission::query()->where('user_id', $prodiUser->id)->delete();
        Submission::query()->where('user_id', $prodiUser->id)->delete();
        SupportingDocument::query()->whereIn('uploaded_by', [$pertiUser->id, $prodiUser->id])->delete();

        $pertiUser->notifications()->delete();
        $prodiUser->notifications()->delete();

        // Hapus prodi tambahan yang mungkin dibuat pengunjung selama sesi demo
        $extraProdis = Prodi::query()
            ->where('perti_id', $pertiProfile->id)
            ->where('id', '!=', $prodiProfile->id)
            ->get();

        foreach ($extraProdis as $extra) {
            $extraUserId = $extra->user_id;
            $extra->delete();
            if ($extraUserId) {
                User::query()->where('id', $extraUserId)->delete();
            }
        }
    }

    private function seedSampleDataIfEmpty(User $pertiUser, User $prodiUser): void
    {
        $hasData = LkpsSubmission::query()->where('user_id', $prodiUser->id)->exists()
            || Submission::query()->where('user_id', $prodiUser->id)->exists();

        if ($hasData) {
            return;
        }

        // Seed beberapa contoh isian LKPS dengan status bervariasi agar dashboard & progress langsung hidup
        $lkpsRequirements = Requirement::query()
            ->whereNotNull('table_code')
            ->orderBy('id')
            ->limit(3)
            ->get();

        $lkpsStatuses = [
            0 => [SubmissionStatus::Approved->value, 'Data tabel sudah sesuai dengan bukti dukung.', $pertiUser->id],
            1 => [SubmissionStatus::Uploaded->value, null, null],
            2 => [SubmissionStatus::Revision->value, 'Mohon lengkapi jumlah mahasiswa aktif pada baris TS.', $pertiUser->id],
        ];

        foreach ($lkpsRequirements as $idx => $req) {
            $tableCode = (string) $req->table_code;
            $schema = LkpsExcelService::getTableSchema($tableCode);
            [$status, $notes, $validatorId] = $lkpsStatuses[$idx] ?? [SubmissionStatus::Uploaded->value, null, null];

            LkpsSubmission::query()->create([
                'user_id' => $prodiUser->id,
                'requirement_id' => $req->id,
                'table_code' => $tableCode,
                'table_name' => $schema['title'] ?? $req->title,
                'dynamic_headers' => $schema['leaf_headers'] ?? [],
                'table_rows' => $schema['default_rows'] ?? [],
                'summary_data' => [
                    'header_structure' => $schema['header_rows'] ?? null,
                    'has_total' => (bool) ($schema['has_total'] ?? false),
                    'has_average' => (bool) ($schema['has_average'] ?? false),
                    'has_percentage' => (bool) ($schema['has_percentage'] ?? false),
                    'total_label_col' => $schema['total_label_col'] ?? 0,
                    'sum_cols' => $schema['sum_cols'] ?? [],
                    'note' => $schema['note'] ?? null,
                ],
                'status' => $status,
                'validation_notes' => $notes,
                'validated_at' => $validatorId ? now()->subHours(2) : null,
                'validated_by' => $validatorId,
            ]);
        }

        // Seed beberapa contoh dokumen LED dengan file PDF contoh & tautan ke halaman harga
        $ledRequirements = Requirement::query()
            ->whereNull('table_code')
            ->orderBy('id')
            ->limit(2)
            ->get();

        foreach ($ledRequirements as $idx => $req) {
            $isApproved = $idx === 0;
            $slugTitle = Str::slug(Str::limit($req->title, 30), '_');
            $pdfFilename = "Dokumen_Contoh_{$slugTitle}.pdf";
            $pdfPath = "demo/submissions/{$prodiUser->id}_{$req->id}.pdf";

            $html = '<html><body style="font-family: sans-serif; padding: 32px; color: #141E28;">'
                . '<div style="border-bottom: 3px solid #A35139; padding-bottom: 12px; margin-bottom: 20px;">'
                . '<h2 style="margin: 0; color: #A35139;">SILADATA — Dokumen Contoh Akreditasi</h2>'
                . '<p style="margin: 4px 0 0; font-size: 12px; color: #64748b;">Mode Demo Interaktif • Universitas Demo SILADATA</p>'
                . '</div>'
                . '<h3 style="margin-bottom: 8px;">' . e($req->title) . '</h3>'
                . '<p style="font-size: 13px; line-height: 1.6;">Dokumen ini merupakan berkas contoh PDF untuk mendemonstrasikan fitur pratinjau dokumen (inline PDF viewer), unduh dokumen, serta validasi bertingkat antara Program Studi dan Perguruan Tinggi di SILADATA.</p>'
                . '<p style="font-size: 13px; line-height: 1.6;">Informasi paket berlangganan lengkap tersedia di: <strong>https://siladata.my.id/harga</strong></p>'
                . '</body></html>';

            $pdfBytes = Pdf::loadHTML($html)->output();
            Storage::disk('local')->put($pdfPath, $pdfBytes);

            Submission::query()->create([
                'requirement_id' => $req->id,
                'user_id' => $prodiUser->id,
                'file_path' => $pdfPath,
                'original_filename' => $pdfFilename,
                'mime_type' => 'application/pdf',
                'file_size' => strlen($pdfBytes),
                'files' => [
                    [
                        'file_path' => $pdfPath,
                        'original_filename' => $pdfFilename,
                        'mime_type' => 'application/pdf',
                        'file_size' => strlen($pdfBytes),
                    ],
                ],
                'status' => $isApproved ? SubmissionStatus::Approved : SubmissionStatus::Uploaded,
                'version' => 1,
                'is_latest' => true,
                'google_drive_links' => [
                    [
                        'name' => 'Lihat Paket & Harga SILADATA',
                        'url' => 'https://siladata.my.id/harga',
                    ],
                ],
                'validation_notes' => $isApproved ? 'Dokumen LED sudah lengkap dan terverifikasi.' : null,
                'validated_at' => $isApproved ? now()->subHours(3) : null,
                'validated_by' => $isApproved ? $pertiUser->id : null,
            ]);
        }
    }
}
