<?php

namespace Tests\Feature;

use App\Models\AnalysisLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProductionAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_provisioning_creates_an_admin_without_overwriting_the_password_on_retry(): void
    {
        $this->app->instance('env', 'production');
        config([
            'sewa.admin.email' => 'manager@example.test',
            'sewa.admin.password' => 'Initial-test-password',
        ]);

        $this->artisan('sewa:provision-admin')->assertSuccessful();

        config(['sewa.admin.password' => 'Different-test-password']);
        $this->artisan('sewa:provision-admin')->assertSuccessful();

        $user = User::sole();
        $this->assertSame('manager@example.test', $user->email);
        $this->assertTrue(Hash::check('Initial-test-password', $user->password));
        $this->postLogin($user->email, 'Initial-test-password')
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_production_seeding_skips_demo_data_and_rejects_a_preexisting_demo_account(): void
    {
        $this->app->instance('env', 'production');
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseEmpty(User::class);
        $this->assertDatabaseEmpty(AnalysisLog::class);

        User::factory()->create(['email' => User::DEMO_EMAIL, 'password' => 'Known-demo-password']);

        $this->get('/admin/login')->assertOk()->assertDontSee(User::DEMO_EMAIL);
        $this->postLogin(User::DEMO_EMAIL, 'Known-demo-password')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    private function postLogin(string $email, string $password): TestResponse
    {
        $token = Str::random(40);

        return $this->withSession(['_token' => $token])->post('/admin/login', [
            '_token' => $token,
            'email' => $email,
            'password' => $password,
        ]);
    }
}
