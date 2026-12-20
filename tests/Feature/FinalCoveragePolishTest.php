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
}
