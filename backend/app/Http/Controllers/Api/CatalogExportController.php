<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cms\CmsSetting;
use App\Models\Product;
use App\Models\Setting;
use App\Services\PricingService;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CatalogExportController extends Controller
{
    public function __construct(
        protected PricingService $pricingService
    ) {}

    /**
     * Export active wholesale catalog as PDF or XLSX.
     */
    public function export(Request $request)
    {
        $enabled = (bool) Setting::getValue('enable_catalog_download', true);
        if (! $enabled) {
            return response()->json([
                'message' => 'Fitur download katalog sedang dinonaktifkan oleh admin.',
            ], 403);
        }

        $format = strtolower((string) $request->query('format', 'pdf'));
        if (! in_array($format, ['pdf', 'xlsx'], true)) {
            return response()->json([
                'message' => 'Format tidak valid. Gunakan pdf atau xlsx.',
            ], 422);
        }

        $user = $request->user('sanctum') ?? $request->user();
        $showTiers = $this->pricingService->isWholesalePriceVisible($user);

        $products = Product::active()
            ->with(['category', 'priceTiers'])
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        $storeName = 'Toko Grosir Mainan';
        if (Schema::hasTable('cms_settings')) {
            $storeName = CmsSetting::where('key', 'site_name')->value('value') ?: $storeName;
        }

        if ($format === 'xlsx') {
            $headers = [
                'SKU',
                'Nama Produk',
                'Kategori',
                'SNI',
                'Usia',
                'MOQ (pcs)',
                'Isi/Karton',
                'Stok',
                'Berat (g)',
                'Harga Dasar (Rp)',
                $showTiers ? 'Tier Harga Grosir' : 'Status Harga Grosir',
            ];

            $rows = $products->map(function (Product $p) use ($showTiers) {
                $tierText = $showTiers
                    ? $p->priceTiers
                        ->whereNull('variant_id')
                        ->sortBy('min_qty')
                        ->map(fn ($t) => $t->min_qty . '+ pcs: Rp ' . number_format((float) $t->price, 0, ',', '.'))
                        ->implode(' | ')
                    : 'Login untuk melihat harga grosir';

                return [
                    $p->sku ?: '-',
                    $p->name,
                    $p->category?->name ?: '-',
                    $p->is_sni ? ('Ya' . ($p->sni_number ? ' (' . $p->sni_number . ')' : '')) : 'Tidak',
                    $p->age_range ?: '-',
                    (string) ($p->moq ?? 1),
                    $p->pcs_per_carton ? (string) $p->pcs_per_carton : '-',
                    (string) $p->stock,
                    (string) ($p->weight_gram ?: $p->weight ?: 500),
                    number_format((float) $p->effective_price, 0, ',', '.'),
                    $tierText ?: '-',
                ];
            })->all();

            return SimpleXlsxExporter::download(
                'Katalog_Grosir_' . date('Ymd') . '.xlsx',
                $headers,
                $rows,
                'Katalog Grosir'
            );
        }

        $pdf = Pdf::loadView('pdf.catalog', [
            'storeName' => $storeName,
            'products' => $products,
            'showTiers' => $showTiers,
            'generatedAt' => now()->format('d/m/Y H:i') . ' WIB',
        ]);
        $pdf->setPaper('a4', 'landscape');
        $pdf->setOption('isRemoteEnabled', false);

        return $pdf->download('Katalog_Grosir_' . date('Ymd') . '.pdf');
    }
}
