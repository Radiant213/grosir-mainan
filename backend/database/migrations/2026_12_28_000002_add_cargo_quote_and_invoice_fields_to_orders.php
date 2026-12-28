<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'shipping_mode')) {
                $table->string('shipping_mode')->default('auto_courier')->after('status');
            }
            if (! Schema::hasColumn('orders', 'chargeable_weight_gram')) {
                $table->unsignedInteger('chargeable_weight_gram')->nullable()->after('shipping_mode');
            }
            if (! Schema::hasColumn('orders', 'shipping_notes')) {
                $table->text('shipping_notes')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('orders', 'invoice_number')) {
                $table->string('invoice_number')->nullable()->unique()->after('order_number');
            }
        });

        // Extend ENUM status on MySQL/MariaDB; SQLite keeps flexible string column
        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE orders MODIFY COLUMN status ENUM("
                . "'awaiting_shipping_quote', 'pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'"
                . ") DEFAULT 'pending'"
            );
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::table('orders')
                ->where('status', 'awaiting_shipping_quote')
                ->update(['status' => 'pending']);

            DB::statement(
                "ALTER TABLE orders MODIFY COLUMN status ENUM("
                . "'pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'"
                . ") DEFAULT 'pending'"
            );
        }

        Schema::table('orders', function (Blueprint $table) {
            $columns = ['shipping_mode', 'chargeable_weight_gram', 'shipping_notes', 'invoice_number'];
            $existing = array_filter($columns, fn (string $col) => Schema::hasColumn('orders', $col));
            if (! empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
