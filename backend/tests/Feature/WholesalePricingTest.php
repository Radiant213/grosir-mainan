<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPriceTier;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use App\Services\MediaUrlService;
use App\Services\MidtransService;
use App\Services\OrderService;
use App\Services\PricingService;
use Database\Seeders\WholesaleSettingsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class WholesalePricingTest extends TestCase
{
    protected Category $category;
    protected Product $product;
    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareSchema();
        $this->seed(WholesaleSettingsSeeder::class);

        $this->customer = User::create([
            'name' => 'Pembeli Grosir',
            'email' => 'grosir@example.com',
            'password' => 'password123',
            'role' => 'customer',
        ]);

        $this->category = Category::create([
            'name' => 'Mainan Edukasi',
            'slug' => 'mainan-edukasi',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Balok Kayu Susun 50 Pcs',
            'slug' => 'balok-kayu-susun-50',
            'price' => 50000,
            'stock' => 200,
            'sku' => 'TY-BLK-001',
            'is_active' => true,
            'is_sni' => true,
            'sni_number' => 'SNI ISO 8124-1:2010',
            'age_range' => '3-5 Tahun',
            'moq' => 6,
            'qty_step' => 1,
            'pcs_per_carton' => 24,
            'weight_gram' => 650,
            'length_cm' => 30.00,
            'width_cm' => 20.00,
            'height_cm' => 10.00,
        ]);

        ProductPriceTier::create([
            'product_id' => $this->product->id,
            'min_qty' => 6,
            'price' => 45000,
        ]);

        ProductPriceTier::create([
            'product_id' => $this->product->id,
            'min_qty' => 24,
            'price' => 40000,
        ]);
    }

    protected function prepareSchema(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->artisan('migrate');
            return;
        }

        // Run base schema compatible with SQLite (skipping MySQL-only ENUM alter migration)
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

        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->integer('rating');
            $table->text('comment')->nullable();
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

        // Execute the actual Phase 2 & Phase 3 migrations so they are directly validated
        $migration2 = require database_path('migrations/2026_12_28_000001_add_wholesale_fields_to_products_and_addresses.php');
        $migration2->up();

        $migration3 = require database_path('migrations/2026_12_28_000002_add_cargo_quote_and_invoice_fields_to_orders.php');
        $migration3->up();
    }

    public function test_tiered_pricing_calculation_and_variant_override(): void
    {
        $pricing = app(PricingService::class);

        $this->assertSame(50000.0, $pricing->getEffectiveUnitPrice($this->product, 1));
        $this->assertSame(50000.0, $pricing->getEffectiveUnitPrice($this->product, 5));
        $this->assertSame(45000.0, $pricing->getEffectiveUnitPrice($this->product, 6));
        $this->assertSame(45000.0, $pricing->getEffectiveUnitPrice($this->product, 23));
        $this->assertSame(40000.0, $pricing->getEffectiveUnitPrice($this->product, 24));
        $this->assertSame(40000.0, $pricing->getEffectiveUnitPrice($this->product, 100));

        // Variant-specific tier takes precedence over product-level tier
        $variant = ProductVariant::create([
            'product_id' => $this->product->id,
            'name' => 'Edisi Pastel',
            'price' => 55000,
            'stock' => 50,
            'is_active' => true,
        ]);

        ProductPriceTier::create([
            'product_id' => $this->product->id,
            'variant_id' => $variant->id,
            'min_qty' => 10,
            'price' => 42000,
        ]);

        $this->assertSame(55000.0, $pricing->getEffectiveUnitPrice($this->product->fresh('priceTiers'), 5, $variant));
        $this->assertSame(42000.0, $pricing->getEffectiveUnitPrice($this->product->fresh('priceTiers'), 10, $variant));

        // Volumetric weight check: (30 * 20 * 10) / 6000 = 1 kg = 1000 g
        $this->assertSame(1000.0, $pricing->calculateVolumetricWeightGram($this->product));
    }

    public function test_cart_and_order_use_tiered_pricing(): void
    {
        Mail::fake();

        $midtransMock = Mockery::mock(MidtransService::class);
        $midtransMock->shouldReceive('createSnapToken')->once()->andReturn('mock-snap-token');

        $cartService = app(CartService::class);
        $orderService = new OrderService($cartService, $midtransMock, app(PricingService::class));

        // qty = 5 -> base price 50,000 => subtotal 250,000
        $item = $cartService->addItem($this->customer->id, $this->product->id, 5);
        $this->assertSame(50000.0, $item->unit_price);
        $this->assertSame(250000.0, $item->subtotal);

        // update to qty = 6 -> tier 45,000 => subtotal 270,000
        $item = $cartService->updateItem($this->customer->id, $item->id, 6);
        $this->assertSame(45000.0, $item->unit_price);
        $this->assertSame(270000.0, $item->subtotal);

        // add 18 more -> qty = 24 -> tier 40,000 => total 960,000
        $cartService->addItem($this->customer->id, $this->product->id, 18);
        $cart = $cartService->getCartWithItems($this->customer->id);
        $this->assertSame(960000.0, $cart->total);

        $result = $orderService->createOrder($this->customer->id, [
            'shipping_name' => 'Toko Mainan Jaya',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jl. Pasar Pagi No. 1',
            'shipping_city' => 'Jakarta',
            'shipping_postal_code' => '11220',
            'shipping_cost' => 25000,
        ]);

        $order = $result['order'];
        $this->assertEquals(960000.0, (float) $order->subtotal);
        $this->assertEquals(985000.0, (float) $order->total);
        $this->assertEquals(40000.0, (float) $order->items->first()->product_price);
        $this->assertEquals(960000.0, (float) $order->items->first()->subtotal);
    }

    public function test_enforce_moq_toggle_controls_cart_and_api_validation(): void
    {
        Sanctum::actingAs($this->customer);

        // Default enforce_moq = false: buying 1 pcs succeeds despite moq = 6
        $this->assertFalse(Setting::getValue('enforce_moq'));
        $resAllowed = $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 1,
        ]);
        $resAllowed->assertStatus(201);

        // Clear cart and turn enforce_moq ON
        $this->deleteJson('/api/cart/clear')->assertStatus(200);
        Setting::where('key', 'enforce_moq')->update(['value' => '1']);

        // Buying below MOQ (< 6) is rejected
        $resBlocked = $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 3,
        ]);
        $resBlocked->assertStatus(422)
            ->assertJsonFragment(['message' => 'Minimum pembelian untuk Balok Kayu Susun 50 Pcs adalah 6 pcs.']);

        // Buying >= MOQ succeeds
        $resOk = $this->postJson('/api/cart/items', [
            'product_id' => $this->product->id,
            'quantity' => 6,
        ]);
        $resOk->assertStatus(201);
    }

    public function test_wholesale_price_visibility_toggle(): void
    {
        // 1. Public visibility: guest sees price_tiers and wholesale fields
        Setting::where('key', 'wholesale_price_visibility')->update(['value' => 'public']);

        $publicRes = $this->getJson("/api/products/{$this->product->slug}");
        $publicRes->assertStatus(200)
            ->assertJsonPath('product.wholesale_price_locked', false)
            ->assertJsonPath('product.moq', 6)
            ->assertJsonPath('product.pcs_per_carton', 24)
            ->assertJsonPath('product.is_sni', true)
            ->assertJsonPath('product.age_range', '3-5 Tahun')
            ->assertJsonCount(2, 'product.price_tiers');

        // 2. auth_only visibility: guest sees empty price_tiers + locked flag
        Setting::where('key', 'wholesale_price_visibility')->update(['value' => 'auth_only']);

        $lockedRes = $this->getJson("/api/products/{$this->product->slug}");
        $lockedRes->assertStatus(200)
            ->assertJsonPath('product.wholesale_price_locked', true)
            ->assertJsonCount(0, 'product.price_tiers');

        $listLockedRes = $this->getJson('/api/products');
        $listLockedRes->assertStatus(200)
            ->assertJsonPath('data.0.wholesale_price_locked', true)
            ->assertJsonCount(0, 'data.0.price_tiers');

        // 3. auth_only visibility: authenticated Sanctum user sees full price_tiers
        $token = $this->customer->createToken('test-token')->plainTextToken;
        $authRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/products/{$this->product->slug}");

        $authRes->assertStatus(200)
            ->assertJsonPath('product.wholesale_price_locked', false)
            ->assertJsonCount(2, 'product.price_tiers');
    }

    public function test_public_settings_endpoint_exposes_wholesale_defaults(): void
    {
        $response = $this->getJson('/api/settings/public');

        $response->assertStatus(200)
            ->assertJsonPath('settings.wholesale_price_visibility', 'public')
            ->assertJsonPath('settings.enforce_moq', false)
            ->assertJsonPath('settings.enable_cargo_quote', true)
            ->assertJsonPath('settings.cargo_quote_threshold_kg', 30)
            ->assertJsonPath('settings.enable_whatsapp_checkout', true);
    }

    public function test_media_service_converts_uploaded_png_to_webp(): void
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is unavailable.');
        }

        Storage::fake('public');

        $im = imagecreatetruecolor(100, 100);
        $tmpPath = tempnam(sys_get_temp_dir(), 'toy_') . '.png';
        imagepng($im, $tmpPath);
        imagedestroy($im);

        Storage::disk('public')->put('products/sample-toy.png', file_get_contents($tmpPath));
        @unlink($tmpPath);

        $converted = MediaUrlService::convertToWebp('products/sample-toy.png', 'public', 80);

        $this->assertSame('products/sample-toy.webp', $converted);
        $this->assertTrue(Storage::disk('public')->exists('products/sample-toy.webp'));
        $this->assertFalse(Storage::disk('public')->exists('products/sample-toy.png'));
    }
}
