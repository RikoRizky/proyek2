<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LkpsSubmission;
use App\Models\Module;
use App\Models\Prodi;
use App\Models\Requirement;
use App\Models\Submission;
use App\Models\User;
use App\Services\DemoSandboxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InteractiveDemoModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_displays_interactive_demo_modal_for_guests(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Coba Demo Gratis')
            ->assertSee('demoRoleModal')
            ->assertSee(route('demo.enter'));
    }

    public function test_guest_can_enter_demo_as_prodi_and_perti_with_sample_data_and_switch_reset_exit(): void
    {
        $module = Module::create([
            'name' => 'Kriteria 2 Demo',
            'description' => 'Modul demo',
            'order' => 1,
        ]);

        Requirement::create([
            'module_id' => $module->id,
            'title' => 'Tabel 2.A.1 Mahasiswa',
            'description' => 'Data mahasiswa',
            'input_type' => 'table',
            'table_code' => '2.A.1',
            'sort_order' => 1,
        ]);

        Requirement::create([
            'module_id' => $module->id,
            'title' => 'Dokumen LED Visi Misi',
            'description' => 'Dokumen LED',
            'input_type' => 'file',
            'sort_order' => 2,
        ]);

        // Enter as Prodi
        $this->post(route('demo.enter'), ['role' => 'prodi'])
            ->assertRedirect(route('dashboard'));

        $prodiUser = User::where('email', DemoSandboxService::DEMO_PRODI_EMAIL)->firstOrFail();
        $this->assertAuthenticatedAs($prodiUser);
        $this->assertTrue($prodiUser->isDemoAccount());
        $this->assertGreaterThanOrEqual(1, LkpsSubmission::where('user_id', $prodiUser->id)->count());
        $this->assertGreaterThanOrEqual(1, Submission::where('user_id', $prodiUser->id)->count());

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mode Demo')
            ->assertSee('Ganti ke Perti')
            ->assertSee('Reset Data');

        $demoSubmission = Submission::where('user_id', $prodiUser->id)->firstOrFail();
        $this->get(route('unit.submissions.view', $demoSubmission))
            ->assertOk()
            ->assertSee('https://siladata.my.id/harga')
            ->assertSee('.pdf');

        $this->get(route('unit.submissions.inline', $demoSubmission))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Switch to Perti
        $this->post(route('demo.switch'), ['role' => 'perti'])
            ->assertRedirect(route('dashboard'));

        $pertiUser = User::where('email', DemoSandboxService::DEMO_PERTI_EMAIL)->firstOrFail();
        $this->assertAuthenticatedAs($pertiUser);

        // Switch back to Prodi (covers DemoController::switchRole prodi label)
        $this->post(route('demo.switch'), ['role' => 'prodi'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($prodiUser);

        // Switch back to Perti for extra prodi & reset test
        $this->post(route('demo.switch'), ['role' => 'perti'])
            ->assertRedirect(route('dashboard'));

        // Simulate visitor creating an extra prodi during demo session
        $extraUser = User::factory()->create(['role' => UserRole::Prodi]);
        Prodi::create([
            'user_id' => $extraUser->id,
            'perti_id' => $pertiUser->pertiProfile->id,
            'kode_prodi' => 'EXTRA-01',
        ]);

        // Reset demo data cleans up extra prodi and restores sample data
        $this->post(route('demo.reset'))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('users', ['id' => $extraUser->id]);
        $this->assertGreaterThanOrEqual(1, LkpsSubmission::where('user_id', $prodiUser->id)->count());

        // Exit demo
        $this->post(route('demo.exit'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_demo_accounts_cannot_perform_sensitive_profile_password_or_upgrade_actions(): void
    {
        $this->post(route('demo.enter'), ['role' => 'perti'])
            ->assertRedirect(route('dashboard'));

        $pertiUser = User::where('email', DemoSandboxService::DEMO_PERTI_EMAIL)->firstOrFail();

        $this->actingAs($pertiUser)
            ->patch(route('profile.update'), [
                'name' => 'Hacked Name',
                'email' => 'hacked@example.com',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');

        $this->actingAs($pertiUser)
            ->put(route('password.update'), [
                'current_password' => 'anything',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHas('error');

        $this->actingAs($pertiUser)
            ->post(route('upgrade.process'), [
                'package' => 'Enterprise',
                'years' => 1,
            ])
            ->assertSessionHas('error');
    }

    public function test_non_demo_user_cannot_call_demo_switch_or_reset(): void
    {
        $regularUser = User::factory()->create(['role' => UserRole::Prodi]);

        $this->actingAs($regularUser)
            ->post(route('demo.switch'), ['role' => 'perti'])
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->post(route('demo.reset'))
            ->assertForbidden();
    }
}
