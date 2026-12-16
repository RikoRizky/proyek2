<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Mail\BroadcastMail;
use App\Mail\PaymentSuccessMail;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoverageBoostTest extends TestCase
{
    use RefreshDatabase;

    public function test_enums_return_expected_labels_and_values(): void
    {
        $this->assertSame('Menunggu unggah', SubmissionStatus::Pending->label());
        $this->assertSame('Menunggu validasi', SubmissionStatus::Uploaded->label());
        $this->assertSame('Sesuai', SubmissionStatus::Approved->label());
        $this->assertSame('Perlu revisi', SubmissionStatus::Revision->label());

        $this->assertSame('Administrator', UserRole::Admin->label());
        $this->assertSame('Perguruan Tinggi', UserRole::Perti->label());
        $this->assertSame('Program Studi', UserRole::Prodi->label());
    }

    public function test_mailables_render_cleanly_with_valid_envelope_and_attachments(): void
    {
        $broadcastMail = new BroadcastMail('Pengumuman Penting', "Baris 1\nBaris 2");
        $this->assertSame('Pengumuman Penting', $broadcastMail->envelope()->subject);
        $this->assertSame([], $broadcastMail->attachments());
        $broadcastHtml = $broadcastMail->render();
        $this->assertStringContainsString('Pengumuman Penting', $broadcastHtml);
        $this->assertStringContainsString('Baris 1', $broadcastHtml);

        $transaction = new Transaction([
            'order_id' => 'ORD-TEST-001',
            'customer_name' => 'Universitas Nusantara',
            'customer_email' => 'rektorat@example.com',
            'package_name' => 'Pro',
            'amount' => 1499000,
            'status' => 'paid',
            'registration_token' => 'token123',
        ]);
        $paymentMail = new PaymentSuccessMail($transaction);
        $this->assertStringContainsString('Pembayaran Berhasil', $paymentMail->envelope()->subject);
        $this->assertSame([], $paymentMail->attachments());
        $paymentHtml = $paymentMail->render();
        $this->assertStringContainsString('Universitas Nusantara', $paymentHtml);
        $this->assertStringContainsString('token123', $paymentHtml);
    }

    public function test_public_pages_render_with_200(): void
    {
        $this->get(route('home'))->assertOk();
        $this->get(route('harga'))->assertOk();
        $this->get('/diskusi')->assertOk();
    }

    public function test_admin_pages_and_perti_pages_render_for_authorized_roles(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $perti = User::factory()->create(['role' => UserRole::Perti]);
        $prodiUser = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi = $prodiUser->prodiProfile()->firstOrFail();
        $prodi->update(['perti_id' => $perti->pertiProfile->id]);

        $module = Module::query()->create([
            'name' => 'Kriteria 1 Uji',
            'sort_order' => 1,
        ]);
        Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'Tabel 1.A.1',
            'type' => 'table',
            'table_code' => '1.A.1',
            'sort_order' => 1,
        ]);

        // Admin pages
        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.analytics'))->assertOk();
        $this->actingAs($admin)->get(route('admin.modules.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.submissions.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.broadcast.index'))->assertOk();

        // Perti pages
        $this->actingAs($perti)->get(route('dashboard'))->assertOk();
        $this->actingAs($perti)->get(route('perti.prodis.index'))->assertOk();
        $this->actingAs($perti)->get(route('perti.prodis.progress', $prodi->id))->assertOk();
        $this->actingAs($perti)->get(route('perti.prodis.modul', [$prodi->id, $module->id]))->assertOk();

        // Prodi dashboard & LKPS export
        LkpsSubmission::query()->create([
            'user_id' => $prodiUser->id,
            'table_code' => '1.A.1',
            'table_name' => 'Tabel 1.A.1',
            'dynamic_headers' => ['Unit Kerja', 'Nama Ketua'],
            'table_rows' => [['cells' => ['UPPS', 'Dr. Uji']]],
            'status' => 'submitted',
        ]);

        $this->actingAs($prodiUser)->get(route('dashboard'))->assertOk();
        $this->actingAs($prodiUser)->get(route('unit.lkps.export', '1.A.1'))->assertOk();
        $this->actingAs($perti)->get(route('perti.prodis.lkps.export', [$prodi->id, '1.A.1']))->assertOk();
    }
}
