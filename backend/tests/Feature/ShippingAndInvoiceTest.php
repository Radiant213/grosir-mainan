<?php

namespace Tests\Feature;

use App\Mail\ShippingQuoteReadyMail;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPriceTier;
use App\Models\User;
use App\Services\CartService;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\Shipping\ShippingRateService;
use Database\Seeders\WholesaleSettingsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class ShippingAndInvoiceTest extends TestCase
{
    protected User $customer;
    protected User $otherCustomer;
    protected User $admin;
    protected Product $bulkyToy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareSchema();
        $this->seed(WholesaleSettingsSeeder::class);

        $this->customer = User::create([
            'name' => 'Toko Berkah Mainan',
            'email' => 'toko@example.com',
            'password' => 'password123',
            'role' => 'customer',
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Pembeli Lain',
            'email' => 'lain@example.com',
            'password' => 'password123',
            'role' => 'customer',
        ]);

        $this->admin = User::create([
            'name' => 'Admin Grosir',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Mobil Aki & Mainan Besar',
            'slug' => 'mobil-aki',
            'is_active' => true,
        ]);

        // Actual weight 2000g, dimensions 60 x 40 x 30 cm => volumetric (72000 / 6000) * 1000 = 12000g
        $this->bulkyToy = Product::create([
            'category_id' => $category->id,
            'name' => 'Mobil Aki Anak SUV Besar',
            'slug' => 'mobil-aki-suv-besar',
            'sku' => 'TY-SUV-01',
            'price' => 1200000,
            'stock' => 50,
            'is_active' => true,
            'is_sni' => true,
            'age_range' => '3-5 Tahun',
            'moq' => 1,
            'pcs_per_carton' => 1,
            'weight_gram' => 2000,
            'length_cm' => 60,
            'width_cm' => 40,
            'height_cm' => 30,
        ]);

        ProductPriceTier::create([
            'product_id' => $this->bulkyToy->id,
            'min_qty' => 3,
            'price' => 1100000,
        ]);
    }

    protected function prepareSchema(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->artisan('migrate');
            return;
        }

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
            $table->string('google_id')->nullable();
            $table->string('role')->default('customer');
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

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->string('icon')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('short_description')->nullable();
            $table->json('specifications')->nullable();
            $table->string('video_path')->nullable();
            $table->string('video_source_type')->default('upload');
            $table->decimal('price', 12, 2);
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->integer('stock')->default(0);
            $table->string('sku')->unique()->nullable();
            $table->decimal('weight', 8, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->decimal('avg_rating', 3, 2)->default(0);
            $table->integer('total_reviews')->default(0);
            $table->integer('total_sold')->default(0);
            $table->timestamps();
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->boolean('is_primary')->default(false);
            $table->integer('sort_order')->default(0);
            $table->string('media_type')->default('image');
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->integer('stock')->default(0);
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->integer('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('order_number')->unique();
            $table->decimal('subtotal', 12, 2);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('status')->default('pending');
            $table->string('shipping_name');
            $table->string('shipping_phone');
            $table->text('shipping_address');
            $table->string('shipping_city')->nullable();
            $table->string('shipping_postal_code')->nullable();
            $table->text('notes')->nullable();
            $table->string('tracking_number')->nullable();
            $table->string('courier_name')->nullable();
            $table->string('receipt_image')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name');
            $table->string('variant_name')->nullable();
            $table->decimal('product_price', 12, 2);
            $table->integer('quantity');
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('midtrans_transaction_id')->nullable();
            $table->string('snap_token')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('status')->default('pending');
            $table->decimal('gross_amount', 12, 2)->default(0);
            $table->json('midtrans_response')->nullable();
            $table->timestamps();
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label')->default('Rumah');
            $table->string('recipient_name');
            $table->string('phone');
            $table->text('address_line');
            $table->string('city');
            $table->string('postal_code', 10)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label')->nullable();
            $table->text('value')->nullable();
            $table->string('type')->default('text');
            $table->string('group')->default('general');
            $table->timestamps();
        });

        Schema::create('cms_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('label')->nullable();
            $table->longText('value')->nullable();
            $table->string('type')->default('text');
            $table->string('group')->default('general');
            $table->timestamps();
        });

        $m2 = require database_path('migrations/2026_12_28_000001_add_wholesale_fields_to_products_and_addresses.php');
        $m2->up();

        $m3 = require database_path('migrations/2026_12_28_000002_add_cargo_quote_and_invoice_fields_to_orders.php');
        $m3->up();
    }

    public function test_volumetric_weight_and_mock_shipping_rates_api(): void
    {
        Config::set('shipping.driver', 'mock');

        $service = app(ShippingRateService::class);
        $weights = $service->calculateProductWeightGram($this->bulkyToy, 3);

        // Actual: 2000 * 3 = 6000g; Volumetric: (60*40*30/6000)*1000 * 3 = 36000g
        $this->assertSame(6000, $weights['actual_weight_gram']);
        $this->assertSame(36000.0, $weights['volumetric_weight_gram']);
        $this->assertSame(36000, $weights['chargeable_weight_gram']);

        $res = $this->postJson('/api/shipping/rates', [
            'destination_postal_code' => '60119',
            'items' => [
                ['product_id' => $this->bulkyToy->id, 'quantity' => 3],
            ],
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('driver', 'mock')
            ->assertJsonPath('weights.chargeable_weight_gram', 36000)
            ->assertJsonPath('weights.chargeable_weight_kg', 36)
            ->assertJsonPath('suggest_cargo_quote', true);

        $courierNames = collect($res->json('rates'))->pluck('courier_name')->all();
        $this->assertContains('JNE REG', $courierNames);
        $this->assertContains('J&T EZ', $courierNames);
        $this->assertContains('JNE JTR', $courierNames);
        $this->assertContains('Indah Cargo', $courierNames);
        $this->assertContains('Sentral Cargo', $courierNames);

        // Area lookup mock
        $areasRes = $this->getJson('/api/shipping/areas?q=surabaya');
        $areasRes->assertStatus(200)
            ->assertJsonPath('data.0.postal_code', '60119');
    }

    public function test_biteship_driver_falls_back_safely_on_error(): void
    {
        Config::set('shipping.driver', 'biteship');
        Config::set('shipping.biteship.api_key', 'test-key');
        Config::set('shipping.biteship.base_url', 'https://api.biteship.com');

        Http::fake([
            'api.biteship.com/v1/rates/couriers' => Http::response(['error' => 'Service unavailable'], 500),
        ]);

        $res = $this->postJson('/api/shipping/rates', [
            'destination_postal_code' => '40115',
            'items' => [
                ['product_id' => $this->bulkyToy->id, 'quantity' => 1],
            ],
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('fallback_used', true)
            ->assertJsonPath('driver', 'mock');
        $this->assertNotEmpty($res->json('rates'));
    }

    public function test_cargo_quote_order_flow_and_admin_quote_assignment(): void
    {
        Mail::fake();

        $midtransMock = Mockery::mock(MidtransService::class);
        $midtransMock->shouldNotReceive('createSnapToken');
        $this->app->instance(MidtransService::class, $midtransMock);

        Sanctum::actingAs($this->customer);

        // Add 3 pcs (triggers tier 1,100,000 => subtotal 3,300,000, weight 36kg volumetric)
        $this->postJson('/api/cart/items', [
            'product_id' => $this->bulkyToy->id,
            'quantity' => 3,
        ])->assertStatus(201);

        // Checkout using manual_cargo_quote mode
        $orderRes = $this->postJson('/api/orders', [
            'shipping_name' => 'Toko Berkah Mainan',
            'shipping_phone' => '081234567890',
            'shipping_address' => 'Jl. Pahlawan No. 10',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60119',
            'shipping_mode' => 'manual_cargo_quote',
            'notes' => 'Mohon info kargo termurah',
        ]);

        $orderRes->assertStatus(201)
            ->assertJsonPath('order.status', 'awaiting_shipping_quote')
            ->assertJsonPath('order.shipping_mode', 'manual_cargo_quote')
            ->assertJsonPath('order.chargeable_weight_gram', 36000)
            ->assertJsonPath('snap_token', null);

        $orderId = $orderRes->json('order.id');
        $order = Order::findOrFail($orderId);

        $this->assertMatchesRegularExpression('#^INV/\d{6}/\d{4}$#', $order->invoice_number);
        $this->assertEquals(0.0, (float) $order->shipping_cost);
        $this->assertEquals(3300000.0, (float) $order->total);

        // Midtrans Snap token must be blocked while awaiting_shipping_quote
        $this->getJson("/api/payments/{$orderId}/snap-token")->assertStatus(422);

        // Admin sets final cargo shipping cost -> pending + email notification
        $updated = app(OrderService::class)->setCargoShippingQuote(
            $order,
            'Indah Cargo',
            185000,
            'Estimasi tiba 4-5 hari kerja'
        );

        $this->assertSame('pending', $updated->status);
        $this->assertSame('Indah Cargo', $updated->courier_name);
        $this->assertEquals(185000.0, (float) $updated->shipping_cost);
        $this->assertEquals(3485000.0, (float) $updated->total);
        $this->assertSame('Estimasi tiba 4-5 hari kerja', $updated->shipping_notes);

        Mail::assertSent(ShippingQuoteReadyMail::class, function (ShippingQuoteReadyMail $mail) {
            return $mail->hasTo($this->customer->email);
        });
    }

    public function test_invoice_pdf_endpoints_for_owner_non_owner_and_admin(): void
    {
        $order = Order::create([
            'user_id' => $this->customer->id,
            'subtotal' => 3300000,
            'shipping_cost' => 150000,
            'total' => 3450000,
            'status' => 'paid',
            'shipping_mode' => 'manual_cargo_quote',
            'chargeable_weight_gram' => 36000,
            'courier_name' => 'JNE JTR',
            'shipping_name' => 'Toko Berkah Mainan',
            'shipping_phone' => '081234567890',
            'shipping_address' => 'Jl. Pahlawan No. 10',
            'shipping_city' => 'Surabaya',
            'shipping_postal_code' => '60119',
        ]);

        $order->items()->create([
            'product_id' => $this->bulkyToy->id,
            'product_name' => $this->bulkyToy->name,
            'product_price' => 1100000,
            'quantity' => 3,
            'subtotal' => 3300000,
        ]);

        // 1. Owner downloads PDF via API
        Sanctum::actingAs($this->customer);
        $pdfRes = $this->get("/api/orders/{$order->id}/invoice-pdf");
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // 2. Different customer cannot download someone else's invoice
        Sanctum::actingAs($this->otherCustomer);
        $this->getJson("/api/orders/{$order->id}/invoice-pdf")->assertStatus(404);

        // 3. Admin downloads PDF via Filament/web route
        $this->actingAs($this->admin, 'web');
        $adminPdf = $this->get("/admin/orders/{$order->id}/invoice-pdf");
        $adminPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $adminPdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $adminPdf->getContent());

        // 4. Customer is forbidden on admin route
        $this->actingAs($this->customer, 'web');
        $this->get("/admin/orders/{$order->id}/invoice-pdf")->assertStatus(403);
    }
}
