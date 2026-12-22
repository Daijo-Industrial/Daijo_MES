<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\ActivityLogStatus;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AutoLoginTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $overrides = []): User
    {
        $role = Role::firstOrCreate(['name' => 'OPERATOR']);

        return User::create(array_merge([
            'name' => 'Kiosk01',
            'username' => 'kiosk01',
            'email' => 'kiosk01@test.com',
            'password' => Hash::make('password123'),
            'role_id' => $role->id,
            'is_active' => true,
            'is_superuser' => false,
            'allow_auto_login' => false,
        ], $overrides));
    }

    public function test_auto_login_is_denied_by_default(): void
    {
        $this->createUser(['name' => 'DefaultUser', 'email' => 'default@test.com', 'username' => 'defaultuser']);

        $response = $this->get('/auto-login/DefaultUser');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['error' => 'Auto-login is not available for this account.']);
        $this->assertGuest();
    }

    public function test_auto_login_succeeds_when_active_non_superuser_is_granted(): void
    {
        app(ActivityLogStatus::class)->enable();
        Log::spy();

        $user = $this->createUser([
            'name' => 'GrantedUser',
            'email' => 'granted@test.com',
            'username' => 'granteduser',
            'allow_auto_login' => true,
        ]);

        $response = $this->get('/auto-login/GrantedUser');

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->assertTrue(
            Activity::where('log_name', 'auth')
                ->where('subject_type', User::class)
                ->where('subject_id', $user->id)
                ->where('causer_id', $user->id)
                ->exists()
        );

        Log::shouldHaveReceived('info')
            ->once()
            ->withArgs(fn (string $message, array $context) => $message === 'Auto-login succeeded' && $context['user_id'] === $user->id);
    }

    public function test_auto_login_is_denied_for_inactive_user_even_if_granted(): void
    {
        $this->createUser([
            'name' => 'InactiveUser',
            'email' => 'inactive@test.com',
            'username' => 'inactiveuser',
            'is_active' => false,
            'allow_auto_login' => true,
        ]);

        $response = $this->get('/auto-login/InactiveUser');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['error' => 'Auto-login is not available for this account.']);
        $this->assertGuest();
    }

    public function test_auto_login_is_denied_for_superuser_even_if_flag_is_true(): void
    {
        $this->createUser([
            'name' => 'RootUser',
            'email' => 'root@test.com',
            'username' => 'rootuser',
            'is_superuser' => true,
            'allow_auto_login' => true,
        ]);

        $response = $this->get('/auto-login/RootUser');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['error' => 'Auto-login is not available for this account.']);
        $this->assertGuest();
    }

    public function test_auto_login_returns_same_generic_error_when_user_not_found(): void
    {
        $response = $this->get('/auto-login/NonExistentUser');

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['error' => 'Auto-login is not available for this account.']);
        $this->assertGuest();
    }
}
