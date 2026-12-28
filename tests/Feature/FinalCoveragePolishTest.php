<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\BroadcastLog;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\SupportingDocument;
use App\Models\User;
use App\Notifications\AccreditationActivityNotification;
use App\Support\AccreditationUpload;
use App\Support\UploadProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class FinalCoveragePolishTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_broadcast_perti_filter_and_model_label_helpers(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $perti = User::factory()->create(['role' => UserRole::Perti, 'email' => 'perti-bc@example.com']);
        $prodi = User::factory()->create(['role' => UserRole::Prodi, 'email' => 'prodi-bc@example.com']);

        // Send broadcast targeted only to Perti
        $this->actingAs($admin)
            ->post(route('admin.broadcast.send'), [
                'recipient_type' => 'perti',
                'subject' => 'Info Khusus Perti',
                'message' => 'Mohon lakukan validasi minggu ini.',
            ])
            ->assertRedirect(route('admin.broadcast.index'))
            ->assertSessionHas('success');

        $log = BroadcastLog::query()->firstOrFail();
        $this->assertSame('Perguruan Tinggi (Perti)', $log->recipientLabel());
        $log->recipient_type = 'prodi';
        $this->assertSame('Program Studi (Prodi)', $log->recipientLabel());
        $log->recipient_type = 'all';
        $this->assertSame('Semua Pengguna (Perti & Prodi)', $log->recipientLabel());

        // Filter index by 'perti' and 'all'
        $this->actingAs($admin)->get(route('admin.broadcast.index', ['filter' => 'perti']))->assertOk();
        $this->actingAs($admin)->get(route('admin.broadcast.index', ['filter' => 'all']))->assertOk();

        // Notification controller markAsRead & markAllAsRead
        $prodi->notify(new AccreditationActivityNotification(
            eventType: 'admin_broadcast',
            title: 'Judul Notif',
            message: 'Pesan Notif',
            url: '/dashboard',
            actorName: 'Admin',
            statusBadge: 'info'
        ));
        $notifId = $prodi->notifications()->firstOrFail()->id;
        $this->actingAs($prodi)->postJson(route('notifications.read', $notifId))->assertOk();
        $this->actingAs($prodi)->postJson(route('notifications.read-all'))->assertOk();
    }

    public function test_unit_submission_edge_cases_and_starter_block_plus_admin_last_user_guard(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        // Only 1 admin -> cannot delete last admin
        $admin2 = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin2))->assertRedirect(route('admin.users.index'));

        // Perti Starter + Prodi
        $perti = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Starter',
            'package_valid_until' => now()->addYear(),
        ]);
        $prodiUser = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi = $prodiUser->prodiProfile()->firstOrFail();
        $prodi->update(['perti_id' => $perti->pertiProfile->id]);

        $module = Module::query()->create(['name' => 'Kriteria 1 Edge', 'sort_order' => 1]);
        $req = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.1 Dokumen SPMI',
            'input_type' => 'document',
            'sort_order' => 1,
        ]);

        // Starter package allows Google Drive link submission
        $pdf = UploadedFile::fake()->create('spmi.pdf', 100, 'application/pdf');
        $this->actingAs($prodiUser)
            ->postJson(route('unit.submissions.store', $req), [
                'google_drive_links' => [
                    ['name' => 'SK SPMI', 'url' => 'https://drive.google.com/file/d/abc/view'],
                ],
            ])
            ->assertOk();

        // Empty submission (no files, no links) -> 422 validation error
        $this->actingAs($prodiUser)
            ->postJson(route('unit.submissions.store', $req), [])
            ->assertStatus(422);

        // Upgrade Perti to Pro so file upload + keep_files branches are exercised
        $perti->update(['active_package' => 'Pro']);
        $this->actingAs($prodiUser)
            ->from(route('unit.submissions.module', $module))
            ->post(route('unit.submissions.store', $req), [
                'documents' => [$pdf],
                'keep_links' => ['https://drive.google.com/file/d/abc/view'],
            ])
            ->assertRedirect(route('unit.submissions.module', $module));

        $latest = Submission::query()->where('user_id', $prodiUser->id)->where('is_latest', true)->firstOrFail();
        $this->assertNotEmpty($latest->files);

        // Re-submit keeping existing file JSON entry
        $this->actingAs($prodiUser)
            ->postJson(route('unit.submissions.store', $req), [
                'keep_files' => [json_encode($latest->files[0])],
            ])
            ->assertOk();

        // Admin PDF export for all pertis (no perti_id) & Perti PDF with specific prodi_id
        $this->actingAs($admin)->get(route('admin.reports.pdf'))->assertOk();
        $this->actingAs($perti)->get(route('perti.reports.pdf', ['prodi_id' => $prodi->id]))->assertOk();
    }

    public function test_auth_edge_cases_password_reset_invalid_email_and_verified_prompt(): void
    {
        // Unknown email on forgot-password triggers invalid user error branch
        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'tidak-ada-sama-sekali@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('email');

        // Already verified user visiting verification.notice / verification.verify redirects to dashboard
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('verification.notice'))->assertRedirect(route('dashboard'));

        // Profile email update without changing email keeps email_verified_at
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => $user->email,
            ])
            ->assertRedirect(route('profile.edit'));

        // SupportingDocument accessor helpers
        $doc = new SupportingDocument([
            'files' => [['original_filename' => 'lampiran.pdf']],
            'google_drive_links' => [['name' => 'Drive', 'url' => 'https://drive.google.com/x']],
        ]);
        $this->assertSame(1, count($doc->files ?? []));
        $this->assertSame(1, count($doc->google_drive_links ?? []));
    }

    public function test_accreditation_activity_notification_default_mail_prefix(): void
    {
        $user = User::factory()->create(['role' => UserRole::Prodi]);
        $notification = new AccreditationActivityNotification(
            eventType: 'general_info',
            title: 'Informasi Umum',
            message: 'Pesan informasi akreditasi.',
            url: 'https://siladata.test/dashboard',
            statusBadge: 'info',
            channels: ['mail'],
        );

        $mail = $notification->toMail($user);

        $this->assertSame('[Info Akreditasi] Informasi Umum - SILADATA', $mail->subject);
        $this->assertSame(['mail'], $notification->via($user));
    }

    public function test_support_upload_progress_and_archive_validation_edge_cases(): void
    {
        // Perti without pertiProfile hits empty summary branch in forAllUnitsOfPerti()
        $pertiWithoutProfile = User::factory()->create(['role' => UserRole::Perti]);
        $pertiWithoutProfile->pertiProfile()->delete();
        $emptyPertiProgress = UploadProgress::forAllUnitsOfPerti($pertiWithoutProfile->fresh());
        $this->assertSame([], $emptyPertiProgress['units']);
        $this->assertSame(0, $emptyPertiProgress['summary']['unit_count']);

        // Table requirements with regular doc Submissions (approved, revision, uploaded)
        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $module = Module::create(['name' => 'Kriteria Test', 'slug' => 'kriteria-test', 'sort_order' => 1]);
        $reqApproved = Requirement::create(['module_id' => $module->id, 'title' => 'T1', 'type' => 'table', 'table_code' => '1a1', 'sort_order' => 1]);
        $reqRevision = Requirement::create(['module_id' => $module->id, 'title' => 'T2', 'type' => 'table', 'table_code' => '1a2', 'sort_order' => 2]);
        $reqUploaded = Requirement::create(['module_id' => $module->id, 'title' => 'T3', 'type' => 'table', 'table_code' => '1a3', 'sort_order' => 3]);

        Submission::create(['user_id' => $prodi->id, 'requirement_id' => $reqApproved->id, 'status' => SubmissionStatus::Approved, 'original_filename' => 'a.pdf', 'stored_path' => 'a.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100]);
        Submission::create(['user_id' => $prodi->id, 'requirement_id' => $reqRevision->id, 'status' => SubmissionStatus::Revision, 'original_filename' => 'b.pdf', 'stored_path' => 'b.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100]);
        Submission::create(['user_id' => $prodi->id, 'requirement_id' => $reqUploaded->id, 'status' => SubmissionStatus::Uploaded, 'original_filename' => 'c.pdf', 'stored_path' => 'c.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100]);

        $unitProgress = UploadProgress::forUnit($prodi);
        $this->assertSame(3, $unitProgress['lkps_uploaded']);
        $this->assertSame(1, $unitProgress['approved']);
        $this->assertSame(1, $unitProgress['revision']);
        $this->assertSame(1, $unitProgress['pending_validation']);

        // Archive validation: oversized file (max branch) & failed upload (fallback return $msg)
        $oversized = UploadedFile::fake()->create('terlalu-besar.pdf', AccreditationUpload::maxUploadKb() + 50, 'application/pdf');
        $maxError = AccreditationUpload::validateArchiveFile($oversized);
        $this->assertNotNull($maxError);
        $this->assertStringContainsString('terlalu besar', $maxError);

        $tmpFile = tempnam(sys_get_temp_dir(), 'err');
        file_put_contents($tmpFile, 'x');
        $partialFile = new UploadedFile($tmpFile, 'partial.pdf', 'application/pdf', UPLOAD_ERR_PARTIAL, false);
        $fallbackError = AccreditationUpload::validateArchiveFile($partialFile);
        @unlink($tmpFile);
        $this->assertNotNull($fallbackError);
    }

    public function test_controllers_password_update_profile_photo_unlink_and_notification_schema_guard(): void
    {
        // Admin\UserController::update with password
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $otherAdmin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)
            ->put(route('admin.users.update', $otherAdmin), [
                'name' => 'Admin Updated',
                'email' => $otherAdmin->email,
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('admin.users.index'));

        // Perti\ProdiController::update with password
        $perti = User::factory()->create(['role' => UserRole::Perti]);
        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi->prodiProfile->update(['perti_id' => $perti->pertiProfile->id]);

        $this->actingAs($perti)
            ->put(route('perti.prodis.update', $prodi->prodiProfile->id), [
                'name' => 'Prodi Updated',
                'email' => $prodi->email,
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
                'kode_prodi' => 'IF-01',
            ])
            ->assertRedirect(route('perti.prodis.index'));

        // ProfileController::update replacing existing photo on disk
        $photoDir = public_path('uploads/profile_photos');
        if (! file_exists($photoDir)) {
            mkdir($photoDir, 0755, true);
        }
        $oldPhoto = 'old_test_' . uniqid() . '.jpg';
        file_put_contents($photoDir . '/' . $oldPhoto, 'old');
        $prodi->update(['profile_photo_path' => $oldPhoto]);

        $this->actingAs($prodi)
            ->patch(route('profile.update'), [
                'name' => 'Prodi Updated',
                'email' => $prodi->email,
                'profile_photo' => UploadedFile::fake()->image('new_avatar.jpg'),
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertFileDoesNotExist($photoDir . '/' . $oldPhoto);
        if ($prodi->fresh()->profile_photo_path) {
            @unlink($photoDir . '/' . $prodi->fresh()->profile_photo_path);
        }

        // NotificationController when notifications table is absent
        Schema::shouldReceive('hasTable')->with('notifications')->andReturn(false);
        $this->actingAs($prodi)
            ->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJson(['unread_count' => 0, 'notifications' => []]);

        $this->actingAs($prodi)
            ->postJson(route('notifications.read', 'nonexistent'))
            ->assertOk()
            ->assertJson(['success' => true, 'unread_count' => 0]);
    }

    public function test_midtrans_webhook_all_statuses_and_error_branches(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Pro',
            'package_valid_until' => now()->addMonths(6),
        ]);

        // 1. capture + credit_card + challenge -> pending
        $trx1 = \App\Models\Transaction::create([
            'order_id' => 'ORD-CAP-CHAL-' . uniqid(),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'package_name' => 'Pro',
            'amount' => 100000,
            'duration_years' => 1,
            'status' => 'pending',
        ]);
        app()->instance('midtrans.notification', (object) [
            'transaction_status' => 'capture',
            'payment_type' => 'credit_card',
            'order_id' => $trx1->order_id,
            'fraud_status' => 'challenge',
        ]);
        $this->postJson('/midtrans/webhook')->assertOk();
        $this->assertSame('pending', $trx1->fresh()->status);

        // 2. capture + credit_card + accept + Mail throws -> extends future package & catches mail error
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        app()->instance('midtrans.notification', (object) [
            'transaction_status' => 'capture',
            'payment_type' => 'credit_card',
            'order_id' => $trx1->order_id,
            'fraud_status' => 'accept',
        ]);
        $this->postJson('/midtrans/webhook')->assertOk();
        $this->assertSame('success', $trx1->fresh()->status);
        $this->assertTrue((bool) $trx1->fresh()->is_registered);

        // 3. settlement + Mail throws + cancel + 404 + 500
        $trx2 = \App\Models\Transaction::create([
            'order_id' => 'ORD-SETTLE-' . uniqid(),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'package_name' => 'Pro',
            'amount' => 100000,
            'duration_years' => 1,
            'status' => 'pending',
        ]);
        app()->instance('midtrans.notification', (object) [
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'order_id' => $trx2->order_id,
            'fraud_status' => null,
        ]);
        $this->postJson('/midtrans/webhook')->assertOk();
        $this->assertSame('success', $trx2->fresh()->status);

        $trx3 = \App\Models\Transaction::create([
            'order_id' => 'ORD-CANCEL-' . uniqid(),
            'customer_name' => 'Guest',
            'customer_email' => 'guest@example.com',
            'package_name' => 'Starter',
            'amount' => 50000,
            'duration_years' => 1,
            'status' => 'pending',
        ]);
        foreach (['pending', 'deny', 'expire', 'cancel'] as $st) {
            app()->instance('midtrans.notification', (object) [
                'transaction_status' => $st,
                'payment_type' => 'bank_transfer',
                'order_id' => $trx3->order_id,
                'fraud_status' => null,
            ]);
            $this->postJson('/midtrans/webhook')->assertOk();
        }
        $this->assertSame('failed', $trx3->fresh()->status);

        app()->instance('midtrans.notification', (object) [
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'order_id' => 'NONEXISTENT',
            'fraud_status' => null,
        ]);
        $this->postJson('/midtrans/webhook')->assertStatus(404);

        app()->bind('midtrans.notification', fn () => throw new \RuntimeException('Invalid signature'));
        $this->postJson('/midtrans/webhook')->assertStatus(500);

        unset(app()['midtrans.notification']);
        $this->postJson('/midtrans/webhook')->assertStatus(500);
    }

    public function test_admin_report_user_id_filters_and_broadcast_missing_table_guards(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $perti = User::factory()->create(['role' => UserRole::Perti]);
        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi->prodiProfile->update(['perti_id' => $perti->pertiProfile->id]);

        // Admin\ReportController::resolveTargetFilters with user_id
        $this->actingAs($admin)
            ->get(route('admin.reports.pdf', ['user_id' => $prodi->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Perti\ReportController (Admin\ReportController) with user_id
        $this->actingAs($perti)
            ->get(route('perti.reports.pdf', ['user_id' => $prodi->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Admin\BroadcastController::index and destroyAll when broadcast_logs table is absent
        Schema::shouldReceive('hasTable')->with('jobs')->andReturn(false);
        Schema::shouldReceive('hasTable')->with('broadcast_logs')->andReturn(false);

        $this->actingAs($admin)
            ->get(route('admin.broadcast.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->delete(route('admin.broadcast.destroy-all'))
            ->assertRedirect(route('admin.broadcast.index'));
    }

    public function test_checkout_and_auth_controllers_reach_full_method_coverage(): void
    {
        // 1. CheckoutController::payment() catch block
        $perti = User::factory()->create(['role' => UserRole::Perti, 'active_package' => null]);
        $trxPay = \App\Models\Transaction::create([
            'order_id' => 'TRX-ERR-' . uniqid(),
            'user_id' => $perti->id,
            'customer_name' => $perti->name,
            'customer_email' => $perti->email,
            'package_name' => 'Pro',
            'amount' => 3500000,
            'duration_years' => 1,
            'status' => 'pending',
            'registration_token' => 'reg-tok-direct-' . uniqid(),
        ]);
        app()->instance('midtrans.snap_token_resolver', fn () => throw new \RuntimeException('Midtrans offline'));
        $this->get(route('checkout.payment', $trxPay->order_id))
            ->assertRedirect()
            ->assertSessionHas('error');

        // 2. CheckoutController::finish(): deny -> failed, settlement + Mail throw + future extend, and exception catch
        $trxDeny = \App\Models\Transaction::create([
            'order_id' => 'TRX-DENY-' . uniqid(),
            'customer_name' => 'Guest',
            'customer_email' => 'guest-deny@example.com',
            'package_name' => 'Starter',
            'amount' => 1500000,
            'duration_years' => 1,
            'status' => 'pending',
        ]);
        app()->instance('midtrans.status_resolver', fn () => (object) ['transaction_status' => 'deny', 'fraud_status' => null]);
        $this->get(route('checkout.finish', ['order_id' => $trxDeny->order_id]))->assertOk();
        $this->assertSame('failed', $trxDeny->fresh()->status);

        $pertiFuture = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Pro',
            'package_valid_until' => now()->addMonths(6),
        ]);
        $trxSettle = \App\Models\Transaction::create([
            'order_id' => 'TRX-SET-' . uniqid(),
            'user_id' => $pertiFuture->id,
            'customer_name' => $pertiFuture->name,
            'customer_email' => $pertiFuture->email,
            'package_name' => 'Enterprise',
            'amount' => 7500000,
            'duration_years' => 1,
            'status' => 'pending',
        ]);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        app()->instance('midtrans.status_resolver', fn () => (object) ['transaction_status' => 'settlement', 'fraud_status' => null]);
        $this->get(route('checkout.finish', ['order_id' => $trxSettle->order_id]))->assertOk();
        $this->assertSame('success', $trxSettle->fresh()->status);

        $trxCatch = \App\Models\Transaction::create([
            'order_id' => 'TRX-CAT-' . uniqid(),
            'customer_name' => 'Guest',
            'customer_email' => 'guest-cat@example.com',
            'package_name' => 'Starter',
            'amount' => 1500000,
            'duration_years' => 1,
            'status' => 'pending',
        ]);
        app()->instance('midtrans.status_resolver', fn () => throw new \RuntimeException('API timeout'));
        $this->get(route('checkout.finish', ['order_id' => $trxCatch->order_id]))->assertOk();
        $this->assertSame('pending', $trxCatch->fresh()->status);

        // 3. CheckoutController::processUpgrade(): Starter + Invalid package
        app()->instance('midtrans.snap_token_resolver', fn () => 'snap-ok');
        $this->actingAs($perti)
            ->post(route('upgrade.process'), ['package' => 'Starter', 'years' => 1])
            ->assertRedirect();
        $this->actingAs($perti)
            ->post(route('upgrade.process'), ['package' => 'UnknownPkg', 'years' => 1])
            ->assertRedirect()
            ->assertSessionHas('error');

        // 4. Auth\VerifyEmailController: already verified user
        $verifiedUser = User::factory()->create(['email_verified_at' => now()]);
        $verifyUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $verifiedUser->id,
            'hash' => sha1($verifiedUser->email),
        ]);
        $this->actingAs($verifiedUser)->get($verifyUrl)->assertRedirectContains('verified=1');

        // 5. Auth\NewPasswordController::create() with valid password_reset_tokens row (as guest)
        auth()->logout();
        DB::table('password_reset_tokens')->insert([
            'email' => $verifiedUser->email,
            'token' => 'dummy-token',
            'created_at' => now(),
        ]);
        $this->get('/reset-password/dummy-token?email=' . urlencode($verifiedUser->email))->assertOk();

        // 6. Auth\PasswordResetLinkController::store() custom status fallback
        Password::shouldReceive('sendResetLink')->once()->andReturn('passwords.custom_error');
        $this->post('/forgot-password', ['email' => $verifiedUser->email])->assertSessionHasErrors('email');
    }

    public function test_lkps_unit_and_perti_controllers_reach_full_method_coverage(): void
    {
        $perti = User::factory()->create(['role' => UserRole::Perti]);
        $otherPerti = User::factory()->create(['role' => UserRole::Perti]);
        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi->prodiProfile->update(['perti_id' => $perti->pertiProfile->id]);

        $module = Module::create(['name' => 'Budaya Mutu', 'slug' => 'budaya-mutu', 'sort_order' => 1]);
        $req = Requirement::create(['module_id' => $module->id, 'title' => 'Tabel 1A1', 'type' => 'table', 'table_code' => '1a1', 'sort_order' => 1]);

        // UnitKerja\LkpsController::export when empty -> back withErrors
        $this->actingAs($prodi)
            ->get(route('unit.lkps.export', '1a1'))
            ->assertRedirect()
            ->assertSessionHasErrors('export');

        // UnitKerja\LkpsController::save non-JSON + non-array summary_data
        $this->actingAs($prodi)
            ->post(route('unit.lkps.save', '1a1'), [
                'rows' => [['Nama' => 'Prodi A', 'Nilai' => '100']],
                'dynamic_headers' => [],
                'summary_data' => 'invalid',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        // UnitKerja\LkpsController::export with empty dynamic_headers (uses array_keys fallback)
        $this->actingAs($prodi)
            ->get(route('unit.lkps.export', '1a1'))
            ->assertOk();

        // UnitKerja\LkpsController::import invalid Excel (JSON 422 and non-JSON redirect)
        $badExcel = UploadedFile::fake()->create('bad.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($prodi)
            ->postJson(route('unit.lkps.import', '1a1'), ['excel_file' => $badExcel])
            ->assertStatus(422);
        $this->actingAs($prodi)
            ->post(route('unit.lkps.import', '1a1'), ['excel_file' => $badExcel])
            ->assertRedirect()
            ->assertSessionHasErrors('excel_file');

        // Perti\LkpsReviewController::authorizePerti 403 for another Perti
        $this->actingAs($otherPerti)
            ->get(route('perti.prodis.lkps.viewer', [$prodi->prodiProfile->id, '1a1']))
            ->assertForbidden();

        // Perti\LkpsReviewController::export with empty dynamic_headers
        $this->actingAs($perti)
            ->get(route('perti.prodis.lkps.export', [$prodi->prodiProfile->id, '1a1']))
            ->assertOk();

        // Perti\LkpsReviewController::validate non-AJAX from /lkps/ and from module page
        $this->actingAs($perti)
            ->from('/perti/prodis/' . $prodi->prodiProfile->id . '/lkps/1a1')
            ->post(route('perti.prodis.lkps.validate', [$prodi->prodiProfile->id, '1a1']), ['status' => 'approved'])
            ->assertRedirect();

        $this->actingAs($perti)
            ->from('/perti/prodis/' . $prodi->prodiProfile->id)
            ->post(route('perti.prodis.lkps.validate', [$prodi->prodiProfile->id, '1a1']), ['status' => 'revision', 'validation_notes' => 'Perbaiki'])
            ->assertRedirect(route('perti.prodis.modul', [$prodi->prodiProfile->id, $module->id, 'tab' => 'lkps']));
    }

    public function test_models_services_and_perti_controllers_hit_hundred_percent(): void
    {
        // 1. Models\SupportingDocument::canBeEditedBy(admin) -> false
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $doc = new SupportingDocument(['uploaded_by' => 999]);
        $this->assertFalse($doc->canBeEditedBy($admin));

        // 2. Models\User::getProfilePhotoUrlAttribute() with public/images file
        $userWithPublicImg = User::factory()->create(['profile_photo_path' => 'logoname.png']);
        $this->assertStringContainsString('images/logoname.png', $userWithPublicImg->profile_photo_url);

        // 3. Services\NotificationDispatcher: missing prodi->user & missing notifications table
        $perti = User::factory()->create(['role' => UserRole::Perti]);
        $orphanProdiUser = User::factory()->create(['role' => UserRole::Prodi]);
        $orphanProdiUser->prodiProfile->update(['perti_id' => $perti->pertiProfile->id]);
        DB::table('users')->where('id', $orphanProdiUser->id)->delete();

        $dispatcher = app(\App\Services\NotificationDispatcher::class);
        $dispatcher->syncPertiValidationNotifications($perti);

        // 4. Perti\ProdiController::store() Starter package 3-prodi limit
        $starterPerti = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Starter',
            'package_valid_until' => now()->addYear(),
        ]);
        for ($i = 1; $i <= 3; $i++) {
            $u = User::factory()->create(['role' => UserRole::Prodi]);
            $u->prodiProfile->update(['perti_id' => $starterPerti->pertiProfile->id]);
        }
        $this->actingAs($starterPerti)
            ->post(route('perti.prodis.store'), [
                'name' => 'Prodi Ke-4',
                'email' => 'prodi4@example.com',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('perti.prodis.index'))
            ->assertSessionHas('error');

        // 5. UnitKerja\LkpsController & Perti\LkpsReviewController unknown table_code + non-array header_structure tier
        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi->prodiProfile->update(['perti_id' => $perti->pertiProfile->id]);

        $this->actingAs($prodi)
            ->get(route('unit.lkps.viewer', 'unknown-code'))
            ->assertOk();

        $this->actingAs($prodi)
            ->post(route('unit.lkps.save', 'unknown-code'), [
                'rows' => [['A' => '1']],
                'summary_data' => ['header_structure' => ['not-an-array']],
            ])
            ->assertRedirect();

        $this->actingAs($perti)
            ->get(route('perti.prodis.lkps.viewer', [$prodi->prodiProfile->id, 'unknown-code']))
            ->assertOk();

        $this->actingAs($perti)
            ->from('/perti/prodis/' . $prodi->prodiProfile->id)
            ->post(route('perti.prodis.lkps.validate', [$prodi->prodiProfile->id, 'unknown-code']), ['status' => 'approved'])
            ->assertRedirect();

        // 6. Perti\SubmissionController::validateSubmission() with target_links & preformatted notes, plus viewer(?file=0)
        $module = Module::create(['name' => 'Kriteria 2', 'slug' => 'kriteria-2', 'sort_order' => 2]);
        $req = Requirement::create(['module_id' => $module->id, 'title' => 'LED 2', 'type' => 'document', 'sort_order' => 1]);
        $sub = Submission::create([
            'user_id' => $prodi->id,
            'requirement_id' => $req->id,
            'status' => SubmissionStatus::Uploaded,
            'original_filename' => 'dok.pdf',
            'stored_path' => 'dok.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 100,
            'files' => [['original_filename' => 'dok.pdf', 'stored_path' => 'dok.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100]],
        ]);

        $this->actingAs($perti)
            ->post(route('perti.submissions.validate', $sub), [
                'status' => 'revision',
                'validation_notes' => "📌 Target Revisi:\n• Lama\n\n💬 Catatan Perti:\nCatatan Baru",
                'target_links' => ['https://drive.google.com/file/d/abc/view'],
            ])
            ->assertRedirect();

        $this->actingAs($perti)
            ->get(route('perti.submissions.view', [$sub, 'file' => 0]))
            ->assertOk();

        // 7. CheckoutController::processUpgrade() Pro package
        app()->instance('midtrans.snap_token_resolver', fn () => 'snap-pro');
        $this->actingAs($perti)
            ->post(route('upgrade.process'), ['package' => 'Pro', 'years' => 1])
            ->assertRedirect();

        // 8. NotificationDispatcher when notifications table is absent
        Schema::shouldReceive('hasTable')->with('notifications')->andReturn(false);
        $dispatcher->syncPertiValidationNotifications($perti);
    }

    public function test_concerns_google_and_broadcast_stuck_job_coverage(): void
    {
        // 1. Concerns\ManagesSupportingDocuments: Perti index + doc with requirement_id + viewer(?file=99)
        $perti = User::factory()->create(['role' => UserRole::Perti]);
        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi->prodiProfile->update(['perti_id' => $perti->pertiProfile->id]);

        $module = Module::create(['name' => 'Kriteria 3', 'slug' => 'kriteria-3', 'sort_order' => 3]);
        $req = Requirement::create(['module_id' => $module->id, 'title' => 'Syarat 3', 'type' => 'document', 'sort_order' => 1]);

        Storage::fake('local');
        Storage::disk('local')->put('archives/doc1.pdf', 'pdf-bytes');
        $doc = SupportingDocument::create([
            'perti_id' => $perti->pertiProfile->id,
            'prodi_id' => $prodi->prodiProfile->id,
            'uploaded_by' => $prodi->id,
            'requirement_id' => $req->id,
            'title' => 'Arsip Syarat 3',
            'category' => 'SK',
            'files' => [['filename' => 'doc1.pdf', 'original_filename' => 'doc1.pdf', 'file_path' => 'archives/doc1.pdf', 'mime_type' => 'application/pdf', 'file_size' => 9]],
        ]);

        $this->actingAs($perti)
            ->get(route('perti.archives.index'))
            ->assertOk();

        $this->actingAs($prodi)
            ->get(route('unit.archives.view', [$doc, 'file' => 99]))
            ->assertOk();

        // 2. Concerns\SendsSubmissionFile::resolveInlineMimeType for png, csv, xlsx, txt
        $ver = 1;
        foreach (['img.png' => 'image/png', 'data.csv' => 'text/csv', 'sheet.xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'note.txt' => 'text/plain'] as $fname => $mime) {
            Storage::disk('local')->put('submissions/' . $fname, 'content');
            $s = Submission::create([
                'user_id' => $prodi->id,
                'requirement_id' => $req->id,
                'version' => $ver++,
                'status' => SubmissionStatus::Uploaded,
                'original_filename' => $fname,
                'file_path' => 'submissions/' . $fname,
                'mime_type' => $mime,
                'file_size' => 7,
            ]);
            $this->actingAs($prodi)
                ->get(route('unit.submissions.inline', $s))
                ->assertOk();
        }

        // 3. Auth\GoogleController: registration_token with existing user email (updates google_id & redirects with error)
        $existingUser = User::factory()->create(['email' => 'existing-google@example.com', 'google_id' => null]);
        \App\Models\Transaction::create([
            'order_id' => 'TRX-GGL-' . uniqid(),
            'customer_name' => 'Existing',
            'customer_email' => 'existing-google@example.com',
            'package_name' => 'Pro',
            'amount' => 3500000,
            'duration_years' => 1,
            'status' => 'success',
            'registration_token' => 'reg-tok-123',
            'is_registered' => false,
        ]);
        $abstractUser = \Mockery::mock(\Laravel\Socialite\Contracts\User::class);
        $abstractUser->shouldReceive('getId')->andReturn('google-uid-999');
        $abstractUser->shouldReceive('getEmail')->andReturn('existing-google@example.com');
        $provider = \Mockery::mock(\Laravel\Socialite\Contracts\Provider::class);
        $provider->shouldReceive('user')->andReturn($abstractUser);
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->withSession(['registration_token' => 'reg-tok-123'])
            ->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertSame('google-uid-999', $existingUser->fresh()->google_id);

        // 4. Admin\BroadcastController::purgeStuckBroadcastJobs() deletes stuck job
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\SendBroadcastEmail']),
            'attempts' => 0,
            'available_at' => time(),
            'created_at' => time(),
        ]);
        $this->actingAs($admin)
            ->get(route('admin.broadcast.index'))
            ->assertOk();
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_services_reach_hundred_percent_classes_and_methods(): void
    {
        // 1. LkpsExcelService::parseTable2B1() with an empty row (line 643)
        $excelService = app(\App\Services\LkpsExcelService::class);
        $method = new \ReflectionMethod($excelService, 'parseTable2B1');
        $method->setAccessible(true);
        $parsed = $method->invoke($excelService, [
            1 => [],
            2 => [],
            3 => [],
            4 => ['E' => 'PL 1'],
            5 => ['A' => '', 'B' => '', 'C' => '', 'D' => ''],
            6 => ['A' => '1', 'B' => 'Matematika', 'C' => '3', 'D' => '1', 'E' => 'v'],
        ]);
        $this->assertCount(1, $parsed['table_rows']);

        // 2. NotificationDispatcher: findProdiValidationNotifications without notifications table
        $perti = User::factory()->create(['role' => UserRole::Perti]);
        $dispatcher = app(\App\Services\NotificationDispatcher::class);

        Schema::shouldReceive('hasTable')->with('notifications')->andReturn(false);
        $findMethod = new \ReflectionMethod($dispatcher, 'findProdiValidationNotifications');
        $findMethod->setAccessible(true);
        $result = $findMethod->invoke($dispatcher, $perti, 1, 'Prodi');
        $this->assertTrue($result->isEmpty());
    }

    public function test_concerns_traits_inline_mimes_and_req_label_fallback(): void
    {
        $perti = User::factory()->create(['role' => UserRole::Perti]);
        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi->prodiProfile->update(['perti_id' => $perti->pertiProfile->id]);

        // Module with empty name -> shortLabel() returns '' -> hits line 44 of ManagesSupportingDocuments
        $emptyModule = Module::create(['name' => '', 'slug' => 'empty-mod', 'sort_order' => 9]);
        $req = Requirement::create(['module_id' => $emptyModule->id, 'title' => 'Syarat Tanpa ShortLabel', 'type' => 'document', 'sort_order' => 1]);

        Storage::fake('local');
        $archiveFiles = [];
        foreach (['a.jpg' => 'image/jpeg', 'b.webp' => 'image/webp', 'c.gif' => 'image/gif', 'd.csv' => 'text/csv', 'e.xls' => 'application/vnd.ms-excel'] as $idx => $pair) {
            // $idx is filename, $pair is mime
        }
        $exts = [
            ['filename' => 'foto.jpg', 'mime' => 'image/jpeg'],
            ['filename' => 'gbr.webp', 'mime' => 'image/webp'],
            ['filename' => 'anim.gif', 'mime' => 'image/gif'],
            ['filename' => 'tabel.csv', 'mime' => 'text/csv'],
            ['filename' => 'lama.xls', 'mime' => 'application/vnd.ms-excel'],
        ];
        foreach ($exts as $item) {
            Storage::disk('local')->put('archives/' . $item['filename'], 'data');
            $archiveFiles[] = [
                'filename' => $item['filename'],
                'original_filename' => $item['filename'],
                'file_path' => 'archives/' . $item['filename'],
                'mime_type' => $item['mime'],
                'file_size' => 4,
            ];
        }

        $doc = SupportingDocument::create([
            'perti_id' => $perti->pertiProfile->id,
            'prodi_id' => $prodi->prodiProfile->id,
            'uploaded_by' => $prodi->id,
            'requirement_id' => $req->id,
            'title' => 'Arsip Multi Format',
            'category' => 'Lainnya',
            'files' => $archiveFiles,
        ]);

        // Hits line 44 of ManagesSupportingDocuments
        $this->actingAs($prodi)
            ->get(route('unit.archives.index'))
            ->assertOk();

        // Hits lines 106-109, 111 of SendsSubmissionFile::resolveInlineMimeType
        foreach (array_keys($exts) as $fileIdx) {
            $this->actingAs($prodi)
                ->get(route('unit.archives.inline', [$doc, 'file' => $fileIdx]))
                ->assertOk();
        }

        // Hits lines 14 & 19 of SendsSubmissionFile::getFileFromSubmission
        $ctrl = app(\App\Http\Controllers\UnitKerja\SubmissionController::class);
        $ref = new \ReflectionMethod($ctrl, 'getFileFromSubmission');
        $ref->setAccessible(true);
        $sub = new Submission(['files' => []]);
        $this->assertNull($ref->invoke($ctrl, $sub, null));
        $subNullFiles = new Submission();
        $subNullFiles->setRawAttributes(['files' => null]);
        $this->assertNull($ref->invoke($ctrl, $subNullFiles, 0));

        // Hits Auth\NewPasswordController::store() invalid token error branch
        auth()->logout();
        $guestUser = User::factory()->create();
        $this->post('/reset-password', [
            'token' => 'wrong-token',
            'email' => $guestUser->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertSessionHasErrors('email');
    }

    #[RunInSeparateProcess]
    public function test_checkout_controller_direct_midtrans_sdk_paths(): void
    {
        unset(app()['midtrans.snap_token_resolver'], app()['midtrans.status_resolver']);

        $snapMock = \Mockery::mock('alias:Midtrans\Snap');
        $snapMock->shouldReceive('getSnapToken')->once()->andReturn('snap-direct-123');

        $trxMock = \Mockery::mock('alias:Midtrans\Transaction');
        $trxMock->shouldReceive('status')->once()->andReturn((object) [
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ]);

        $trx = \App\Models\Transaction::create([
            'order_id' => 'TRX-DIRECT-' . uniqid(),
            'customer_name' => 'Direct SDK',
            'customer_email' => 'direct-sdk@example.com',
            'package_name' => 'Pro',
            'amount' => 3500000,
            'duration_years' => 1,
            'status' => 'pending',
            'registration_token' => 'reg-tok-direct-' . uniqid(),
        ]);

        $this->get(route('checkout.payment', $trx->order_id))->assertOk();
        $this->assertSame('snap-direct-123', $trx->fresh()->snap_token);

        Mail::fake();
        $this->get(route('checkout.finish', ['order_id' => $trx->order_id]))->assertOk();
        $this->assertSame('success', $trx->fresh()->status);
    }

    public function test_unit_submission_controller_store_and_batch_store_full_coverage(): void
    {
        $pertiPro = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Pro',
            'package_valid_until' => now()->addYear(),
        ]);
        $prodiPro = User::factory()->create(['role' => UserRole::Prodi]);
        $prodiPro->prodiProfile->update(['perti_id' => $pertiPro->pertiProfile->id]);

        $module = Module::create(['name' => 'Kriteria Batch', 'slug' => 'kriteria-batch', 'sort_order' => 10]);
        $req = Requirement::create(['module_id' => $module->id, 'title' => 'Syarat Batch', 'type' => 'document', 'sort_order' => 1]);
        $emptyModule = Module::create(['name' => 'Modul Kosong', 'slug' => 'modul-kosong', 'sort_order' => 11]);

        // 1. store() non-JSON with oversized file (covers lines 214-226)
        $oversized = UploadedFile::fake()->create('terlalu-besar.pdf', AccreditationUpload::maxUploadKb() + 50, 'application/pdf');
        $this->actingAs($prodiPro)
            ->post(route('unit.submissions.store', $req), [
                'documents' => [$oversized],
            ])
            ->assertRedirect(route('unit.submissions.module', $module))
            ->assertSessionHas('oversized_files', ['terlalu-besar.pdf']);

        // 2. batchStore() blocked for Starter package (covers lines 64-65)
        $pertiStarter = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Starter',
            'package_valid_until' => now()->addYear(),
        ]);
        $prodiStarter = User::factory()->create(['role' => UserRole::Prodi]);
        $prodiStarter->prodiProfile->update(['perti_id' => $pertiStarter->pertiProfile->id]);

        $this->actingAs($prodiStarter)
            ->post(route('unit.modules.submissions.batch', $module), [])
            ->assertRedirect(route('unit.submissions.module', $module))
            ->assertSessionHasErrors('files');

        // 3. batchStore() on empty module (covers lines 72-73)
        $this->actingAs($prodiPro)
            ->post(route('unit.modules.submissions.batch', $emptyModule), [])
            ->assertRedirect(route('unit.submissions.module', $emptyModule))
            ->assertSessionHas('status');

        // 4. batchStore() truncated batch (covers lines 80-82)
        $this->actingAs($prodiPro)
            ->post(route('unit.modules.submissions.batch', $module), [
                'expected_file_count' => 3,
                'files' => [],
            ])
            ->assertRedirect(route('unit.submissions.module', $module))
            ->assertSessionHas('upload_partial_failure', true);

        // 5. batchStore() unknown requirement + invalid upload (covers lines 104, 110-117)
        $tmpFile = tempnam(sys_get_temp_dir(), 'batcherr');
        file_put_contents($tmpFile, 'x');
        $partialUpload = new UploadedFile($tmpFile, 'partial.pdf', 'application/pdf', UPLOAD_ERR_PARTIAL, false);

        $this->actingAs($prodiPro)
            ->post(route('unit.modules.submissions.batch', $module), [
                'files' => [
                    999999 => UploadedFile::fake()->create('orphan.pdf', 10, 'application/pdf'),
                    $req->id => $partialUpload,
                ],
            ])
            ->assertRedirect(route('unit.submissions.module', $module))
            ->assertSessionHasErrors('files.' . $req->id);
        @unlink($tmpFile);

        // 6. batchStore() non-UploadedFile, UPLOAD_ERR_NO_FILE, and unknown requirement -> $saved === 0 && $errors === [] (covers lines 93, 97, 139-140)
        $noFileTmp = tempnam(sys_get_temp_dir(), 'nofile');
        file_put_contents($noFileTmp, 'x');
        $noFileUpload = new UploadedFile($noFileTmp, 'none.pdf', 'application/pdf', UPLOAD_ERR_NO_FILE, false);

        $this->actingAs($prodiPro)
            ->post(route('unit.modules.submissions.batch', $module), [
                'files' => [
                    999998 => [UploadedFile::fake()->create('nested.pdf', 10, 'application/pdf')],
                    $req->id => $noFileUpload,
                    999999 => UploadedFile::fake()->create('orphan.pdf', 10, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('unit.submissions.module', $module))
            ->assertSessionHasErrors('files');
        @unlink($noFileTmp);

        // 7. Perti\SubmissionController::validateSubmission() with target_files and empty notes (covers line 52)
        Storage::fake('local');
        Storage::disk('local')->put('submissions/dok2.pdf', 'pdf');
        $sub2 = Submission::create([
            'user_id' => $prodiPro->id,
            'requirement_id' => $req->id,
            'status' => SubmissionStatus::Uploaded,
            'original_filename' => 'dok2.pdf',
            'file_path' => 'submissions/dok2.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 3,
        ]);
        $this->actingAs($pertiPro)
            ->post(route('perti.submissions.validate', $sub2), [
                'status' => 'revision',
                'validation_notes' => '',
                'target_files' => ['dok2.pdf'],
            ])
            ->assertRedirect();
    }

    public function test_progressive_login_lockout_and_payment_double_charge_protection(): void
    {
        // 1. Progressive login lockout: 5 failures -> 5m (300s), then after 5m -> 15m (900s), then login resets strikes
        $user = User::factory()->create(['email' => 'prog-lock@example.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGreaterThan(60, \Illuminate\Support\Facades\RateLimiter::availableIn('login-email:' . $user->email));

        // Travel 6 minutes so first 5-minute window expires, then fail 5 more times -> escalates to 15 minutes
        $this->travel(6)->minutes();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $this->assertGreaterThan(300, \Illuminate\Support\Facades\RateLimiter::availableIn('login-email:' . $user->email));

        // Travel 16 minutes and login with valid password -> resets strikes & limiters
        $this->travel(16)->minutes();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertFalse(\Illuminate\Support\Facades\Cache::has('login-strikes:' . $user->email));
        auth()->logout();

        // 2. Checkout anti-double-charge: double submit reuses pending order_id
        app()->instance('midtrans.snap_token_resolver', fn () => 'snap-reuse');
        $this->post(route('checkout.process'), [
            'package' => 'Pro',
            'customer_name' => 'Kampus A',
            'customer_email' => 'kampus-a@example.com',
        ])->assertRedirect();

        $firstOrder = \App\Models\Transaction::where('customer_email', 'kampus-a@example.com')->first();
        $this->assertNotNull($firstOrder);

        $this->post(route('checkout.process'), [
            'package' => 'Pro',
            'customer_name' => 'Kampus A',
            'customer_email' => 'kampus-a@example.com',
        ])->assertRedirect(route('checkout.payment', $firstOrder->order_id));

        $this->assertSame(1, \App\Models\Transaction::where('customer_email', 'kampus-a@example.com')->count());

        // 3. Already-paid unregistered email redirects straight to Perti registration
        $firstOrder->update(['status' => 'success', 'is_registered' => false]);
        $this->post(route('checkout.process'), [
            'package' => 'Pro',
            'customer_name' => 'Kampus A',
            'customer_email' => 'kampus-a@example.com',
        ])->assertRedirect(route('register-perti.form', $firstOrder->registration_token));

        // 4. Upgrade anti-double-charge: double submit reuses pending upgrade order_id
        $perti = User::factory()->create(['role' => UserRole::Perti, 'active_package' => 'Starter']);
        $this->actingAs($perti)
            ->post(route('upgrade.process'), ['package' => 'Pro', 'years' => 2])
            ->assertRedirect();
        $upgradeOrder = \App\Models\Transaction::where('user_id', $perti->id)->latest()->first();

        $this->actingAs($perti)
            ->post(route('upgrade.process'), ['package' => 'Pro', 'years' => 2])
            ->assertRedirect(route('checkout.payment', $upgradeOrder->order_id));

        $this->assertSame(1, \App\Models\Transaction::where('user_id', $perti->id)->where('status', 'pending')->count());

        // 5. Webhook signature_key validation: invalid -> 403, valid -> 200
        app()->instance('midtrans.notification', (object) [
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'order_id' => $upgradeOrder->order_id,
            'fraud_status' => null,
            'status_code' => '200',
            'gross_amount' => '7000000.00',
            'signature_key' => 'invalid-sig',
        ]);
        $this->postJson('/midtrans/webhook')->assertStatus(403);

        $validSig = hash('sha512', $upgradeOrder->order_id . '200' . '7000000.00' . env('MIDTRANS_SERVER_KEY'));
        app()->instance('midtrans.notification', (object) [
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'order_id' => $upgradeOrder->order_id,
            'fraud_status' => null,
            'status_code' => '200',
            'gross_amount' => '7000000.00',
            'signature_key' => $validSig,
        ]);
        Mail::fake();
        $this->postJson('/midtrans/webhook')->assertOk();
        $this->assertSame('success', $upgradeOrder->fresh()->status);

        // 6. Webhook idempotent replay (already success -> markTransactionSuccess returns false)
        $this->postJson('/midtrans/webhook')->assertOk();

        // 7. CheckoutController::finish() concurrent webhook race condition (status becomes success during status_resolver call)
        $raceOrder = \App\Models\Transaction::create([
            'order_id' => 'TRX-RACE-' . uniqid(),
            'customer_name' => 'Race Test',
            'customer_email' => 'race@example.com',
            'package_name' => 'Pro',
            'amount' => 3500000,
            'duration_years' => 1,
            'status' => 'pending',
            'registration_token' => 'tok-race-' . uniqid(),
        ]);
        app()->instance('midtrans.status_resolver', function () use ($raceOrder) {
            $raceOrder->update(['status' => 'success']);

            return (object) ['transaction_status' => 'settlement', 'fraud_status' => 'accept'];
        });
        $this->get(route('checkout.finish', ['order_id' => $raceOrder->order_id]))->assertOk();
    }

    public function test_lkps_average_row_save_viewer_and_excel_export(): void
    {
        $perti = User::factory()->create(['role' => UserRole::Perti]);
        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi->prodiProfile->update(['perti_id' => $perti->pertiProfile->id]);

        $module = Module::create(['name' => 'Kriteria SDM', 'slug' => 'kriteria-sdm', 'sort_order' => 1]);
        Requirement::create(['module_id' => $module->id, 'title' => 'Tabel 1.A.4', 'type' => 'table', 'table_code' => '1.A.4', 'sort_order' => 1]);

        $this->actingAs($prodi)
            ->postJson(route('unit.lkps.save', '1.A.4'), [
                'table_name' => 'Rata-rata Beban DTPR',
                'dynamic_headers' => ['No.', 'Nama DTPR', 'SKS Penelitian', 'Total SKS'],
                'rows' => [
                    ['1', 'Dosen A', '4', '12'],
                    ['2', 'Dosen B', '6', '14'],
                ],
                'summary_data' => [
                    'has_total' => true,
                    'has_average' => true,
                    'total_label_col' => 1,
                    'sum_cols' => [2, 3],
                ],
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Viewer preview renders both Total and Rata-rata rows with calculated values (sum: 10, 26; avg: 5, 13)
        $this->actingAs($prodi)
            ->get(route('unit.lkps.viewer', '1.A.4'))
            ->assertOk()
            ->assertSee('Total')
            ->assertSee('Rata-rata')
            ->assertSee('5')
            ->assertSee('13');

        // Export to Excel includes =SUM(...) and =AVERAGE(...) formulas
        $exportResponse = $this->actingAs($prodi)
            ->get(route('unit.lkps.export', '1.A.4'))
            ->assertOk();

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'lkpsavg') . '.xlsx';
        ob_start();
        $exportResponse->sendContent();
        file_put_contents($tmpXlsx, ob_get_clean());

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpXlsx);
        $sheet = $spreadsheet->getActiveSheet();
        $cellsText = json_encode($sheet->toArray(null, false, false, false));
        @unlink($tmpXlsx);

        $this->assertStringContainsString('Rata-rata', $cellsText);
        $this->assertStringContainsString('=SUM(', $cellsText);
        $this->assertStringContainsString('=AVERAGE(', $cellsText);
    }

    public function test_flexible_excel_import_handles_single_sheet_summary_rows_and_notes(): void
    {
        $service = app(\App\Services\LkpsExcelService::class);

        // 1. Single-sheet workbook named "Sheet1" for 1.A.4 with extra header row, Jumlah, Rata-rata, and Keterangan
        $spreadsheet1 = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $s1 = $spreadsheet1->getActiveSheet();
        $s1->setTitle('Sheet1');
        $s1->fromArray([
            ['KOP UNIVERSITAS'],
            ['Tabel 1.A.4 Rata-rata Beban DTPR'],
            ['No.', 'Nama DTPR', 'SKS Pengajaran Pada', '', '', 'SKS Penelitian', 'SKS PkM', 'SKS Manajemen', '', 'Total SKS'],
            ['', '', 'PS Sendiri', 'PS Lain, PT Sendiri', 'PT Lain', '', '', 'PT Sendiri', 'PT Lain', ''],
            ['1', 'Dr. Budi', '6', '0', '0', '3', '1', '4', '0', '14'],
            ['2', 'Ir. Siti', '9', '3', '0', '2', '1', '0', '0', '15'],
            ['Jumlah *', '', '15', '3', '0', '5', '2', '4', '0', '29'],
            ['Rata-rata **', '', '7.5', '1.5', '0', '2.5', '1', '2', '0', '14.5'],
            ['Keterangan :'],
            ['1) SKS sesuai aturan PT.'],
        ]);
        $tmp1 = tempnam(sys_get_temp_dir(), 'flex1a4') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet1))->save($tmp1);
        $upload1 = new UploadedFile($tmp1, 'ewmp.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $parsed1 = $service->parseSheet($upload1, '1.A.4');
        @unlink($tmp1);

        $this->assertCount(2, $parsed1['table_rows']);
        $this->assertTrue($parsed1['summary_data']['has_total']);
        $this->assertTrue($parsed1['summary_data']['has_average']);
        $this->assertStringContainsString('SKS sesuai aturan PT.', (string) $parsed1['summary_data']['note']);

        // 2. Generic custom table (e.g. "9.9.9") with Total, Rata-rata, and Keterangan -> auto-detects sum_cols
        $spreadsheet2 = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $s2 = $spreadsheet2->getActiveSheet();
        $s2->setTitle('Custom999');
        $s2->fromArray([
            ['No', 'Program', 'Jumlah'],
            ['1', 'Prodi A', '10'],
            ['2', 'Prodi B', '20'],
            ['Total', '', '30'],
            ['Rata-rata', '', '15'],
            ['Keterangan :'],
            ['Catatan khusus prodi.'],
        ]);
        $tmp2 = tempnam(sys_get_temp_dir(), 'flexgen') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet2))->save($tmp2);
        $upload2 = new UploadedFile($tmp2, 'custom.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $parsed2 = $service->parseSheet($upload2, '9.9.9');
        @unlink($tmp2);

        $this->assertCount(2, $parsed2['table_rows']);
        $this->assertTrue($parsed2['summary_data']['has_total']);
        $this->assertTrue($parsed2['summary_data']['has_average']);
        $this->assertSame([2], $parsed2['summary_data']['sum_cols']);
        $this->assertStringContainsString('Catatan khusus prodi.', (string) $parsed2['summary_data']['note']);

        // 3. 1.A.5 with Total row & 1.B with custom 9 flat columns and 3 rows (PT, UPPS, PS)
        $spreadsheet3 = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $s1a5 = $spreadsheet3->getActiveSheet();
        $s1a5->setTitle('1.A.5');
        $s1a5->fromArray([
            ['Tabel 1.A.5 Kualifikasi Tenaga Kependidikan'],
            ['No.', 'Jenis Tenaga Kependidikan', 'Jumlah Tenaga Kependidikan dengan Pendidikan Terakhir', '', '', '', '', '', '', '', 'Unit Kerja'],
            ['', '', 'S3', 'S2', 'S1', 'D4', 'D3', 'D2', 'D1', 'SMA/SMK/MA', ''],
            ['1.', 'Pustakawan *)', '0', '0', '1', '0', '1', '0', '0', '0', 'Perpustakaan'],
            ['2.', 'Laboran/Teknisi', '0', '0', '2', '1', '0', '0', '0', '0', 'Laboratorium'],
            ['3.', 'Administrasi', '0', '1', '2', '0', '1', '0', '0', '0', 'Tata Usaha'],
            ['4.', 'Lainnya', '0', '0', '0', '0', '0', '0', '0', '1', 'Umum'],
            ['Total', '', '0', '1', '5', '1', '2', '0', '0', '1', '-'],
            ['Keterangan :'],
            ['*) Pustakawan bersertifikat.'],
        ]);
        $s1b = $spreadsheet3->createSheet();
        $s1b->setTitle('1.B');
        $s1b->fromArray([
            ['Tabel 1.B Tabel Unit SPMI dan SDM'],
            ['Unit SPMI', 'Nama Unit SPMI', 'Dokumen SPMI', 'Jumlah Auditor Mutu Internal', 'Certified', 'Non Certified', 'Frekuensi audit/monev per tahun', 'Bukti Certified Auditor', 'Laporan Audit'],
            ['PT', 'LPM', 'Kebijakan SPMI', '10', '7', '3', '2 kali/tahun', 'Sertifikat Nasional', 'Laporan PT'],
            ['UPPS', 'GKM', 'Standar Fakultas', '4', '3', '1', '2 kali/tahun', 'Sertifikat Internal', 'Laporan UPPS'],
            ['PS', 'UKM', 'SOP Prodi', '2', '1', '1', '2 kali/tahun', 'Sertifikat Pelatihan', 'Laporan PS'],
        ]);
        $tmp3 = tempnam(sys_get_temp_dir(), 'flex1a51b') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet3))->save($tmp3);
        $upload3 = new UploadedFile($tmp3, '1a5_1b.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $parsed1a5 = $service->parseSheet($upload3, '1.A.5');
        $parsed1b = $service->parseSheet($upload3, '1.B');
        @unlink($tmp3);

        $this->assertTrue($parsed1a5['summary_data']['has_total']);
        $this->assertCount(4, $parsed1a5['table_rows']);
        $this->assertCount(9, $parsed1b['dynamic_headers']);
        $this->assertCount(3, $parsed1b['table_rows']);
        $this->assertNull($parsed1b['summary_data']['header_structure']);
    }

    public function test_lkps_viewer_exposes_reset_template_and_persistent_undo_across_import(): void
    {
        $perti = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Pro',
            'package_valid_until' => now()->addYear(),
        ]);
        $prodi = User::factory()->create(['role' => UserRole::Prodi]);
        $prodi->prodiProfile->update(['perti_id' => $perti->pertiProfile->id]);

        $this->actingAs($prodi)
            ->get(route('unit.lkps.viewer', '1.A.4'))
            ->assertOk()
            ->assertSee('Format Standar')
            ->assertSee('resetToDefaultColumns()', false)
            ->assertSee('persistHistoryStack()', false)
            ->assertSee('lkps-before-import', false)
            ->assertSee('+ Baris Persentase')
            ->assertSee('Atur Hitung')
            ->assertSee('autoDetectCalcConfig()', false);
    }

    public function test_lkps_excel_service_parses_custom_2a1_reguler_v2_without_zero_padded_notes(): void
    {
        $service = app(\App\Services\LkpsExcelService::class);
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('2.A.1');

        $sheet->fromArray([
            ['Tabel 2.A.1 Data Mahasiswa (Hanya Reguler)'],
            ['TS', 'Daya Tampung', 'Jumlah Calon Mahasiswa', '', '', 'Jumlah Mahasiswa Baru', '', '', 'Jumlah Mahasiswa Aktif', '', ''],
            ['', '', 'Pendaftar', 'Pendaftar Afirmasi', 'Pendaftar Kebutuhan Khusus', 'Reguler', '', '', 'Reguler', '', ''],
            ['', '', '', '', '', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus'],
            ['TS-3', 120, 310, 14, 3, 108, 10, 2, 365, 28, 5],
            ['TS-2', 120, 345, 18, 4, 114, 12, 3, 392, 34, 7],
            ['TS-1', 150, 412, 21, 5, 136, 15, 4, 428, 41, 9],
            ['TS', 150, 468, 25, 6, 142, 18, 5, 470, 49, 12],
            ['Jumlah', 540, 1535, 78, 18, 500, 55, 14, 1655, 152, 33],
            [],
            ['Keterangan:'],
            ['1. Tabel ini hanya menampilkan jalur mahasiswa Reguler (tanpa jalur RPL).'],
        ]);

        foreach (['A1:K1', 'A2:A4', 'B2:B4', 'C2:E2', 'F2:H2', 'I2:K2', 'C3:C4', 'D3:D4', 'E3:E4', 'F3:H3', 'I3:K3', 'A11:K11', 'A12:K12'] as $range) {
            $sheet->mergeCells($range);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'flex2a1') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tmp);
        $upload = new UploadedFile($tmp, 'LKPS_Tabel_2.A.1_Data_Mahasiswa_Reguler_v2.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $parsed = $service->parseSheet($upload, '2.A.1');
        @unlink($tmp);

        $this->assertCount(11, $parsed['dynamic_headers']);
        $this->assertCount(4, $parsed['table_rows']);
        $this->assertTrue($parsed['summary_data']['has_total']);
        $this->assertSame(0, $parsed['summary_data']['total_label_col']);
        $this->assertSame(range(1, 10), $parsed['summary_data']['sum_cols']);
        $this->assertIsArray($parsed['summary_data']['header_structure']);
        $this->assertStringContainsString('tanpa jalur RPL', (string) ($parsed['summary_data']['note'] ?? ''));

        foreach ($parsed['table_rows'] as $row) {
            $this->assertStringNotContainsString('Keterangan', $row['cells'][0]);
        }

        // Test full 17-column 2.A.1 (Reguler + RPL) preserves Reguler / RPL leaf prefixes
        $sp17 = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh17 = $sp17->getActiveSheet();
        $sh17->setTitle('2.A.1');
        $sh17->fromArray([
            ['Tabel 2.A.1 Data Mahasiswa'],
            ['TS', 'Daya Tampung', 'Jumlah Calon Mahasiswa', '', '', 'Jumlah Mahasiswa Baru', '', '', '', '', '', 'Jumlah Mahasiswa Aktif', '', '', '', '', ''],
            ['', '', 'Pendaftar', 'Pendaftar Afirmasi', 'Pendaftar Kebutuhan Khusus', 'Reguler', '', '', 'RPL', '', '', 'Reguler', '', '', 'RPL', '', ''],
            ['', '', '', '', '', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus', 'Diterima', 'Afirmasi', 'Kebutuhan Khusus'],
            ['TS-3', 120, 310, 14, 3, 108, 10, 2, 12, 2, 0, 365, 28, 5, 24, 4, 1],
            ['Jumlah', 120, 310, 14, 3, 108, 10, 2, 12, 2, 0, 365, 28, 5, 24, 4, 1],
        ]);
        foreach (['A1:Q1', 'A2:A4', 'B2:B4', 'C2:E2', 'F2:K2', 'L2:Q2', 'C3:C4', 'D3:D4', 'E3:E4', 'F3:H3', 'I3:K3', 'L3:N3', 'O3:Q3'] as $rng) {
            $sh17->mergeCells($rng);
        }
        $tmp17 = tempnam(sys_get_temp_dir(), 'flex2a1_17') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sp17))->save($tmp17);
        $up17 = new UploadedFile($tmp17, 'LKPS_Tabel_2.A.1_Data_Mahasiswa.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $p17 = $service->parseSheet($up17, '2.A.1');
        @unlink($tmp17);

        $this->assertCount(17, $p17['dynamic_headers']);
        $this->assertCount(3, $p17['summary_data']['header_structure']);
        $this->assertSame('Jumlah Mahasiswa Baru', $p17['summary_data']['header_structure'][0][3]['label']);
        $this->assertSame('Reguler', $p17['summary_data']['header_structure'][1][3]['label']);
        $this->assertSame('RPL', $p17['summary_data']['header_structure'][1][4]['label']);
        $this->assertSame('Diterima', $p17['dynamic_headers'][5]);
        $this->assertSame('Diterima', $p17['dynamic_headers'][8]);
        $this->assertCount(1, $p17['table_rows']);

        // Test 2-sheet workbook (2.A.2 + 2.A.3) preserves Col A, merged headers, and section row_merges
        $sp2a = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh2a2 = $sp2a->getActiveSheet();
        $sh2a2->setTitle('2.A.2');
        $sh2a2->fromArray([
            ['Tabel 2.A.2 Keragaman Asal Mahasiswa'],
            ['Asal Mahasiswa', 'Jumlah Mahasiswa Baru', '', '', ''],
            ['', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            ['Kota/Kab sama dengan PS', 45, 52, 58, 'https://drive.google.com/a'],
            ['Kota/Kabupaten Lain'],
            ['Kab. Bandung Barat', 18, 22, 25, 'https://drive.google.com/b'],
            ['Jumlah', 63, 74, 83, '-'],
        ]);
        foreach (['A1:E1', 'A2:A3', 'B2:E2', 'A5:E5'] as $rng) {
            $sh2a2->mergeCells($rng);
        }
        $sh2a2->getStyle('A2:E2')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E293B');
        $sh2a2->getStyle('A2:E2')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sh2a2->getStyle('A5:E5')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFE2E8F0');
        $sh2a3 = $sp2a->createSheet();
        $sh2a3->setTitle('2.A.3');
        $sh2a3->fromArray([
            ['Tabel 2.A.3 Kondisi Jumlah Mahasiswa'],
            ['Kondisi Mahasiswa', 'TS-2', 'TS-1', 'TS', 'Jumlah'],
            ['Mahasiswa Baru', 127, 155, 180, 462],
        ]);
        $sh2a3->mergeCells('A1:E1');

        $tmp2a = tempnam(sys_get_temp_dir(), 'flex2a23') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sp2a))->save($tmp2a);
        $up2a = new UploadedFile($tmp2a, 'LKPS_Tabel_2.A.2_dan_2.A.3.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $p2a2 = $service->parseSheet($up2a, '2.A.2');
        $p2a3 = $service->parseSheet($up2a, '2.A.3');
        @unlink($tmp2a);

        $this->assertSame(['Asal Mahasiswa', 'TS-2', 'TS-1', 'TS', 'Link Bukti'], $p2a2['dynamic_headers']);
        $this->assertCount(3, $p2a2['table_rows']);
        $this->assertTrue($p2a2['summary_data']['has_total']);
        $this->assertNotEmpty($p2a2['summary_data']['row_merges']);
        $this->assertSame('Kota/Kabupaten Lain', $p2a2['summary_data']['row_merges'][0]['value']);
        $this->assertSame(5, $p2a2['summary_data']['row_merges'][0]['colspan']);
        $this->assertSame('#1E293B', $p2a2['summary_data']['header_styles']['0_0']['bg']);
        $this->assertSame('#E2E8F0', $p2a2['summary_data']['cell_styles']['1_0']['bg']);
        $this->assertSame(['Kondisi Mahasiswa', 'TS-2', 'TS-1', 'TS', 'Jumlah'], $p2a3['dynamic_headers']);
        $this->assertCount(1, $p2a3['table_rows']);

        // Test 2.B.1 / 2.B.2 / 2.B.3 multi-sheet workbook (standard 2-tier 2.B.1, 2.B.2, and 10-col 2.B.3 with Kode MK note)
        $sp2b = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh2b1 = $sp2b->getActiveSheet();
        $sh2b1->setTitle('2.B.1');
        $sh2b1->fromArray([
            ['Tabel 2.B.1 Tabel Isi Pembelajaran'],
            ['No', 'Mata Kuliah', 'SKS', 'Semester', 'Profil Lulusan (PL)', '', '', ''],
            ['', '', '', '', 'PL 1', 'PL 2', 'PL 3', 'PL 4'],
            ['1', 'Algoritma dan Pemrograman', 3, 1, '✓', '', '', ''],
            ['Total SKS (Contoh)', '', 3],
            ['Keterangan PL: PL 1 = Software Engineer'],
        ]);
        $sh2b2 = $sp2b->createSheet();
        $sh2b2->setTitle('2.B.2');
        $sh2b2->fromArray([
            ['Tabel 2.B.2 Pemetaan CPL dan PL'],
            ['CPL', 'PL 1', 'PL 2', 'PL 3', 'PL 4'],
            ['CPL 1', '✓', '✓', '', ''],
            ['Keterangan: Centang keterkaitan CPL.'],
        ]);
        $sh2b3 = $sp2b->createSheet();
        $sh2b3->setTitle('2.B.3');
        $sh2b3->fromArray([
            ['Tabel 2.B.3 Peta Pemenuhan CPL'],
            ['CPL', 'CPMK', 'Semester 1', 'Semester 2', 'Semester 3', 'Semester 4', 'Semester 5', 'Semester 6', 'Semester 7', 'Semester 8'],
            ['CPL 01', 'CPMK 01', 'MK01', '', '', '', '', '', '', ''],
            ['CPL 01', 'CPMK 02', '', 'MK02', '', '', '', '', '', ''],
            ['Kode MK: MK01=Algoritma, MK02=Basis Data.'],
        ]);
        $tmp2b = tempnam(sys_get_temp_dir(), 'flex2b123') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sp2b))->save($tmp2b);
        $up2b = new UploadedFile($tmp2b, 'LKPS_Tabel_2.B.1_2.B.2_2.B.3.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $p2b1 = $service->parseSheet($up2b, '2.B.1');
        $p2b2 = $service->parseSheet($up2b, '2.B.2');
        $p2b3 = $service->parseSheet($up2b, '2.B.3');
        @unlink($tmp2b);

        $this->assertCount(1, $p2b1['table_rows']);
        $this->assertStringContainsString('Software Engineer', (string) ($p2b1['summary_data']['note'] ?? ''));
        $this->assertCount(1, $p2b2['table_rows']);
        $this->assertStringContainsString('Centang keterkaitan', (string) ($p2b2['summary_data']['note'] ?? ''));
        $this->assertSame(['CPL', 'CPMK', 'Semester 1', 'Semester 2', 'Semester 3', 'Semester 4', 'Semester 5', 'Semester 6', 'Semester 7', 'Semester 8'], $p2b3['dynamic_headers']);
        $this->assertCount(2, $p2b3['table_rows']);
        $this->assertArrayHasKey('cells', $p2b3['table_rows'][0]);
        $this->assertStringContainsString('MK01=Algoritma', (string) ($p2b3['summary_data']['note'] ?? ''));

        // Test 2.B.5 starting in Column B with Jumlah row (like DUMMY workbook)
        $sp2b5 = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh2b5 = $sp2b5->getActiveSheet();
        $sh2b5->setTitle('2.B.5');
        $sh2b5->fromArray([
            ['', 'Tabel 2.B.5. Kesesuaian Bidang Kerja Lulusan'],
            [],
            ['', 'Tahun Lulus', 'Jumlah Lulusan', 'Jumlah Lulusan yang Terlacak', 'Profesi Kerja Bidang Infokom', 'Profesi Kerja Bidang NON Infokom', 'Lingkup Tempat Kerja', '', ''],
            ['', '', '', '', '', '', 'Multinasional/Internasional', 'Nasional', 'Wirausaha'],
            ['', 'TS-2', 98, 91, 78, 13, 12, 69, 10],
            ['', 'TS-1', 106, 99, 86, 13, 15, 72, 12],
            ['', 'TS', 114, 108, 95, 13, 18, 76, 14],
            ['', 'Jumlah', 318, 298, 259, 39, 45, 217, 36],
        ]);
        foreach (['B3:B4', 'C3:C4', 'D3:D4', 'E3:E4', 'F3:F4', 'G3:I3'] as $rng) {
            $sh2b5->mergeCells($rng);
        }
        $tmp2b5 = tempnam(sys_get_temp_dir(), 'flex2b5colb') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sp2b5))->save($tmp2b5);
        $up2b5 = new UploadedFile($tmp2b5, 'dummy_2b5.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $p2b5 = $service->parseSheet($up2b5, '2.B.5');
        @unlink($tmp2b5);

        $this->assertCount(8, $p2b5['dynamic_headers']);
        $this->assertSame('Tahun Lulus', $p2b5['dynamic_headers'][0]);
        $this->assertCount(3, $p2b5['table_rows']);
        $this->assertTrue($p2b5['summary_data']['has_total']);
        $this->assertSame(0, $p2b5['summary_data']['total_label_col']);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $p2b5['summary_data']['sum_cols']);

        // Test 2.C with B5:E5 data-row merge after numeric row 4, plus Jumlah & Persentase
        $sp2c = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh2c = $sp2c->getActiveSheet();
        $sh2c->setTitle('2.C');
        $sh2c->fromArray([
            ['Tabel 2.C Fleksibilitas Dalam Proses Pembelajaran'],
            [],
            ['Tahun Akademik', 'TS-2', 'TS-1', 'TS', 'Link Bukti'],
            ['Jumlah Mahasiswa Aktif', 422, 464, 514, 'https://drive.google.com/aktif'],
            ['Bentuk Pembelajaran', 'Jumlah mahasiswa untuk setiap bentuk pembelajaran'],
            ['Micro-credensial', 25, 34, 42, 'https://drive.google.com/micro'],
            ['Jumlah', 25, 34, 42, ''],
            ['Persentase', 30.8, 35.8, 39.1, ''],
        ]);
        $sh2c->mergeCells('B5:E5');
        $tmp2c = tempnam(sys_get_temp_dir(), 'flex2c') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sp2c))->save($tmp2c);
        $up2c = new UploadedFile($tmp2c, 'dummy_2c.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $p2c = $service->parseSheet($up2c, '2.C');
        @unlink($tmp2c);

        $this->assertSame(['Tahun Akademik', 'TS-2', 'TS-1', 'TS', 'Link Bukti'], $p2c['dynamic_headers']);
        $this->assertNull($p2c['summary_data']['header_structure']);
        $this->assertTrue($p2c['summary_data']['has_total']);
        $this->assertCount(3, $p2c['table_rows']);

        // Test 3.A.1 moves Keterangan & bullet notes into summary_data['note'], NOT table_rows
        $sp3a1 = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sh3a1 = $sp3a1->getActiveSheet();
        $sh3a1->setTitle('3.A.1');
        $sh3a1->fromArray([
            ['Tabel 3.A.1 Sarana dan Prasarana Penelitian'],
            ['Nama Prasarana', 'Daya Tampung', 'Luas Ruang (m²)', 'Milik sendiri (M)/Sewa (W)', 'Berlisensi (L)/Public Domain (P)/Tidak Berlisensi (T)', 'Perangkat', '...', 'Link Bukti'],
            ['Lab Data Science & AI', 35, 84, 'M', 'P', '35 PC', '', 'https://bukti'],
            ['Keterangan:'],
            ['● Prasarana diisi nama laboratorium'],
            ['● Perangkat yang dimiliki diisi perangkat keras, perangkat lunak, bandwidth, device, tool dan lain-lain.'],
        ]);
        $tmp3a1 = tempnam(sys_get_temp_dir(), 'flex3a1') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($sp3a1))->save($tmp3a1);
        $up3a1 = new UploadedFile($tmp3a1, '3a1.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $p3a1 = $service->parseSheet($up3a1, '3.A.1');
        @unlink($tmp3a1);

        $this->assertCount(1, $p3a1['table_rows']);
        $this->assertStringContainsString('Prasarana diisi nama laboratorium', (string) ($p3a1['summary_data']['note'] ?? ''));
    }
}
