<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Jobs\SendBroadcastEmail;
use App\Mail\BroadcastMail;
use App\Models\BroadcastLog;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Prodi;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\AccreditationActivityNotification;
use App\Services\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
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

    public function test_notification_dispatcher_sends_database_and_mail_notifications_and_ignores_empty_targets(): void
    {
        Notification::fake();
        $dispatcher = new NotificationDispatcher;

        $dispatcher->send(null, 'test', 'Judul', 'Pesan', '/dashboard');

        $recipient = User::factory()->create(['email' => 'penerima@example.com']);
        $dispatcher->send($recipient, 'test', 'Judul', 'Pesan', '/dashboard');

        Notification::assertSentTo(
            $recipient,
            AccreditationActivityNotification::class,
            fn (AccreditationActivityNotification $notification) => $notification->channels === ['database']
        );
        Notification::assertSentTo(
            $recipient,
            AccreditationActivityNotification::class,
            fn (AccreditationActivityNotification $notification) => $notification->channels === ['mail']
        );

        $recipientWithoutEmail = clone $recipient;
        $recipientWithoutEmail->setAttribute('email', null);
        $dispatcher->send($recipientWithoutEmail, 'test', 'Judul', 'Pesan', '/dashboard');
        Notification::assertSentTo(
            $recipientWithoutEmail,
            AccreditationActivityNotification::class,
            fn (AccreditationActivityNotification $notification) => $notification->channels === ['database']
        );

        $dispatcher->notifyPertiProdiValidation(null);
        $dispatcher->refreshPertiProdiValidationState(null);
        $dispatcher->syncPertiValidationNotifications($recipientWithoutEmail);
    }

    public function test_notification_dispatcher_logs_delivery_failures_and_skips_missing_profiles(): void
    {
        $dispatcher = new NotificationDispatcher;
        $recipient = \Mockery::mock(User::factory()->create())->makePartial();
        $recipient->shouldReceive('notify')
            ->twice()
            ->andThrow(new \RuntimeException('Notification provider unavailable'));

        Log::shouldReceive('warning')
            ->twice()
            ->withArgs(fn (string $message, array $context) => str_contains($message, 'Gagal')
                && $context['error'] === 'Notification provider unavailable');

        $dispatcher->send($recipient, 'test', 'Judul', 'Pesan', '/dashboard');

        $orphanProdi = User::make(['role' => UserRole::Prodi, 'name' => 'Prodi Tanpa Profil']);
        $orphanPerti = User::make(['role' => UserRole::Perti, 'name' => 'Perti Tanpa Profil']);
        $dispatcher->notifyPertiProdiValidation($orphanProdi);
        $dispatcher->syncPertiValidationNotifications($orphanPerti);
        $dispatcher->refreshPertiProdiValidationState(new Prodi);
    }

    public function test_notification_dispatcher_handles_zero_pending_and_notification_provider_failures(): void
    {
        [$pertiUser, $perti, $prodiUser, $prodi] = $this->createPertiAndProdi();
        $dispatcher = new NotificationDispatcher;

        $throttleKey = "perti_prodi_val_mail:{$pertiUser->id}:{$prodi->id}";
        Cache::put($throttleKey, true, now()->addMinutes(10));
        $dispatcher->notifyPertiProdiValidation($prodiUser);
        $this->assertFalse(Cache::has($throttleKey));

        $module = Module::query()->create(['name' => 'Kriteria 1', 'sort_order' => 1]);
        $requirement = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.1 Dokumen Uji',
            'input_type' => 'document',
            'sort_order' => 1,
        ]);
        Submission::query()->create([
            'requirement_id' => $requirement->id,
            'user_id' => $prodiUser->id,
            'file_path' => 'accreditation/uji.pdf',
            'original_filename' => 'uji.pdf',
            'status' => SubmissionStatus::Uploaded,
            'version' => 1,
            'is_latest' => true,
        ]);

        $mockPertiUser = \Mockery::mock($pertiUser)->makePartial();
        $mockPertiUser->shouldReceive('notify')
            ->twice()
            ->andThrow(new \RuntimeException('Notification provider unavailable'));
        Log::shouldReceive('warning')
            ->twice()
            ->withArgs(fn (string $message, array $context) => str_contains($message, 'notifikasi validasi')
                || str_contains($message, 'mengirim email notifikasi validasi'));

        $perti->setRelation('user', $mockPertiUser);
        $prodi->setRelation('perti', $perti);
        $prodiUser->setRelation('prodiProfile', $prodi);
        $dispatcher->notifyPertiProdiValidation($prodiUser);
    }

    public function test_notification_dispatcher_syncs_pending_counts_and_clears_completed_queue_items(): void
    {
        [$pertiUser, , $prodiUser, $prodi] = $this->createPertiAndProdi();
        $module = Module::query()->create(['name' => 'Kriteria 1', 'sort_order' => 1]);
        $requirements = collect(['1.1', '1.2'])->map(
            fn (string $title, int $index) => Requirement::query()->create([
                'module_id' => $module->id,
                'title' => $title,
                'input_type' => 'document',
                'sort_order' => $index + 1,
            ])
        );

        foreach ($requirements->take(1) as $requirement) {
            Submission::query()->create([
                'requirement_id' => $requirement->id,
                'user_id' => $prodiUser->id,
                'file_path' => 'accreditation/'.$requirement->id.'.pdf',
                'original_filename' => $requirement->title.'.pdf',
                'status' => SubmissionStatus::Uploaded,
                'version' => 1,
                'is_latest' => true,
            ]);
        }

        $dispatcher = new NotificationDispatcher;
        $dispatcher->syncPertiValidationNotifications($pertiUser);
        $firstNotification = $pertiUser->notifications()->firstOrFail();
        $this->assertSame(1, $firstNotification->data['pending_count']);

        $legacyData = $firstNotification->data;
        unset($legacyData['prodi_id']);
        $firstNotification->update(['data' => $legacyData]);
        $firstNotification->markAsRead();
        $secondRequirement = $requirements->last();
        Submission::query()->create([
            'requirement_id' => $secondRequirement->id,
            'user_id' => $prodiUser->id,
            'file_path' => 'accreditation/'.$secondRequirement->id.'.pdf',
            'original_filename' => $secondRequirement->title.'.pdf',
            'status' => SubmissionStatus::Uploaded,
            'version' => 1,
            'is_latest' => true,
        ]);
        $pertiUser->notify(new AccreditationActivityNotification(
            eventType: 'submission_uploaded',
            title: 'Notifikasi lama',
            message: 'Menunggu validasi.',
            url: route('perti.prodis.progress', $prodi->id),
            actorName: $prodiUser->name,
            statusBadge: 'validation',
            moduleName: 'Perlu Validasi',
            channels: ['database'],
            extraData: ['prodi_id' => $prodi->id, 'pending_count' => 1]
        ));
        $pertiUser->notifications()->latest()->firstOrFail()->markAsRead();

        $dispatcher->syncPertiValidationNotifications($pertiUser);
        $notifications = $pertiUser->notifications()->get();
        $this->assertCount(1, $notifications);
        $this->assertSame(2, $notifications->first()->data['pending_count']);
        $this->assertNull($notifications->first()->read_at);

        $pertiUser->notify(new AccreditationActivityNotification(
            eventType: 'submission_uploaded',
            title: 'Notifikasi duplikat lama',
            message: 'Menunggu validasi.',
            url: route('perti.prodis.progress', $prodi->id),
            actorName: $prodiUser->name,
            statusBadge: 'validation',
            moduleName: 'Perlu Validasi',
            channels: ['database']
        ));
        $dispatcher->refreshPertiProdiValidationState($prodi);
        $this->assertCount(1, $pertiUser->fresh()->notifications);

        Submission::query()
            ->where('user_id', $prodiUser->id)
            ->update(['status' => SubmissionStatus::Approved->value]);
        $dispatcher->syncPertiValidationNotifications($pertiUser);
        $this->assertCount(0, $pertiUser->fresh()->notifications);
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
            fn (AccreditationActivityNotification $n) => $n->eventType === 'prodi_needs_validation'
                && $n->title === 'Prodi Informatika Uji Perlu Divalidasi'
                && $n->statusBadge === 'validation'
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

    public function test_multiple_prodi_uploads_collapse_into_one_concise_prodi_validation_notification_and_clear_on_validation(): void
    {
        config(['mail.default' => 'array']);
        Storage::fake('local');

        [$pertiUser, , $prodiUser, $prodi] = $this->createPertiAndProdi();

        $module = Module::query()->create(['name' => 'Kriteria 1', 'sort_order' => 1]);
        $docReqA = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.1 Dokumen A Panjang Sekali',
            'input_type' => 'document',
            'sort_order' => 1,
        ]);
        $docReqB = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.2 Dokumen B Panjang Sekali',
            'input_type' => 'document',
            'sort_order' => 2,
        ]);
        $tableReq = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => 'Tabel 1.A.1',
            'input_type' => 'table',
            'table_code' => '1.A.1',
            'sort_order' => 3,
        ]);

        // Prodi unggah Dokumen A, Dokumen B, dan simpan Tabel LKPS 1.A.1
        $this->actingAs($prodiUser)->post(route('unit.submissions.store', $docReqA), [
            'documents' => [UploadedFile::fake()->create('a.pdf', 50, 'application/pdf')],
        ])->assertRedirect();

        $this->actingAs($prodiUser)->post(route('unit.submissions.store', $docReqB), [
            'documents' => [UploadedFile::fake()->create('b.pdf', 50, 'application/pdf')],
        ])->assertRedirect();

        $this->actingAs($prodiUser)->postJson(route('unit.lkps.save', '1.A.1'), [
            'rows' => [['col1' => 'Data']],
            'dynamic_headers' => ['Kolom 1'],
        ])->assertOk();

        // Di lonceng Perti hanya boleh ada 1 notifikasi ringkas untuk Prodi ini (bukan 3 baris terpisah)
        $pertiBell = $this->actingAs($pertiUser)->getJson(route('notifications.index'));
        $pertiBell->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.title', 'Prodi Informatika Uji Perlu Divalidasi')
            ->assertJsonPath('notifications.0.status_badge', 'validation');

        $this->assertStringContainsString(
            '3 pengajuan (2 Dokumen LED & 1 Tabel LKPS)',
            (string) $pertiBell->json('notifications.0.message')
        );

        // Setelah Perti memvalidasi ketiganya, notifikasi validasi Prodi otomatis bersih (0 unread)
        foreach (Submission::query()->where('user_id', $prodiUser->id)->where('is_latest', true)->get() as $sub) {
            $this->actingAs($pertiUser)->post(route('perti.submissions.validate', $sub), [
                'status' => 'approved',
            ])->assertRedirect();
        }
        $this->actingAs($pertiUser)->postJson(route('perti.prodis.lkps.validate', [$prodi->id, '1.A.1']), [
            'status' => 'approved',
        ])->assertOk();

        $this->actingAs($pertiUser)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0)
            ->assertJsonCount(0, 'notifications');
    }

    public function test_admin_broadcast_sends_in_app_notifications_sends_emails_directly_and_displays_history(): void
    {
        Mail::fake();

        $adminUser = User::factory()->create([
            'name' => 'Administrator SILADATA',
            'email' => 'admin-uji@example.com',
            'role' => UserRole::Admin,
        ]);

        [$pertiUser, , $prodiUser] = $this->createPertiAndProdi();

        // Simulasikan adanya job lama SendBroadcastEmail yang sempat menggantung di tabel jobs
        if (Schema::hasTable('jobs')) {
            DB::table('jobs')->insert([
                'queue' => 'default',
                'payload' => json_encode(['displayName' => 'App\\Jobs\\SendBroadcastEmail']),
                'attempts' => 0,
                'reserved_at' => null,
                'available_at' => time(),
                'created_at' => time(),
            ]);
        }

        // Kirim khusus ke Prodi
        $this->actingAs($adminUser)
            ->post(route('admin.broadcast.send'), [
                'recipient_type' => 'prodi',
                'subject' => 'Batas Akhir Unggah LKPS',
                'message' => "Mohon lengkapi tabel sebelum Jumat.\nTerima kasih.",
            ])
            ->assertRedirect(route('admin.broadcast.index'))
            ->assertSessionHas('success');

        // Pastikan job lama SendBroadcastEmail otomatis dibersihkan
        if (Schema::hasTable('jobs')) {
            $this->assertSame(
                0,
                DB::table('jobs')->where('payload', 'like', '%SendBroadcastEmail%')->count()
            );
        }

        Mail::assertSent(BroadcastMail::class, 1);
        Mail::assertSent(BroadcastMail::class, function (BroadcastMail $mail) use ($prodiUser) {
            return $mail->hasTo($prodiUser->email)
                && $mail->subjectText === 'Batas Akhir Unggah LKPS';
        });

        $this->assertDatabaseHas('broadcast_logs', [
            'sender_id' => $adminUser->id,
            'recipient_type' => 'prodi',
            'subject' => 'Batas Akhir Unggah LKPS',
            'recipient_count' => 1,
            'email_queued_count' => 1,
        ]);

        // Prodi menerima notifikasi real-time di lonceng web, Perti & Admin tidak
        $prodiNotifs = $this->actingAs($prodiUser)->getJson(route('notifications.index'));
        $prodiNotifs->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.event_type', 'admin_broadcast')
            ->assertJsonPath('notifications.0.module_name', 'Pengumuman Admin')
            ->assertJsonPath('notifications.0.title', 'Batas Akhir Unggah LKPS');

        $this->actingAs($pertiUser)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->actingAs($adminUser)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        // Kirim ke Semua (Perti & Prodi)
        $this->actingAs($adminUser)
            ->post(route('admin.broadcast.send'), [
                'recipient_type' => 'all',
                'subject' => 'Pemeliharaan Sistem',
                'message' => 'Sistem akan diperbarui pukul 23:00 WIB.',
            ])
            ->assertRedirect(route('admin.broadcast.index'));

        Mail::assertSent(BroadcastMail::class, 3);
        Mail::assertSent(BroadcastMail::class, fn (BroadcastMail $mail) => $mail->hasTo($pertiUser->email) && $mail->subjectText === 'Pemeliharaan Sistem');
        Mail::assertSent(BroadcastMail::class, fn (BroadcastMail $mail) => $mail->hasTo($prodiUser->email) && $mail->subjectText === 'Pemeliharaan Sistem');

        $this->assertSame(2, BroadcastLog::query()->count());
        $this->actingAs($pertiUser)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'Pemeliharaan Sistem');

        // Halaman admin menampilkan tabel riwayat beserta filter
        $indexRes = $this->actingAs($adminUser)->get(route('admin.broadcast.index'));
        $indexRes->assertOk()
            ->assertSee('Riwayat Notifikasi Terkirim')
            ->assertSee('Batas Akhir Unggah LKPS')
            ->assertSee('Pemeliharaan Sistem');

        $filteredProdi = $this->actingAs($adminUser)->get(route('admin.broadcast.index', ['filter' => 'prodi']));
        $filteredProdi->assertOk()
            ->assertSee('Batas Akhir Unggah LKPS')
            ->assertDontSee('Pemeliharaan Sistem');
    }

    public function test_send_broadcast_email_automatically_retries_on_resend_rate_limit(): void
    {
        Sleep::fake();
        try {
            $attempts = 0;

            Mail::shouldReceive('to')
                ->twice()
                ->with('rikorizky20@gmail.com')
                ->andReturnSelf();

            Mail::shouldReceive('send')
                ->twice()
                ->andReturnUsing(function () use (&$attempts) {
                    $attempts++;
                    if ($attempts === 1) {
                        throw new \RuntimeException('450 4.7.1 Too many requests - rate limit exceeded');
                    }
                });

            $result = (new SendBroadcastEmail(
                'rikorizky20@gmail.com',
                'Pengumuman Uji Retry',
                'Isi pengumuman uji retry.'
            ))->handle();

            $this->assertTrue($result);
            $this->assertSame(2, $attempts);
            Sleep::assertSleptTimes(1);
        } finally {
            Sleep::fake(false);
        }
    }

    public function test_send_broadcast_email_logs_and_returns_false_after_delivery_failure(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('recipient@example.com')
            ->andReturnSelf();

        Mail::shouldReceive('send')
            ->once()
            ->andThrow(new \RuntimeException('SMTP unavailable'));

        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $message) => str_contains($message, 'recipient@example.com')
                && str_contains($message, 'SMTP unavailable'));

        $result = (new SendBroadcastEmail(
            'recipient@example.com',
            'Pengumuman Uji',
            'Isi pengumuman uji.'
        ))->handle();

        $this->assertFalse($result);
    }

    public function test_admin_can_delete_single_and_all_broadcast_history(): void
    {
        $adminUser = User::factory()->create([
            'name' => 'Administrator SILADATA',
            'email' => 'admin-hapus@example.com',
            'role' => UserRole::Admin,
        ]);

        $log1 = BroadcastLog::query()->create([
            'sender_id' => $adminUser->id,
            'recipient_type' => 'all',
            'subject' => 'Uji Hapus 1',
            'message' => 'Pesan 1',
            'recipient_count' => 5,
            'email_queued_count' => 5,
        ]);

        $this->assertSame($adminUser->id, $log1->sender->id);

        $log2 = BroadcastLog::query()->create([
            'sender_id' => $adminUser->id,
            'recipient_type' => 'prodi',
            'subject' => 'Uji Hapus 2',
            'message' => 'Pesan 2',
            'recipient_count' => 3,
            'email_queued_count' => 3,
        ]);

        $this->actingAs($adminUser)
            ->delete(route('admin.broadcast.destroy', $log1))
            ->assertRedirect(route('admin.broadcast.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('broadcast_logs', ['id' => $log1->id]);
        $this->assertDatabaseHas('broadcast_logs', ['id' => $log2->id]);

        $this->actingAs($adminUser)
            ->delete(route('admin.broadcast.destroy-all'), ['scope' => 'all'])
            ->assertRedirect(route('admin.broadcast.index'))
            ->assertSessionHas('success');

        $this->assertSame(0, BroadcastLog::query()->count());

        // Uji hapus berdasarkan rentang waktu (sisakan 7 hari & sisakan 30 hari)
        $logRecent = BroadcastLog::query()->create([
            'sender_id' => $adminUser->id,
            'recipient_type' => 'all',
            'subject' => 'Baru 2 Hari',
            'message' => 'Pesan baru',
            'recipient_count' => 1,
            'email_queued_count' => 1,
        ]);
        $logRecent->forceFill(['created_at' => now()->subDays(2)])->saveQuietly();

        $logTwoWeeks = BroadcastLog::query()->create([
            'sender_id' => $adminUser->id,
            'recipient_type' => 'all',
            'subject' => 'Lama 15 Hari',
            'message' => 'Pesan 15 hari',
            'recipient_count' => 1,
            'email_queued_count' => 1,
        ]);
        $logTwoWeeks->forceFill(['created_at' => now()->subDays(15)])->saveQuietly();

        $logTwoMonths = BroadcastLog::query()->create([
            'sender_id' => $adminUser->id,
            'recipient_type' => 'all',
            'subject' => 'Lama 45 Hari',
            'message' => 'Pesan 45 hari',
            'recipient_count' => 1,
            'email_queued_count' => 1,
        ]);
        $logTwoMonths->forceFill(['created_at' => now()->subDays(45)])->saveQuietly();

        // Sisakan 1 bulan terakhir -> 45 hari terhapus, 15 hari & 2 hari tetap ada
        $this->actingAs($adminUser)
            ->delete(route('admin.broadcast.destroy-all'), ['scope' => 'keep_30_days'])
            ->assertRedirect(route('admin.broadcast.index'));

        $this->assertDatabaseMissing('broadcast_logs', ['id' => $logTwoMonths->id]);
        $this->assertDatabaseHas('broadcast_logs', ['id' => $logTwoWeeks->id]);
        $this->assertDatabaseHas('broadcast_logs', ['id' => $logRecent->id]);

        // Sisakan 7 hari terakhir -> 15 hari terhapus, 2 hari tetap ada
        $this->actingAs($adminUser)
            ->delete(route('admin.broadcast.destroy-all'), ['scope' => 'keep_7_days'])
            ->assertRedirect(route('admin.broadcast.index'));

        $this->assertDatabaseMissing('broadcast_logs', ['id' => $logTwoWeeks->id]);
        $this->assertDatabaseHas('broadcast_logs', ['id' => $logRecent->id]);
    }
}
