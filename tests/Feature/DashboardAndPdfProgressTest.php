<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use App\Support\UploadProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndPdfProgressTest extends TestCase
{
    use RefreshDatabase;

    private function createActorsAndModule(): array
    {
        Module::query()->delete();

        $admin = User::factory()->create([
            'name' => 'Admin Uji',
            'email' => 'admin-progress@example.com',
            'role' => UserRole::Admin,
        ]);

        $perti = User::factory()->create([
            'name' => 'Universitas Uji Akreditasi',
            'email' => 'perti-progress@example.com',
            'role' => UserRole::Perti,
            'active_package' => 'Enterprise',
            'package_valid_until' => now()->addYear(),
        ]);
        $pertiProfile = $perti->pertiProfile()->firstOrFail();

        $prodi = User::factory()->create([
            'name' => 'Program Studi Teknik Informatika',
            'email' => 'prodi-progress@example.com',
            'role' => UserRole::Prodi,
        ]);
        $prodiProfile = $prodi->prodiProfile()->firstOrFail();
        $prodiProfile->update(['perti_id' => $pertiProfile->id, 'kode_prodi' => 'TI001']);

        $module = Module::query()->create([
            'name' => 'Kriteria 1: Budaya Mutu',
            'sort_order' => 1,
        ]);

        $ledReq = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.1 [PENETAPAN] Sistem Tata Kelola',
            'input_type' => 'document',
            'sort_order' => 1,
        ]);

        $lkpsReq = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'Tabel 1.A.1: Pimpinan dan Tupoksi UPPS dan PS',
            'input_type' => 'table',
            'table_code' => '1.A.1',
            'sort_order' => 2,
        ]);

        return [$admin, $perti, $prodi->fresh(), $module, $ledReq, $lkpsReq];
    }

    public function test_lkps_submission_updates_prodi_perti_and_admin_dashboards_accurately(): void
    {
        [$admin, $perti, $prodi, $module, $ledReq, $lkpsReq] = $this->createActorsAndModule();

        // Hanya isi Tabel LKPS (0 LED, 1 LKPS dari total 2 syarat = 50%)
        LkpsSubmission::query()->create([
            'user_id' => $prodi->id,
            'requirement_id' => $lkpsReq->id,
            'table_code' => '1.A.1',
            'table_name' => 'Pimpinan dan Tupoksi',
            'table_rows' => [
                ['col1' => 'UPPS', 'col2' => 'Dr. Budi'],
                ['col1' => 'PS', 'col2' => 'Dr. Siti'],
            ],
            'status' => 'submitted',
        ]);

        $progress = UploadProgress::forUnit($prodi);
        $this->assertSame(1, $progress['uploaded']);
        $this->assertSame(2, $progress['total']);
        $this->assertSame(0, $progress['led_uploaded']);
        $this->assertSame(1, $progress['led_total']);
        $this->assertSame(1, $progress['lkps_uploaded']);
        $this->assertSame(1, $progress['lkps_total']);
        $this->assertSame(1, $progress['pending_validation']);
        $this->assertSame(50, $progress['percent']);

        // Prodi Ringkasan menampilkan 50% dan rincian LED 0/1 & LKPS 1/1
        $this->actingAs($prodi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('50%')
            ->assertSee('1 dari 2 persyaratan')
            ->assertSee('LKPS 1/1');

        // Perti Ringkasan mendeteksi 1 pengajuan LKPS yang perlu divalidasi
        $this->actingAs($perti)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ada 1 Pengajuan Baru Memerlukan Validasi Perti!')
            ->assertSee('50%');

        // Saat LKPS diberi status revisi, kartu Perlu Revisi Prodi bertambah
        LkpsSubmission::query()->where('user_id', $prodi->id)->update([
            'status' => 'revision',
            'validation_notes' => 'Lengkapi nomor SK pimpinan.',
        ]);

        $this->actingAs($prodi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 perlu revisi');

        // Admin halaman Semua Dokumen & LKPS serta Panel Admin juga menampilkan Tabel LKPS
        $this->actingAs($admin)
            ->get(route('admin.submissions.index'))
            ->assertOk()
            ->assertSee('LKPS 1.A.1')
            ->assertSee('2 baris data terisi');

        $this->actingAs($admin)
            ->get(route('admin.home'))
            ->assertOk()
            ->assertSee('0 Dokumen LED')
            ->assertSee('1 Tabel LKPS');
    }

    public function test_pdf_export_generates_valid_pdf_with_led_and_lkps_details(): void
    {
        [, $perti, $prodi, , $ledReq, $lkpsReq] = $this->createActorsAndModule();

        Submission::query()->create([
            'requirement_id' => $ledReq->id,
            'user_id' => $prodi->id,
            'file_path' => 'accreditation/spmi.pdf',
            'original_filename' => 'spmi.pdf',
            'status' => SubmissionStatus::Approved,
            'version' => 1,
            'is_latest' => true,
            'validated_at' => now(),
        ]);

        LkpsSubmission::query()->create([
            'user_id' => $prodi->id,
            'requirement_id' => $lkpsReq->id,
            'table_code' => '1.A.1',
            'table_name' => 'Pimpinan dan Tupoksi',
            'table_rows' => [['col1' => 'UPPS']],
            'status' => 'submitted',
        ]);

        $prodiPdf = $this->actingAs($prodi)->get(route('unit.reports.pdf'));
        $prodiPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $prodiPdf->getContent());

        $pertiPdf = $this->actingAs($perti)->get(route('perti.reports.pdf'));
        $pertiPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pertiPdf->getContent());
    }
}
