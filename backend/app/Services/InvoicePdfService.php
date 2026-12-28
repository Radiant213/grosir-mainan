<?php

namespace App\Services;

use App\Models\Cms\CmsSetting;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Shipping\ShippingRateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class InvoicePdfService
{
    public function __construct(
        protected ?ShippingRateService $shippingRateService = null,
    ) {
        $this->shippingRateService ??= app(ShippingRateService::class);
    }

    /**
     * Build a DomPDF instance for the formal Indonesian B2B invoice.
     */
    public function makePdf(Order $order): DomPdfWrapper
    {
        if (empty($order->invoice_number)) {
            $order->invoice_number = Order::generateInvoiceNumber();
            $order->saveQuietly();
        }

        $order->loadMissing(['items.product', 'items.variant', 'payment', 'user']);

        $store = $this->loadStoreInfo();
        $weights = $this->shippingRateService->calculateChargeableWeightFromItems($order->items);
        if (! empty($order->chargeable_weight_gram)) {
            $weights['chargeable_weight_gram'] = (int) $order->chargeable_weight_gram;
            $weights['chargeable_weight_kg'] = round($weights['chargeable_weight_gram'] / 1000, 2);
        }

        $statusMeta = $this->resolveStatusMeta((string) $order->status);

        $pdf = Pdf::loadView('pdf.invoice', [
            'order' => $order,
            'store' => $store,
            'weights' => $weights,
            'statusMeta' => $statusMeta,
        ]);

        $pdf->setPaper('a4', 'portrait');
        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isHtml5ParserEnabled', true);

        return $pdf;
    }

    /**
     * Stream the invoice PDF as a file download response (`application/pdf`).
     */
    public function download(Order $order): Response
    {
        $pdf = $this->makePdf($order);
        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) ($order->invoice_number ?: $order->order_number));
        $filename = "Invoice-{$safeNumber}.pdf";

        return $pdf->download($filename);
    }

    protected function resolveStatusMeta(string $status): array
    {
        return match ($status) {
            'paid', 'processing', 'shipped', 'delivered' => [
                'label' => 'LUNAS',
                'bg' => '#dcfce7',
                'color' => '#166534',
                'border' => '#86efac',
            ],
            'awaiting_shipping_quote' => [
                'label' => 'MENUNGGU KONFIRMASI ONGKIR',
                'bg' => '#e0f2fe',
                'color' => '#075985',
                'border' => '#7dd3fc',
            ],
            'cancelled' => [
                'label' => 'DIBATALKAN',
                'bg' => '#ffe4e6',
                'color' => '#9f1239',
                'border' => '#fda4af',
            ],
            default => [
                'label' => 'MENUNGGU PEMBAYARAN',
                'bg' => '#fef3c7',
                'color' => '#92400e',
                'border' => '#fcd34d',
            ],
        };
    }

    protected function loadStoreInfo(): array
    {
        $cmsValues = [];
        if (Schema::hasTable('cms_settings')) {
            $cmsValues = CmsSetting::whereIn('key', [
                'site_name',
                'site_tagline',
                'site_address',
                'site_email',
                'site_phone',
                'site_whatsapp',
                'site_logo',
                'footer_payment_methods',
            ])->pluck('value', 'key')->toArray();
        }

        $logoDataUri = null;
        $rawLogo = $cmsValues['site_logo'] ?? null;
        if (! empty($rawLogo) && ! str_starts_with($rawLogo, 'http')) {
            $cleanPath = ltrim(preg_replace('#^/?storage/#', '', $rawLogo), '/');
            if (Storage::disk('public')->exists($cleanPath)) {
                $abs = Storage::disk('public')->path($cleanPath);
                $mime = @mime_content_type($abs) ?: 'image/png';
                $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($abs));
            }
        }

        $whatsappAdmin = Schema::hasTable('settings')
            ? (string) (Setting::getValue('whatsapp_admin_number', '') ?: '')
            : '';

        $bankInfo = Schema::hasTable('settings')
            ? (string) (Setting::getValue('bank_account_info', '') ?: '')
            : '';

        return [
            'name' => $cmsValues['site_name'] ?? config('app.name', 'Toko Grosir Mainan'),
            'tagline' => $cmsValues['site_tagline'] ?? 'Pusat Grosir & Distributor Mainan Anak Ber-SNI',
            'address' => $cmsValues['site_address'] ?? '',
            'email' => $cmsValues['site_email'] ?? '',
            'phone' => $cmsValues['site_phone'] ?? '',
            'whatsapp' => $whatsappAdmin ?: ($cmsValues['site_whatsapp'] ?? ''),
            'logo_data_uri' => $logoDataUri,
            'payment_methods' => $cmsValues['footer_payment_methods'] ?? 'Midtrans (VA / QRIS / E-Wallet), Transfer Bank',
            'bank_account_info' => $bankInfo,
        ];
    }
}
