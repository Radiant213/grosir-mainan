<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GoogleOAuthWhitelistTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareSchema();

        Config::set('services.google.client_id', 'test-google-client-id');
        Config::set('services.admin_whitelist_emails', [
            'roy.kamto@gmail.com',
            'antigravityradiant01@gmail.com',
            'portnoy.roy7@gmail.com',
        ]);
    }

    private function prepareSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('avatar')->nullable();
            $table->string('role')->default('customer');
            $table->string('google_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('order_number')->unique();
            $table->string('invoice_number')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('status')->default('pending');
            $table->string('shipping_name')->nullable();
            $table->string('shipping_phone')->nullable();
            $table->text('shipping_address')->nullable();
            $table->timestamps();
        });
    }

    public function test_whitelisted_verified_google_email_gets_admin_role_case_insensitively(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'test-google-client-id',
                'sub' => 'google-sub-admin-1',
                'email' => 'Roy.Kamto@GMAIL.com',
                'email_verified' => 'true',
                'name' => 'Roy Kamto',
                'picture' => 'https://example.com/avatar.png',
            ], 200),
        ]);

        $response = $this->postJson('/api/auth/google/token', [
            'credential' => 'mock-id-token-admin',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'roy.kamto@gmail.com')
            ->assertJsonPath('user.role', 'admin');

        $user = User::where('email', 'roy.kamto@gmail.com')->firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($response->json('redirect_url'));
    }

    public function test_existing_customer_in_whitelist_is_promoted_on_verified_google_login(): void
    {
        User::create([
            'name' => 'Admin Radiant',
            'email' => 'antigravityradiant01@gmail.com',
            'password' => 'secret12345',
            'role' => 'customer',
            'email_verified_at' => null,
        ]);

        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'test-google-client-id',
                'sub' => 'google-sub-admin-2',
                'email' => 'antigravityradiant01@gmail.com',
                'email_verified' => 'true',
                'name' => 'Admin Radiant',
            ], 200),
        ]);

        $response = $this->postJson('/api/auth/google/token', [
            'credential' => 'mock-id-token-promote',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.role', 'admin');

        $this->assertNotNull(User::where('email', 'antigravityradiant01@gmail.com')->firstOrFail()->email_verified_at);
    }

    public function test_non_whitelisted_google_email_stays_customer(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'test-google-client-id',
                'sub' => 'google-sub-cust-1',
                'email' => 'pembeli@tokomainan.id',
                'email_verified' => 'true',
                'name' => 'Pembeli Toko',
            ], 200),
        ]);

        $response = $this->postJson('/api/auth/google/token', [
            'credential' => 'mock-id-token-customer',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'pembeli@tokomainan.id')
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonPath('redirect_url', null);
    }

    public function test_whitelisted_unverified_google_email_is_not_promoted(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'test-google-client-id',
                'sub' => 'google-sub-unverified',
                'email' => 'roy.kamto@gmail.com',
                'email_verified' => 'false',
                'name' => 'Roy Unverified',
            ], 200),
        ]);

        $response = $this->postJson('/api/auth/google/token', [
            'credential' => 'mock-id-token-unverified',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.role', 'customer');
    }

    public function test_reset_users_to_admins_cleans_dummies_preserves_real_orders_and_default_admin(): void
    {
        User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'x', 'role' => 'customer']);
        $siti = User::create(['name' => 'Siti', 'email' => 'siti@example.com', 'password' => 'x', 'role' => 'customer']);
        User::create(['name' => 'CMS', 'email' => 'cms@radiantcode.web.id', 'password' => 'x', 'role' => 'content_editor']);
        User::create(['name' => 'Default Admin', 'email' => 'admin@grosir.radiantcode.web.id', 'password' => 'x', 'role' => 'admin']);

        // Real order protects Siti from deletion
        Order::create([
            'user_id' => $siti->id,
            'order_number' => 'ORD-REAL-001',
            'subtotal' => 100000,
            'total' => 100000,
            'status' => 'paid',
        ]);

        $this->artisan('app:reset-users-to-admins', ['--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'budi@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'cms@radiantcode.web.id']);
        $this->assertDatabaseHas('users', ['email' => 'siti@example.com']);
        $this->assertDatabaseHas('users', ['email' => 'admin@grosir.radiantcode.web.id', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'roy.kamto@gmail.com', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'antigravityradiant01@gmail.com', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'portnoy.roy7@gmail.com', 'role' => 'admin']);
    }

    public function test_portnoy_roy7_whitelisted_google_email_gets_admin_role(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'test-google-client-id',
                'sub' => 'google-sub-admin-3',
                'email' => 'Portnoy.Roy7@Gmail.com',
                'email_verified' => 'true',
                'name' => 'Roy Portnoy',
            ], 200),
        ]);

        $response = $this->postJson('/api/auth/google/token', [
            'credential' => 'mock-id-token-portnoy',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'portnoy.roy7@gmail.com')
            ->assertJsonPath('user.role', 'admin');
    }
}
