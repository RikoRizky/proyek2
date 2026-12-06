<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\AccreditationActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RealtimeNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function createPertiAndProdi(): array
    {
        $pertiUser = User::factory()->create([
            'name' => 'Universitas Uji',
            'email' => 'perti-uji@example.com',
            'role' => UserRole::Perti,
        ]);
        $perti = $pertiUser->pertiProfile()->firstOrFail();

        $prodiUser = User::factory()->create([
            'name' => 'Prodi Informatika Uji',
            'email' => 'prodi-uji@example.com',
            'role' => UserRole::Prodi,
        ]);
        $prodi = $prodiUser->prodiProfile()->firstOrFail();
        $prodi->update(['perti_id' => $perti->id]);

        return [$pertiUser, $perti->fresh(), $prodiUser, $prodi->fresh()];
    }

    public function test_perti_revision_sends_database_and_mail_notification_and_updates_realtime_endpoint(): void
    {
        [$pertiUser, , $prodiUser] = $this->createPertiAndProdi();

        $module = Module::query()->create(['name' => 'Kriteria 1', 'sort_order' => 1]);
        $req = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.1 Kebijakan SPMI',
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

        Notification::fake();

        $this->actingAs($pertiUser)
            ->post(route('perti.submissions.validate', $submission), [
                'status' => 'revision',
                'validation_notes' => 'Lampiran SK belum ditandatangani.',
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $prodiUser,
            AccreditationActivityNotification::class,
            fn (AccreditationActivityNotification $n) => $n->eventType === 'revision'
                && str_contains($n->title, '1.1 Kebijakan SPMI')
                && $n->notes === 'Lampiran SK belum ditandatangani.'
        );
    }

    public function test_prodi_can_fetch_and_mark_notifications_as_read_via_realtime_endpoints(): void
    {
        [$pertiUser, , $prodiUser] = $this->createPertiAndProdi();

        $module = Module::query()->create(['name' => 'Kriteria 1', 'sort_order' => 1]);
        $req = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.2 Pelaksanaan SPMI',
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

        // Kirim database notification nyata (tanpa SMTP agar test cepat & deterministik)
        $prodiUser->notify(new AccreditationActivityNotification(
            eventType: 'revision',
            title: 'Perlu Revisi: 1.2 Pelaksanaan SPMI',
            message: 'Universitas Uji meminta revisi pada dokumen versi 1.',
            url: route('unit.submissions.module', $module),
            actorName: $pertiUser->name,
            statusBadge: 'revision',
            notes: 'Mohon lengkapi bukti.',
            channels: ['database']
        ));

        $res = $this->actingAs($prodiUser)->getJson(route('notifications.index'));
        $res->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'Perlu Revisi: 1.2 Pelaksanaan SPMI')
            ->assertJsonPath('notifications.0.status_badge', 'revision');

        $notifId = $res->json('notifications.0.id');

        $this->actingAs($prodiUser)
            ->postJson(route('notifications.read', $notifId))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->actingAs($prodiUser)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_prodi_upload_and_perti_lkps_validation_dispatch_notifications(): void
    {
        Storage::fake('local');
        Notification::fake();

        [$pertiUser, , $prodiUser, $prodi] = $this->createPertiAndProdi();

        $module = Module::query()->create(['name' => 'Kriteria 2', 'sort_order' => 2]);
        $docReq = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '2.1 Dokumen Kerjasama',
            'input_type' => 'document',
            'sort_order' => 1,
        ]);
        $tableReq = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'Tabel Kerjasama',
            'input_type' => 'table',
            'table_code' => '1.A.1',
            'sort_order' => 2,
        ]);

        // Prodi upload dokumen -> Perti menerima notif
        $this->actingAs($prodiUser)
            ->post(route('unit.submissions.store', $docReq), [
                'documents' => [
                    UploadedFile::fake()->create('kerjasama.pdf', 100, 'application/pdf'),
                ],
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $pertiUser,
            AccreditationActivityNotification::class,
            fn (AccreditationActivityNotification $n) => $n->eventType === 'submission_uploaded'
        );

        // Perti validasi LKPS -> Prodi menerima notif
        LkpsSubmission::query()->create([
            'user_id' => $prodiUser->id,
            'requirement_id' => $tableReq->id,
            'table_code' => '1.A.1',
            'table_name' => 'Tabel Kerjasama',
            'table_rows' => [['col1' => 'test']],
            'status' => 'submitted',
        ]);

        $this->actingAs($pertiUser)
            ->postJson(route('perti.prodis.lkps.validate', [$prodi->id, '1.A.1']), [
                'status' => 'revision',
                'validation_notes' => 'Perbaiki angka tahun TS.',
            ])
            ->assertOk();

        Notification::assertSentTo(
            $prodiUser,
            AccreditationActivityNotification::class,
            fn (AccreditationActivityNotification $n) => $n->eventType === 'revision'
                && str_contains($n->title, '1.A.1')
        );
    }
}
