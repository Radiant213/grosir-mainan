<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'sku')) {
                $table->string('sku')->unique()->nullable();
            }
            if (! Schema::hasColumn('products', 'is_sni')) {
                $table->boolean('is_sni')->default(false)->after('is_featured');
            }
            if (! Schema::hasColumn('products', 'sni_number')) {
                $table->string('sni_number')->nullable()->after('is_sni');
            }
            if (! Schema::hasColumn('products', 'age_range')) {
                $table->string('age_range')->nullable()->after('sni_number');
            }
            if (! Schema::hasColumn('products', 'moq')) {
                $table->unsignedInteger('moq')->default(1)->after('age_range');
            }
            if (! Schema::hasColumn('products', 'qty_step')) {
                $table->unsignedInteger('qty_step')->default(1)->after('moq');
            }
            if (! Schema::hasColumn('products', 'pcs_per_carton')) {
                $table->unsignedInteger('pcs_per_carton')->nullable()->after('qty_step');
            }
            if (! Schema::hasColumn('products', 'weight_gram')) {
                $table->unsignedInteger('weight_gram')->default(500)->after('pcs_per_carton');
            }
            if (! Schema::hasColumn('products', 'length_cm')) {
                $table->decimal('length_cm', 8, 2)->nullable()->after('weight_gram');
            }
            if (! Schema::hasColumn('products', 'width_cm')) {
                $table->decimal('width_cm', 8, 2)->nullable()->after('length_cm');
            }
            if (! Schema::hasColumn('products', 'height_cm')) {
                $table->decimal('height_cm', 8, 2)->nullable()->after('width_cm');
            }
        });

        if (! Schema::hasTable('product_price_tiers')) {
            Schema::create('product_price_tiers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->unsignedInteger('min_qty');
                $table->decimal('price', 12, 2);
                $table->timestamps();

                $table->index(['product_id', 'variant_id', 'min_qty']);
            });
        }

        Schema::table('addresses', function (Blueprint $table) {
            if (! Schema::hasColumn('addresses', 'postal_code')) {
                $table->string('postal_code', 10)->nullable()->after('city');
            }
            if (! Schema::hasColumn('addresses', 'area_id')) {
                $table->string('area_id')->nullable()->after('postal_code');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_price_tiers');

        Schema::table('products', function (Blueprint $table) {
            $columns = [
                'is_sni',
                'sni_number',
                'age_range',
                'moq',
                'qty_step',
                'pcs_per_carton',
                'weight_gram',
                'length_cm',
                'width_cm',
                'height_cm',
            ];

            $existing = array_filter($columns, fn (string $col) => Schema::hasColumn('products', $col));
            if (! empty($existing)) {
                $table->dropColumn($existing);
            }
        });

        Schema::table('addresses', function (Blueprint $table) {
            if (Schema::hasColumn('addresses', 'area_id')) {
                $table->dropColumn('area_id');
            }
        });
    }
};
