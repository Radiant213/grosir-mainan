<?php

namespace App\Services\Shipping;

use App\Models\CartItem;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShippingRateService
{
    /**
     * Calculate volumetric weight for a single unit in grams: (L * W * H / 6000) * 1000.
     */
    public function calculateVolumetricWeightGram(?float $lengthCm, ?float $widthCm, ?float $heightCm): float
    {
        if (! $lengthCm || ! $widthCm || ! $heightCm || $lengthCm <= 0 || $widthCm <= 0 || $heightCm <= 0) {
            return 0.0;
        }

        return round((($lengthCm * $widthCm * $heightCm) / 6000) * 1000, 2);
    }

    /**
     * Calculate actual, volumetric, and chargeable weight for a single product & quantity.
     *
     * @return array{actual_weight_gram: int, volumetric_weight_gram: float, chargeable_weight_gram: int}
     */
    public function calculateProductWeightGram(Product $product, int $quantity = 1): array
    {
        $qty = max(1, $quantity);
        $actualUnit = (float) ($product->weight_gram ?: $product->weight ?: 500);
        $volumetricUnit = $this->calculateVolumetricWeightGram(
            $product->length_cm !== null ? (float) $product->length_cm : null,
            $product->width_cm !== null ? (float) $product->width_cm : null,
            $product->height_cm !== null ? (float) $product->height_cm : null,
        );
        $chargeableUnit = max($actualUnit, $volumetricUnit);

        return [
            'actual_weight_gram' => (int) ceil($actualUnit * $qty),
            'volumetric_weight_gram' => round($volumetricUnit * $qty, 2),
            'chargeable_weight_gram' => (int) ceil($chargeableUnit * $qty),
        ];
    }

    /**
     * Aggregate actual, volumetric, and chargeable weight from CartItem/OrderItem models or raw arrays.
     *
     * @return array{actual_weight_gram: int, volumetric_weight_gram: float, chargeable_weight_gram: int, chargeable_weight_kg: float}
     */
    public function calculateChargeableWeightFromItems(iterable $items): array
    {
        $actualTotal = 0;
        $volumetricTotal = 0.0;
        $chargeableTotal = 0;

        foreach ($items as $item) {
            if ($item instanceof CartItem || $item instanceof OrderItem) {
                $qty = max(1, (int) $item->quantity);
                $product = $item->product;
                if ($product) {
                    $w = $this->calculateProductWeightGram($product, $qty);
                } else {
                    $w = [
                        'actual_weight_gram' => 500 * $qty,
                        'volumetric_weight_gram' => 0.0,
                        'chargeable_weight_gram' => 500 * $qty,
                    ];
                }
            } elseif (is_array($item)) {
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                if (isset($item['product']) && $item['product'] instanceof Product) {
                    $w = $this->calculateProductWeightGram($item['product'], $qty);
                } else {
                    $actualUnit = (float) ($item['weight_gram'] ?? $item['weight'] ?? 500);
                    $volumetricUnit = $this->calculateVolumetricWeightGram(
                        isset($item['length_cm']) ? (float) $item['length_cm'] : null,
                        isset($item['width_cm']) ? (float) $item['width_cm'] : null,
                        isset($item['height_cm']) ? (float) $item['height_cm'] : null,
                    );
                    $w = [
                        'actual_weight_gram' => (int) ceil($actualUnit * $qty),
                        'volumetric_weight_gram' => round($volumetricUnit * $qty, 2),
                        'chargeable_weight_gram' => (int) ceil(max($actualUnit, $volumetricUnit) * $qty),
                    ];
                }
            } else {
                continue;
            }

            $actualTotal += $w['actual_weight_gram'];
            $volumetricTotal += $w['volumetric_weight_gram'];
            $chargeableTotal += $w['chargeable_weight_gram'];
        }

        return [
            'actual_weight_gram' => (int) $actualTotal,
            'volumetric_weight_gram' => round($volumetricTotal, 2),
            'chargeable_weight_gram' => (int) $chargeableTotal,
            'chargeable_weight_kg' => round($chargeableTotal / 1000, 2),
        ];
    }

    /**
     * Fetch shipping rate estimates based on active driver (mock | biteship | rajaongkir).
     */
    public function getRates(array $params, iterable $items): array
    {
        $weights = $this->calculateChargeableWeightFromItems($items);
        $chargeableGram = max(1, $weights['chargeable_weight_gram']);
        $chargeableKg = $weights['chargeable_weight_kg'];

        $originPostal = (string) (Setting::getValue('store_origin_postal_code', '11220') ?: '11220');
        $originAreaId = (string) (Setting::getValue('store_origin_area_id', '') ?: '');
        $destinationPostal = (string) ($params['destination_postal_code'] ?? '');
        $destinationAreaId = (string) ($params['destination_area_id'] ?? '');
        $thresholdKg = (float) Setting::getValue('cargo_quote_threshold_kg', 30);
        $enableCargoQuote = (bool) Setting::getValue('enable_cargo_quote', true);

        $driver = strtolower((string) config('shipping.driver', 'mock'));
        $fallbackUsed = false;

        $rates = match ($driver) {
            'biteship' => $this->fetchBiteshipRates($originPostal, $originAreaId, $destinationPostal, $destinationAreaId, $chargeableGram, $fallbackUsed),
            'rajaongkir' => $this->fetchRajaOngkirRates($originAreaId ?: $originPostal, $destinationAreaId ?: $destinationPostal, $chargeableGram, $fallbackUsed),
            default => $this->buildMockRates($destinationPostal, $chargeableGram),
        };

        return [
            'driver' => $fallbackUsed ? 'mock' : $driver,
            'fallback_used' => $fallbackUsed,
            'origin_postal_code' => $originPostal,
            'destination_postal_code' => $destinationPostal ?: null,
            'destination_area_id' => $destinationAreaId ?: null,
            'weights' => $weights,
            'enable_cargo_quote' => $enableCargoQuote,
            'cargo_quote_threshold_kg' => $thresholdKg,
            'suggest_cargo_quote' => $chargeableKg >= $thresholdKg,
            'rates' => $rates,
        ];
    }

    /**
     * Search Indonesian postal codes / areas using the configured driver.
     */
    public function searchAreas(string $query): array
    {
        $query = trim($query);
        $driver = strtolower((string) config('shipping.driver', 'mock'));

        if ($driver === 'biteship' && $query !== '') {
            $apiKey = (string) config('shipping.biteship.api_key', '');
            if ($apiKey !== '') {
                try {
                    $response = Http::withToken($apiKey)
                        ->timeout((int) config('shipping.biteship.timeout', 10))
                        ->get(config('shipping.biteship.base_url') . '/v1/maps/areas', [
                            'countries' => 'ID',
                            'input' => $query,
                            'type' => 'single',
                        ]);

                    if ($response->successful()) {
                        $areas = $response->json('areas', []);
                        return collect($areas)->map(fn (array $a) => [
                            'area_id' => $a['id'] ?? null,
                            'name' => $a['name'] ?? '',
                            'city' => $a['administrative_division_level_2_name'] ?? '',
                            'province' => $a['administrative_division_level_1_name'] ?? '',
                            'postal_code' => (string) ($a['postal_code'] ?? ''),
                        ])->values()->all();
                    }
                } catch (\Throwable $e) {
                    Log::warning('Biteship area search failed, falling back to mock: ' . $e->getMessage());
                }
            }
        }

        if ($driver === 'rajaongkir' && $query !== '') {
            $apiKey = (string) config('shipping.rajaongkir.api_key', '');
            if ($apiKey !== '') {
                try {
                    $response = Http::withHeaders(['key' => $apiKey])
                        ->timeout((int) config('shipping.rajaongkir.timeout', 10))
                        ->get(config('shipping.rajaongkir.base_url') . '/destination/domestic-destination', [
                            'search' => $query,
                            'limit' => 15,
                        ]);

                    if ($response->successful()) {
                        $data = $response->json('data', []);
                        return collect($data)->map(fn (array $a) => [
                            'area_id' => (string) ($a['id'] ?? ''),
                            'name' => $a['label'] ?? ($a['subdistrict_name'] ?? ''),
                            'city' => $a['city_name'] ?? '',
                            'province' => $a['province_name'] ?? '',
                            'postal_code' => (string) ($a['zip_code'] ?? ''),
                        ])->values()->all();
                    }
                } catch (\Throwable $e) {
                    Log::warning('RajaOngkir area search failed, falling back to mock: ' . $e->getMessage());
                }
            }
        }

        return $this->searchMockAreas($query);
    }

    protected function fetchBiteshipRates(
        string $originPostal,
        string $originAreaId,
        string $destinationPostal,
        string $destinationAreaId,
        int $chargeableGram,
        bool &$fallbackUsed
    ): array {
        $apiKey = (string) config('shipping.biteship.api_key', '');
        if ($apiKey === '' || ($destinationPostal === '' && $destinationAreaId === '')) {
            $fallbackUsed = true;
            return $this->buildMockRates($destinationPostal, $chargeableGram);
        }

        $payload = [
            'couriers' => config('shipping.biteship.couriers'),
            'items' => [[
                'name' => 'Paket Grosir Mainan',
                'value' => 100000,
                'weight' => $chargeableGram,
                'quantity' => 1,
            ]],
        ];

        if ($originAreaId !== '') {
            $payload['origin_area_id'] = $originAreaId;
        } else {
            $payload['origin_postal_code'] = (int) $originPostal;
        }

        if ($destinationAreaId !== '') {
            $payload['destination_area_id'] = $destinationAreaId;
        } else {
            $payload['destination_postal_code'] = (int) $destinationPostal;
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout((int) config('shipping.biteship.timeout', 10))
                ->post(config('shipping.biteship.base_url') . '/v1/rates/couriers', $payload);

            if ($response->successful()) {
                $pricing = $response->json('pricing', []);
                if (! empty($pricing)) {
                    return collect($pricing)->map(function (array $p) use ($chargeableGram) {
                        $service = strtoupper((string) ($p['courier_service_name'] ?? $p['service_type'] ?? 'REG'));
                        $isCargo = str_contains($service, 'JTR') || str_contains($service, 'CARGO') || str_contains($service, 'TRUCK');

                        return [
                            'courier_code' => strtolower((string) ($p['courier_code'] ?? '')),
                            'courier_name' => $p['courier_name'] ?? strtoupper((string) ($p['courier_code'] ?? '')),
                            'service' => $p['courier_service_name'] ?? '',
                            'category' => $isCargo ? 'cargo' : 'regular',
                            'cost' => (int) ($p['price'] ?? 0),
                            'etd' => $p['duration'] ?? '-',
                            'billed_weight_kg' => round($chargeableGram / 1000, 2),
                        ];
                    })->values()->all();
                }
            }

            Log::warning('Biteship rates returned non-OK status', ['status' => $response->status()]);
        } catch (\Throwable $e) {
            Log::warning('Biteship rates error, falling back to mock: ' . $e->getMessage());
        }

        $fallbackUsed = true;
        return $this->buildMockRates($destinationPostal, $chargeableGram);
    }

    protected function fetchRajaOngkirRates(
        string $origin,
        string $destination,
        int $chargeableGram,
        bool &$fallbackUsed
    ): array {
        $apiKey = (string) config('shipping.rajaongkir.api_key', '');
        if ($apiKey === '' || $destination === '') {
            $fallbackUsed = true;
            return $this->buildMockRates($destination, $chargeableGram);
        }

        try {
            $response = Http::withHeaders(['key' => $apiKey])
                ->asForm()
                ->timeout((int) config('shipping.rajaongkir.timeout', 10))
                ->post(config('shipping.rajaongkir.base_url') . '/calculate/domestic-cost', [
                    'origin' => $origin,
                    'destination' => $destination,
                    'weight' => $chargeableGram,
                    'courier' => config('shipping.rajaongkir.couriers', 'jne:jnt:sicepat:pos'),
                ]);

            if ($response->successful()) {
                $data = $response->json('data', []);
                if (! empty($data)) {
                    return collect($data)->map(function (array $row) use ($chargeableGram) {
                        $service = strtoupper((string) ($row['service'] ?? ''));
                        $isCargo = str_contains($service, 'JTR') || str_contains($service, 'CARGO');

                        return [
                            'courier_code' => strtolower((string) ($row['code'] ?? '')),
                            'courier_name' => $row['name'] ?? strtoupper((string) ($row['code'] ?? '')),
                            'service' => $service,
                            'category' => $isCargo ? 'cargo' : 'regular',
                            'cost' => (int) ($row['cost'] ?? 0),
                            'etd' => $row['etd'] ?? '-',
                            'billed_weight_kg' => round($chargeableGram / 1000, 2),
                        ];
                    })->values()->all();
                }
            }

            Log::warning('RajaOngkir rates returned non-OK status', ['status' => $response->status()]);
        } catch (\Throwable $e) {
            Log::warning('RajaOngkir rates error, falling back to mock: ' . $e->getMessage());
        }

        $fallbackUsed = true;
        return $this->buildMockRates($destination, $chargeableGram);
    }

    /**
     * Realistic Indonesian courier & cargo estimates based on chargeable weight and postal zone.
     */
    protected function buildMockRates(string $destinationPostal, int $chargeableGram): array
    {
        $regularKg = max(1, (int) ceil($chargeableGram / 1000));
        $cargoKg = max(10, (int) ceil($chargeableGram / 1000)); // Typical cargo minimum 10 kg

        $prefix = substr(preg_replace('/\D/', '', $destinationPostal), 0, 1);
        $zoneMultiplier = match ($prefix) {
            '1' => 1.0, // Jabodetabek
            '2', '3', '4', '5', '6' => 1.5, // Jawa & Bali/Sumatra dekat
            '7', '8', '9' => 2.4, // Luar Jawa / Indonesia Timur
            default => 1.3,
        };

        $etdRegular = match ($prefix) {
            '1' => '1-2 hari',
            '2', '3', '4', '5', '6' => '2-4 hari',
            '7', '8', '9' => '4-7 hari',
            default => '2-4 hari',
        };

        $etdCargo = match ($prefix) {
            '1' => '2-4 hari',
            '2', '3', '4', '5', '6' => '3-6 hari',
            '7', '8', '9' => '6-12 hari',
            default => '3-7 hari',
        };

        return [
            [
                'courier_code' => 'jne',
                'courier_name' => 'JNE REG',
                'service' => 'REG',
                'category' => 'regular',
                'cost' => (int) (round((9000 * $zoneMultiplier * $regularKg) / 500) * 500),
                'etd' => $etdRegular,
                'billed_weight_kg' => $regularKg,
            ],
            [
                'courier_code' => 'jnt',
                'courier_name' => 'J&T EZ',
                'service' => 'EZ',
                'category' => 'regular',
                'cost' => (int) (round((8500 * $zoneMultiplier * $regularKg) / 500) * 500),
                'etd' => $etdRegular,
                'billed_weight_kg' => $regularKg,
            ],
            [
                'courier_code' => 'jne_jtr',
                'courier_name' => 'JNE JTR',
                'service' => 'JTR (Kargo, min. 10 kg)',
                'category' => 'cargo',
                'cost' => (int) (round((3500 * $zoneMultiplier * $cargoKg) / 500) * 500),
                'etd' => $etdCargo,
                'billed_weight_kg' => $cargoKg,
            ],
            [
                'courier_code' => 'indah_cargo',
                'courier_name' => 'Indah Cargo',
                'service' => 'Darat/Kargo (min. 10 kg)',
                'category' => 'cargo',
                'cost' => (int) (round((3000 * $zoneMultiplier * $cargoKg) / 500) * 500),
                'etd' => $etdCargo,
                'billed_weight_kg' => $cargoKg,
            ],
            [
                'courier_code' => 'sentral_cargo',
                'courier_name' => 'Sentral Cargo',
                'service' => 'Kargo Darat (min. 10 kg)',
                'category' => 'cargo',
                'cost' => (int) (round((3200 * $zoneMultiplier * $cargoKg) / 500) * 500),
                'etd' => $etdCargo,
                'billed_weight_kg' => $cargoKg,
            ],
        ];
    }

    protected function searchMockAreas(string $query): array
    {
        $catalog = [
            ['area_id' => 'ID-JKT-11220', 'name' => 'Tambora, Jakarta Barat', 'city' => 'Jakarta Barat', 'province' => 'DKI Jakarta', 'postal_code' => '11220'],
            ['area_id' => 'ID-JKT-10110', 'name' => 'Gambir, Jakarta Pusat', 'city' => 'Jakarta Pusat', 'province' => 'DKI Jakarta', 'postal_code' => '10110'],
            ['area_id' => 'ID-JKT-12190', 'name' => 'Kebayoran Baru, Jakarta Selatan', 'city' => 'Jakarta Selatan', 'province' => 'DKI Jakarta', 'postal_code' => '12190'],
            ['area_id' => 'ID-TGR-15111', 'name' => 'Tangerang, Banten', 'city' => 'Kota Tangerang', 'province' => 'Banten', 'postal_code' => '15111'],
            ['area_id' => 'ID-BKS-17111', 'name' => 'Bekasi Timur, Bekasi', 'city' => 'Kota Bekasi', 'province' => 'Jawa Barat', 'postal_code' => '17111'],
            ['area_id' => 'ID-DPK-16411', 'name' => 'Pancoran Mas, Depok', 'city' => 'Kota Depok', 'province' => 'Jawa Barat', 'postal_code' => '16411'],
            ['area_id' => 'ID-BDG-40115', 'name' => 'Bandung Wetan, Bandung', 'city' => 'Kota Bandung', 'province' => 'Jawa Barat', 'postal_code' => '40115'],
            ['area_id' => 'ID-SMG-50132', 'name' => 'Semarang Tengah, Semarang', 'city' => 'Kota Semarang', 'province' => 'Jawa Tengah', 'postal_code' => '50132'],
            ['area_id' => 'ID-YGY-55213', 'name' => 'Gondokusuman, Yogyakarta', 'city' => 'Kota Yogyakarta', 'province' => 'DI Yogyakarta', 'postal_code' => '55213'],
            ['area_id' => 'ID-SBY-60119', 'name' => 'Genteng, Surabaya', 'city' => 'Kota Surabaya', 'province' => 'Jawa Timur', 'postal_code' => '60119'],
            ['area_id' => 'ID-DPS-80112', 'name' => 'Denpasar Barat, Denpasar', 'city' => 'Kota Denpasar', 'province' => 'Bali', 'postal_code' => '80112'],
            ['area_id' => 'ID-MDN-20111', 'name' => 'Medan Kota, Medan', 'city' => 'Kota Medan', 'province' => 'Sumatera Utara', 'postal_code' => '20111'],
            ['area_id' => 'ID-PLB-30114', 'name' => 'Ilir Barat I, Palembang', 'city' => 'Kota Palembang', 'province' => 'Sumatera Selatan', 'postal_code' => '30114'],
            ['area_id' => 'ID-MKS-90111', 'name' => 'Ujung Pandang, Makassar', 'city' => 'Kota Makassar', 'province' => 'Sulawesi Selatan', 'postal_code' => '90111'],
        ];

        if ($query === '') {
            return $catalog;
        }

        $needle = mb_strtolower($query);

        return array_values(array_filter($catalog, function (array $area) use ($needle) {
            return str_contains(mb_strtolower($area['name']), $needle)
                || str_contains(mb_strtolower($area['city']), $needle)
                || str_contains(mb_strtolower($area['province']), $needle)
                || str_contains($area['postal_code'], $needle);
        }));
    }
}
