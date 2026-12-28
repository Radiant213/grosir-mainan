<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class WholesaleSettingsSeeder extends Seeder
{
    /**
     * Seed default wholesale, shipping, and WhatsApp settings idempotently.
     */
    public function run(): void
    {
        $defaults = [
            [
                'key' => 'wholesale_price_visibility',
                'label' => 'Visibilitas Harga Grosir (public / auth_only)',
                'value' => 'public',
                'type' => 'text',
                'group' => 'wholesale',
            ],
            [
                'key' => 'enforce_moq',
                'label' => 'Wajibkan Minimum Order (MOQ)',
                'value' => '0',
                'type' => 'boolean',
                'group' => 'wholesale',
            ],
            [
                'key' => 'enable_cargo_quote',
                'label' => 'Aktifkan Konfirmasi Ongkir Kargo',
                'value' => '1',
                'type' => 'boolean',
                'group' => 'shipping',
            ],
            [
                'key' => 'cargo_quote_threshold_kg',
                'label' => 'Batas Berat Saran Kargo (kg)',
                'value' => '30',
                'type' => 'number',
                'group' => 'shipping',
            ],
            [
                'key' => 'store_origin_postal_code',
                'label' => 'Kode Pos Gudang Asal',
                'value' => '',
                'type' => 'text',
                'group' => 'shipping',
            ],
            [
                'key' => 'store_origin_area_id',
                'label' => 'Area ID Gudang Asal',
                'value' => '',
                'type' => 'text',
                'group' => 'shipping',
            ],
            [
                'key' => 'whatsapp_admin_number',
                'label' => 'Nomor WhatsApp Admin',
                'value' => '',
                'type' => 'text',
                'group' => 'whatsapp',
            ],
            [
                'key' => 'enable_whatsapp_checkout',
                'label' => 'Aktifkan Checkout via WhatsApp',
                'value' => '1',
                'type' => 'boolean',
                'group' => 'whatsapp',
            ],
            [
                'key' => 'enable_catalog_download',
                'label' => 'Aktifkan Download Katalog Grosir (PDF/Excel)',
                'value' => '1',
                'type' => 'boolean',
                'group' => 'wholesale',
            ],
        ];

        foreach ($defaults as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                [
                    'label' => $setting['label'],
                    'value' => $setting['value'],
                    'type' => $setting['type'],
                    'group' => $setting['group'],
                ]
            );
        }
    }
}
