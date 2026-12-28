<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    /**
     * Get public settings (shipping rates, wholesale toggles, WhatsApp checkout).
     */
    public function index()
    {
        $defaults = [
            'shipping_rate_regular' => 0.0,
            'shipping_rate_express' => 0.0,
            'wholesale_price_visibility' => 'public',
            'enforce_moq' => false,
            'enable_cargo_quote' => true,
            'cargo_quote_threshold_kg' => 30.0,
            'store_origin_postal_code' => '',
            'store_origin_area_id' => '',
            'whatsapp_admin_number' => '',
            'enable_whatsapp_checkout' => true,
            'enable_catalog_download' => true,
        ];

        $saved = Setting::whereIn('key', array_keys($defaults))
            ->get()
            ->keyBy('key')
            ->map(function (Setting $setting) {
                return match ($setting->type) {
                    'number' => (float) $setting->value,
                    'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
                    'json' => json_decode($setting->value, true),
                    default => $setting->value,
                };
            })
            ->toArray();

        return response()->json([
            'settings' => array_merge($defaults, $saved),
        ]);
    }
}
