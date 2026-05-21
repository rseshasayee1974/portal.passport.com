<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Application;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SSOIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private ?string $token = null;
    private ?User $adminUser = null;

    protected function setUp(): void
    {
        parent::setUp();

        \Laravel\Passport\Client::forceCreate([
            'owner_type' => null,
            'owner_id' => null,
            'name' => 'SSO Personal Access Client',
            'secret' => \Illuminate\Support\Str::random(40),
            'provider' => 'users',
            'redirect_uris' => ['http://localhost'],
            'grant_types' => ['personal_access'],
            'revoked' => false,
        ]);

        // Locate or build test user
        $this->adminUser = User::where('email', 'admin@onemodo.com')->first();
        if (!$this->adminUser) {
            $this->adminUser = User::create([
                'name' => 'Administrator',
                'email' => 'admin@onemodo.com',
                'phone' => '+15550199',
                'password' => bcrypt('Password123'),
                'status' => 'active'
            ]);
        }
    }

    /**
     * Test SSO Auth Flow (Login, Profile, Logout).
     */
    public function test_sso_authentication_flow(): void
    {
        // 1. Test Login
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@onemodo.com',
            'password' => 'Password123'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'token',
                'user',
                'applications'
            ]);

        $token = $response->json('token');

        // 2. Test Get User Profile
        $profileResponse = $this->withHeaders([
            'Authorization' => "Bearer {$token}"
        ])->getJson('/api/v1/auth/me');

        $profileResponse->assertStatus(200)
            ->assertJsonPath('user.email', 'admin@onemodo.com');

        // 3. Test Logout
        $logoutResponse = $this->withHeaders([
            'Authorization' => "Bearer {$token}"
        ])->postJson('/api/v1/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson(['status' => true]);
    }

    /**
     * Test SSO Profile retrieval via query parameter token.
     */
    public function test_sso_authentication_via_query_token(): void
    {
        $token = $this->adminUser->createToken('Query Token')->accessToken;

        // Test passing token in query string parameter 'params'
        $response = $this->getJson("/api/v1/auth/me?params={$token}");

        $response->assertStatus(200)
            ->assertJsonPath('user.email', 'admin@onemodo.com');

        // Test passing token in query string parameter 'token'
        $response2 = $this->getJson("/api/v1/auth/me?token={$token}");

        $response2->assertStatus(200)
            ->assertJsonPath('user.email', 'admin@onemodo.com');
    }

    /**
     * Test Applications CRUD endpoints.
     */
    public function test_applications_crud(): void
    {
        $token = $this->adminUser->createToken('Test Token')->accessToken;

        // Create
        $response = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson('/api/v1/admin/applications', [
                'app_name' => 'Test Fleet App',
                'app_code' => 'testfleet',
                'domain' => 'https://testfleet.onemodo.com',
                'description' => 'Fleet operations test app',
                'status' => 'active'
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.app_code', 'testfleet');

        $appId = $response->json('data.id');

        // List
        $listResponse = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->getJson('/api/v1/admin/applications');

        $listResponse->assertStatus(200)
            ->assertJsonFragment(['app_code' => 'testfleet']);

        // Update
        $updateResponse = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->putJson("/api/v1/admin/applications/{$appId}", [
                'app_name' => 'Updated Fleet App',
                'app_code' => 'testfleet',
                'domain' => 'https://testfleet-updated.onemodo.com',
                'status' => 'inactive'
            ]);

        $updateResponse->assertStatus(200)
            ->assertJsonPath('data.app_name', 'Updated Fleet App');

        // Delete
        $deleteResponse = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->deleteJson("/api/v1/admin/applications/{$appId}");

        $deleteResponse->assertStatus(200);
    }

    /**
     * Test User Administration and App Mappings.
     */
    public function test_user_management_and_mappings(): void
    {
        $token = $this->adminUser->createToken('Test Token')->accessToken;

        // 1. Create SSO User
        $userResponse = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson('/api/v1/admin/users', [
                'name' => 'Test Operator',
                'email' => 'operator@onemodo.com',
                'phone' => '1234567890',
                'password' => 'operatorpass',
                'status' => 'active'
            ]);

        $userResponse->assertStatus(201)
            ->assertJsonPath('data.email', 'operator@onemodo.com');

        $userId = $userResponse->json('data.id');

        // Find/Create target application
        $app = Application::firstOrCreate([
            'app_code' => 'modomines'
        ], [
            'app_name' => 'Modo Mines',
            'domain' => 'https://modomines.com',
            'status' => 'active'
        ]);

        // Find role
        $role = Role::firstOrCreate(['role_name' => 'manager'], ['description' => 'Manager Role']);

        // 2. Assign Application Role Access
        $assignResponse = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson('/api/v1/admin/users/assign-role', [
                'user_id' => $userId,
                'application_id' => $app->id,
                'role' => 'manager',
                'status' => 'active'
            ]);

        $assignResponse->assertStatus(200)
            ->assertJsonPath('status', true);

        // 3. Remove access
        $revokeResponse = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson('/api/v1/admin/users/remove-access', [
                'user_id' => $userId,
                'application_id' => $app->id
            ]);

        $revokeResponse->assertStatus(200)
            ->assertJsonPath('status', true);

        // Delete user
        $deleteResponse = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->deleteJson("/api/v1/admin/users/{$userId}");

        $deleteResponse->assertStatus(200);
    }

    /**
     * Test fetching and importing external users.
     */
    public function test_external_user_fetch_and_import(): void
    {
        $token = $this->adminUser->createToken('Test Token')->accessToken;

        // Fake the external HTTP call to modomines API
        \Illuminate\Support\Facades\Http::fake([
            'sat.modomines.com/*' => \Illuminate\Support\Facades\Http::response([
                'status' => true,
                'data' => [
                    'name' => 'Modo Mines User',
                    'email' => 'modo_user@modomines.com',
                    'phone' => '9876543210'
                ]
            ], 200)
        ]);

        // 1. Test fetch external user details
        $fetchResponse = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->getJson('/api/v1/admin/users/fetch-external?external_token=test_external_token_123');

        $fetchResponse->assertStatus(200)
            ->assertJsonPath('data.data.email', 'modo_user@modomines.com');

        // Create a target application
        $app = Application::firstOrCreate([
            'app_code' => 'modomines'
        ], [
            'app_name' => 'Modo Mines',
            'domain' => 'https://modomines.com',
            'status' => 'active'
        ]);

        // 2. Test import and map user
        $importResponse = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson('/api/v1/admin/users/import-external', [
                'email' => 'modo_user@modomines.com',
                'name' => 'Modo Mines User',
                'phone' => '9876543210',
                'application_id' => $app->id,
                'role' => 'user',
                'status' => 'active'
            ]);

        $importResponse->assertStatus(200)
            ->assertJsonPath('status', true);

        // Verify user exists in database
        $this->assertDatabaseHas('users', [
            'email' => 'modo_user@modomines.com',
            'name' => 'Modo Mines User'
        ]);
    }
}
