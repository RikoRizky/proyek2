<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Discussion;
use App\Models\Module;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\Transaction;
use App\Models\User;
use App\Support\AccreditationUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AdminCrudOauthAndDocumentStreamTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_crud_for_users_pertis_prodis_modules_requirements_transactions_and_discussions(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        // 1. Admin\UserController CRUD
        $this->actingAs($admin)->get(route('admin.users.index', ['search' => $admin->name]))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Admin Kedua',
            'email' => 'admin2@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('admin.users.index'));

        $admin2 = User::query()->where('email', 'admin2@example.com')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.users.edit', $admin2))->assertOk();
        $this->actingAs($admin)->put(route('admin.users.update', $admin2), [
            'name' => 'Admin Kedua Edit',
            'email' => 'admin2@example.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('admin.users.index'));

        // Cannot delete self; can delete admin2
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('delete');
        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin2))
            ->assertRedirect(route('admin.users.index'));

        // 2. Admin\PertiController CRUD
        $this->actingAs($admin)->get(route('admin.pertis.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.pertis.create'))->assertOk();
        $this->actingAs($admin)->post(route('admin.pertis.store'), [
            'name' => 'Universitas Admin Uji',
            'email' => 'perti-admin@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'kode_pt' => '041001',
            'alamat' => 'Jl. Kampus 1',
        ])->assertRedirect(route('admin.users.index'));

        $pertiUser = User::query()->where('email', 'perti-admin@example.com')->firstOrFail();
        $this->assertSame('Universitas Admin Uji', $pertiUser->pertiProfile->name);

        $this->actingAs($admin)->get(route('admin.pertis.edit', $pertiUser))->assertOk();
        $this->actingAs($admin)->put(route('admin.pertis.update', $pertiUser), [
            'name' => 'Universitas Admin Edit',
            'email' => 'perti-admin@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'kode_pt' => '041002',
            'alamat' => 'Jl. Kampus 2',
        ])->assertRedirect(route('admin.users.index'));

        // 3. Admin\ProdiController CRUD
        $this->actingAs($admin)->get(route('admin.prodis.create'))->assertOk();
        $this->actingAs($admin)->post(route('admin.prodis.store'), [
            'name' => 'Prodi Sistem Informasi',
            'email' => 'prodi-si@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'perti_id' => $pertiUser->pertiProfile->id,
            'kode_prodi' => '57201',
        ])->assertRedirect(route('admin.users.index'));

        $prodiUser = User::query()->where('email', 'prodi-si@example.com')->firstOrFail();
        $this->assertSame('prodi-si@example.com', $prodiUser->prodiProfile->email);

        $this->actingAs($admin)->get(route('admin.prodis.edit', $prodiUser))->assertOk();
        $this->actingAs($admin)->put(route('admin.prodis.update', $prodiUser), [
            'name' => 'Prodi Sistem Informasi Edit',
            'email' => 'prodi-si@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'perti_id' => $pertiUser->pertiProfile->id,
            'kode_prodi' => '57202',
        ])->assertRedirect(route('admin.users.index'));

        $this->actingAs($admin)->delete(route('admin.prodis.destroy', $prodiUser))->assertRedirect(route('admin.users.index'));
        $this->actingAs($admin)->delete(route('admin.pertis.destroy', $pertiUser))->assertRedirect(route('admin.users.index'));

        // 4. Admin\ModuleController & RequirementController CRUD
        $this->actingAs($admin)->get(route('admin.modules.create'))->assertOk();
        $this->actingAs($admin)->post(route('admin.modules.store'), [
            'name' => 'Kriteria 9 Uji',
            'description' => 'Deskripsi kriteria',
            'sort_order' => 9,
        ])->assertRedirect(route('admin.modules.index'));

        $module = Module::query()->where('name', 'Kriteria 9 Uji')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.modules.show', $module))->assertOk();
        $this->actingAs($admin)->get(route('admin.modules.edit', $module))->assertOk();
        $this->actingAs($admin)->put(route('admin.modules.update', $module), [
            'name' => 'Kriteria 9 Edit',
            'description' => 'Deskripsi baru',
            'sort_order' => 9,
        ])->assertRedirect(route('admin.modules.index'));

        $this->actingAs($admin)->get(route('admin.modules.requirements.index', $module))->assertOk();
        $this->actingAs($admin)->get(route('admin.modules.requirements.create', $module))->assertOk();
        $this->actingAs($admin)->post(route('admin.modules.requirements.store', $module), [
            'title' => 'Tabel Otomatis',
            'description' => 'Isi tabel',
            'input_type' => 'table',
            'table_code' => '',
            'sort_order' => 1,
        ])->assertRedirect(route('admin.modules.show', $module));

        $req = Requirement::query()->where('module_id', $module->id)->firstOrFail();
        $this->assertNotEmpty($req->table_code);

        $this->actingAs($admin)->get(route('admin.modules.requirements.show', [$module, $req]))->assertOk();
        $this->actingAs($admin)->get(route('admin.modules.requirements.edit', [$module, $req]))->assertOk();

        // Validation error branch on RequirementController::update
        $this->actingAs($admin)->put(route('admin.modules.requirements.update', [$module, $req]), [
            'title' => '',
            'input_type' => 'table',
        ])->assertRedirect(route('admin.modules.show', $module))->assertSessionHasErrors('title');

        $this->actingAs($admin)->put(route('admin.modules.requirements.update', [$module, $req]), [
            'title' => 'Tabel Otomatis Edit',
            'input_type' => 'table',
            'table_code' => '',
            'sort_order' => 2,
        ])->assertRedirect(route('admin.modules.show', $module));

        $this->actingAs($admin)->delete(route('admin.modules.requirements.destroy', [$module, $req]))
            ->assertRedirect(route('admin.modules.show', $module));
        $this->actingAs($admin)->delete(route('admin.modules.destroy', $module))
            ->assertRedirect(route('admin.modules.index'));

        // 5. Admin\TransactionController & Public/Admin DiscussionController + Sitemap
        $oldTrx = Transaction::query()->create([
            'order_id' => 'TRX-EXPIRED-2H',
            'package_name' => 'Starter',
            'amount' => 1500000,
            'customer_name' => 'Kampus Lama',
            'customer_email' => 'lama@example.com',
            'status' => 'pending',
        ]);
        $oldTrx->forceFill(['created_at' => now()->subHours(3)])->saveQuietly();

        $this->actingAs($admin)->get(route('admin.transactions.index', ['status' => 'failed']))->assertOk();
        $this->assertSame('failed', $oldTrx->fresh()->status);

        $this->post(route('discussion.store'), [
            'nama' => 'Dr. Riko',
            'email' => 'riko@example.com',
            'whatsapp' => '08123456789',
            'perusahaan' => 'Lainnya',
            'perusahaan_lainnya' => 'Politeknik Negeri Uji',
            'jabatan' => 'Lainnya',
            'jabatan_lainnya' => 'Kepala LPM',
            'kebutuhan' => ['Monitoring LED', 'Tabel LKPS'],
            'kebutuhan_lainnya' => 'Integrasi SSO',
            'sistem_saat_ini' => 'internal',
            'investasi' => 'near',
        ])->assertRedirect(route('discussion'));

        $disc = Discussion::query()->firstOrFail();
        foreach (['internal', 'vendor', 'community', 'none', 'custom'] as $sys) {
            $disc->sistem_saat_ini = $sys;
            $this->assertNotEmpty($disc->sistemLabel());
        }
        foreach (['near', 'budgeted', 'planning', 'next', 'custom'] as $inv) {
            $disc->investasi = $inv;
            $this->assertNotEmpty($disc->investasiLabel());
        }

        $this->actingAs($admin)->get(route('admin.discussions.index', ['search' => 'Riko']))->assertOk();
        $this->get('/sitemap.xml')->assertOk();
    }

    public function test_submission_file_streaming_perti_prodi_crud_and_upload_helpers(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $pertiUser = User::factory()->create([
            'role' => UserRole::Perti,
            'active_package' => 'Starter',
            'package_valid_until' => now()->addYear(),
        ]);
        $perti = $pertiUser->pertiProfile;

        // Perti\ProdiController create, update, destroy, and Starter limit (3 prodis)
        $this->actingAs($pertiUser)->get(route('perti.prodis.create'))->assertOk();
        for ($i = 1; $i <= 3; $i++) {
            $this->actingAs($pertiUser)->post(route('perti.prodis.store'), [
                'name' => "Prodi {$i}",
                'email' => "prodi{$i}@example.com",
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'kode_prodi' => "5520{$i}",
            ])->assertRedirect(route('perti.prodis.index'));
        }
        // 4th create on Starter redirects with error
        $this->actingAs($pertiUser)->get(route('perti.prodis.create'))
            ->assertRedirect(route('perti.prodis.index'))
            ->assertSessionHas('error');

        $prodiRecord = $perti->prodis()->firstOrFail();
        $prodiUser = $prodiRecord->user;

        $this->actingAs($pertiUser)->get(route('perti.prodis.edit', $prodiRecord))->assertOk();
        $this->actingAs($pertiUser)->put(route('perti.prodis.update', $prodiRecord), [
            'name' => 'Prodi 1 Updated',
            'email' => 'prodi1@example.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
            'kode_prodi' => '55209',
        ])->assertRedirect(route('perti.prodis.index'));

        // Document submission viewer, show, inline & download across Admin, Perti, and UnitKerja
        $module = Module::query()->create(['name' => 'Kriteria 1', 'sort_order' => 1]);
        $req = Requirement::query()->create([
            'module_id' => $module->id,
            'title' => '1.1 Kebijakan SPMI',
            'sort_order' => 1,
        ]);

        Storage::disk('local')->put('submissions/spmi.pdf', '%PDF-1.4 dummy pdf content');
        $submission = Submission::query()->create([
            'requirement_id' => $req->id,
            'user_id' => $prodiUser->id,
            'file_path' => 'submissions/spmi.pdf',
            'original_filename' => 'spmi.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 1024,
            'files' => [
                [
                    'file_path' => 'submissions/spmi.pdf',
                    'original_filename' => 'spmi.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 1024,
                ],
            ],
            'status' => SubmissionStatus::Uploaded,
            'version' => 1,
            'is_latest' => true,
        ]);

        // Admin overview with search + viewer + inline + download
        $this->actingAs($admin)->get(route('admin.submissions.index', ['q' => 'spmi']))->assertOk();
        $this->actingAs($admin)->get(route('admin.submissions.view', ['submission' => $submission, 'file' => 0]))->assertOk();
        $this->actingAs($admin)->get(route('admin.submissions.inline', ['submission' => $submission, 'file' => 0]))->assertOk();
        $this->actingAs($admin)->get(route('admin.submissions.download', ['submission' => $submission, 'file' => 0]))->assertOk();
        $this->actingAs($admin)->get(route('admin.submissions.inline', $submission))->assertOk();
        $this->actingAs($admin)->get(route('admin.submissions.download', $submission))->assertOk();

        // Perti show + viewer + inline + download
        $this->actingAs($pertiUser)->get(route('perti.submissions.show', $submission))->assertOk();
        $this->actingAs($pertiUser)->get(route('perti.submissions.view', ['submission' => $submission, 'file' => 0]))->assertOk();
        $this->actingAs($pertiUser)->get(route('perti.submissions.inline', $submission))->assertOk();
        $this->actingAs($pertiUser)->get(route('perti.submissions.download', $submission))->assertOk();

        // UnitKerja index (redirects to dashboard) + show + viewer + inline + download
        $this->actingAs($prodiUser)->get(route('unit.submissions.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($prodiUser)->get(route('unit.submissions.show', $submission))->assertOk();
        $this->actingAs($prodiUser)->get(route('unit.submissions.view', ['submission' => $submission, 'file' => 0]))->assertOk();
        $this->actingAs($prodiUser)->get(route('unit.submissions.inline', $submission))->assertOk();
        $this->actingAs($prodiUser)->get(route('unit.submissions.download', $submission))->assertOk();

        $thirdProdi = $perti->prodis()->orderByDesc('id')->firstOrFail();
        $this->actingAs($pertiUser)->delete(route('perti.prodis.destroy', $thirdProdi))->assertRedirect(route('perti.prodis.index'));

        // Enums, User profile photo URL & AccreditationUpload helpers
        foreach (SubmissionStatus::cases() as $case) {
            $this->assertNotEmpty($case->badgeClass());
        }

        $admin->profile_photo_path = 'siladata-official-avatar.jpg';
        $this->assertStringContainsString('siladata-official-avatar.jpg', $admin->profile_photo_url);
        $admin->profile_photo_path = 'custom-nonexistent.png';
        $this->assertStringContainsString('uploads/profile_photos/custom-nonexistent.png', $admin->profile_photo_url);

        $this->assertNull(AccreditationUpload::truncatedBatchMessage(0, []));
        $this->assertNotNull(AccreditationUpload::truncatedBatchMessage(2, []));
        $fakePdf = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');
        $this->assertNotNull(AccreditationUpload::truncatedBatchMessage(3, [$fakePdf]));
        $this->assertNotEmpty(AccreditationUpload::uploadErrorMessage($fakePdf));
        $this->assertSame('tidak terbatas', AccreditationUpload::iniSizeLabel('-1'));
        $this->assertStringContainsString('MB', AccreditationUpload::iniSizeLabel('2G'));
        $this->assertStringContainsString('MB', AccreditationUpload::iniSizeLabel('64M'));
        $this->assertStringContainsString('MB', AccreditationUpload::iniSizeLabel('1024K'));
        $this->assertStringContainsString('MB', AccreditationUpload::iniSizeLabel('1048576'));
        $this->assertSame('0 KB', AccreditationUpload::formatFileSize(0));
        $this->assertStringContainsString('MB', AccreditationUpload::formatFileSize(2097152));
        $this->assertStringContainsString('KB', AccreditationUpload::formatFileSize(2048));
        $this->assertSame('pdf', AccreditationUpload::previewKind('a.pdf'));
        $this->assertSame('spreadsheet', AccreditationUpload::previewKind('a.xlsx'));
        $this->assertSame('image', AccreditationUpload::previewKind('a.png'));
        $this->assertSame('download_only', AccreditationUpload::previewKind('a.zip'));
        $this->assertNull(AccreditationUpload::validateFile($fakePdf));
        $this->assertNull(AccreditationUpload::validateArchiveFile($fakePdf));
        $badExt = UploadedFile::fake()->create('script.exe', 10, 'application/octet-stream');
        $this->assertNotNull(AccreditationUpload::validateArchiveFile($badExt));
        $this->assertStringContainsString('terlalu besar', AccreditationUpload::fieldErrorMessage($module, $req, $fakePdf, 'max'));
        $this->assertStringContainsString('PDF atau Excel', AccreditationUpload::fieldErrorMessage($module, $req, $fakePdf, 'mimes'));
        $this->assertStringContainsString('tidak valid', AccreditationUpload::fieldErrorMessage($module, $req, $fakePdf, null));
    }

    public function test_google_oauth_login_and_registration_plus_custom_password_reset_mail(): void
    {
        Mail::fake();

        // Custom ResetPassword::toMailUsing in AppServiceProvider::boot (real Notification dispatch with Mail::fake)
        $existingUser = User::factory()->create([
            'email' => 'oauth-existing@example.com',
            'google_id' => null,
        ]);
        $this->post('/forgot-password', ['email' => $existingUser->email])->assertSessionHasNoErrors();

        // Resend email verification notification (verified vs unverified)
        $this->actingAs($existingUser)->post(route('verification.send'))->assertRedirect(route('dashboard'));
        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)->post(route('verification.send'))->assertRedirect();

        // Google redirect stores registration_token in session
        $driverMock = Mockery::mock();
        $driverMock->shouldReceive('redirect')->once()->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driverMock);

        $this->get(route('google.login', ['registration_token' => 'tok-1']))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');

        // 1. Callback exception -> redirects to login
        $errDriver = Mockery::mock();
        $errDriver->shouldReceive('user')->once()->andThrow(new \Exception('OAuth cancelled'));
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($errDriver);
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('error');

        // 2a. Invalid registration_token ('tok-1' from step above) -> redirects to login & clears token
        $gUserExisting = new SocialiteUser();
        $gUserExisting->map(['id' => 'gid-100', 'name' => 'Existing User', 'email' => 'oauth-existing@example.com']);
        $invalidTokDriver = Mockery::mock();
        $invalidTokDriver->shouldReceive('user')->once()->andReturn($gUserExisting);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($invalidTokDriver);
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('error');

        // 2b. Normal login for existing user -> sets google_id and redirects to dashboard
        $okDriver = Mockery::mock();
        $okDriver->shouldReceive('user')->once()->andReturn($gUserExisting);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($okDriver);

        $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));
        $this->assertSame('gid-100', $existingUser->fresh()->google_id);
        auth()->logout();

        // 3. Unregistered email without token -> redirects to login with error
        $gUserUnknown = new SocialiteUser();
        $gUserUnknown->map(['id' => 'gid-404', 'name' => 'Unknown', 'email' => 'unknown-google@example.com']);
        $unkDriver = Mockery::mock();
        $unkDriver->shouldReceive('user')->once()->andReturn($gUserUnknown);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($unkDriver);

        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('error');

        // 4. Registration token mode -> creates new Perti user and marks transaction registered
        $trx = Transaction::query()->create([
            'order_id' => 'TRX-GOOGLE-REG',
            'package_name' => 'Pro',
            'amount' => 3500000,
            'customer_name' => 'Kampus Google',
            'customer_email' => 'kampus-google@example.com',
            'status' => 'success',
            'registration_token' => 'valid-google-reg-token',
            'is_registered' => false,
        ]);

        $gUserNew = new SocialiteUser();
        $gUserNew->map(['id' => 'gid-999', 'name' => 'Universitas Google Baru', 'email' => 'kampus-google@example.com']);
        $regDriver = Mockery::mock();
        $regDriver->shouldReceive('user')->once()->andReturn($gUserNew);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($regDriver);

        $this->withSession(['registration_token' => 'valid-google-reg-token'])
            ->get('/auth/google/callback')
            ->assertRedirect(route('dashboard'));

        $this->assertTrue((bool) $trx->fresh()->is_registered);
    }
}
