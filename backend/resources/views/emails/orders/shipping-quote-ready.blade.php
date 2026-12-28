<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Ongkir Kargo Ditetapkan</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; line-height: 1.6; color: #1e293b; margin: 0; padding: 20px; background-color: #f8fafc; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0; }
        .header { background: #0f172a; color: #ffffff; padding: 24px; text-align: center; }
        .content { padding: 24px; }
        .box { background: #f1f5f9; border-radius: 8px; padding: 14px 16px; margin: 16px 0; font-size: 14px; }
        .table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 14px; }
        .table td { padding: 8px 4px; border-bottom: 1px solid #e2e8f0; }
        .total { font-weight: bold; font-size: 16px; color: #0f172a; }
        .footer { text-align: center; padding: 16px; font-size: 12px; color: #64748b; background: #f8fafc; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 style="margin:0; font-size:20px;">Ongkir Kargo Telah Ditetapkan</h1>
            <p style="margin:6px 0 0 0; opacity:0.85; font-size:13px;">
                Invoice: {{ $order->invoice_number ?: $order->order_number }}
            </p>
        </div>
        <div class="content">
            <p>Halo <strong>{{ $order->shipping_name }}</strong>,</p>
            <p>Admin kami telah menetapkan ongkos kirim kargo untuk pesanan <strong>#{{ $order->order_number }}</strong>. Silakan lanjutkan pembayaran melalui dashboard akun Anda.</p>

            <div class="box">
                <strong>Ekspedisi / Kargo:</strong> {{ $order->courier_name ?: '-' }}<br>
                <strong>Berat Tagih:</strong> {{ number_format(($order->chargeable_weight_gram ?? 0) / 1000, 2, ',', '.') }} kg<br>
                @if($order->shipping_notes)
                <strong>Catatan Admin:</strong> {{ $order->shipping_notes }}<br>
                @endif
            </div>

            <table class="table">
                <tr>
                    <td>Subtotal Produk</td>
                    <td style="text-align:right;">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td>Ongkos Kirim Kargo</td>
                    <td style="text-align:right;">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
                </tr>
                <tr class="total">
                    <td>Total Tagihan</td>
                    <td style="text-align:right;">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                </tr>
            </table>
        </div>
        <div class="footer">
            &copy; {{ date('Y') }} {{ config('app.name') }}.
        </div>
    </div>
</body>
</html>
