<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Middleware\EnsureUserRole;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class HttpCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_middleware_forbids_anonymous_requests(): void
    {
        $this->expectException(HttpException::class);

        (new EnsureUserRole)->handle(
            Request::create('/middleware-test'),
            fn () => response('next'),
            'admin'
        );
    }

    public function test_role_middleware_forbids_unknown_and_nonmatching_roles(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);
        $middleware = new EnsureUserRole;
        $request = Request::create('/middleware-test');
        $request->setUserResolver(fn () => $user);

        try {
            $middleware->handle($request, fn () => response('next'), 'not-a-role');
            $this->fail('Unknown roles must not authorize the request.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->expectException(HttpException::class);
        $middleware->handle($request, fn () => response('next'), 'prodi');
    }

    public function test_role_middleware_allows_a_matching_role_in_a_csv_argument(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);
        $request = Request::create('/middleware-test');
        $request->setUserResolver(fn () => $user);

        $response = (new EnsureUserRole)->handle(
            $request,
            fn () => response('passed'),
            'prodi, admin'
        );

        $this->assertSame('passed', $response->getContent());
    }

    public function test_discussion_page_and_regular_submission_are_handled(): void
    {
        $this->get(route('discussion'))->assertOk();

        $this->post(route('discussion.store'), [
            'nama' => 'Narasumber Uji',
            'email' => 'narasumber@example.com',
            'whatsapp' => '08123456789',
            'perusahaan' => 'Universitas Contoh',
            'jabatan' => 'Kepala LPM',
            'kebutuhan' => ['Konsultasi akreditasi'],
            'kebutuhan_lainnya' => '',
            'sistem_saat_ini' => 'internal',
            'investasi' => 'planning',
        ])->assertRedirect(route('discussion'));

        $discussion = Discussion::query()->firstOrFail();
        $this->assertSame('Universitas Contoh', $discussion->perusahaan);
        $this->assertSame('Kepala LPM', $discussion->jabatan);
        $this->assertSame(['Konsultasi akreditasi'], $discussion->kebutuhan);
    }
}
