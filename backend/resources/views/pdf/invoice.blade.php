<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->invoice_number ?: $order->order_number }}</title>
    <style>
        @page { margin: 28px 32px; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10.5px;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .kop-table { border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .kop-logo { max-height: 44px; max-width: 150px; margin-bottom: 4px; }
        .store-name { font-size: 16px; font-weight: bold; color: #0f172a; margin: 0; }
        .store-sub { font-size: 9.5px; color: #475569; margin-top: 2px; }
        .inv-title { font-size: 20px; font-weight: bold; color: #0f172a; letter-spacing: 1px; margin: 0; }
        .inv-meta { font-size: 9.5px; color: #334155; margin-top: 3px; }
        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.4px;
            margin-top: 6px;
        }
        .box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 10px 12px;
            vertical-align: top;
        }
        .box-label {
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .items-table { margin-top: 16px; margin-bottom: 14px; }
        .items-table th {
            background-color: #0f172a;
            color: #ffffff;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 8px 8px;
            text-align: left;
            border: 1px solid #0f172a;
        }
        .items-table td {
            padding: 7px 8px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
            font-size: 9.8px;
        }
        .items-table tr:nth-child(even) td { background-color: #f8fafc; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary-table td { padding: 5px 8px; font-size: 10px; }
        .summary-total td {
            border-top: 2px solid #0f172a;
            border-bottom: 2px solid #0f172a;
            background-color: #f1f5f9;
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            padding: 8px;
        }
        .note-box {
            background-color: #f8fafc;
            border-left: 3px solid #0f172a;
            padding: 8px 10px;
            font-size: 9.5px;
            margin-top: 12px;
        }
        .footer {
            margin-top: 26px;
            border-top: 1px solid #cbd5e1;
            padding-top: 10px;
            font-size: 8.8px;
            color: #64748b;
        }
    </style>
</head>
<body>
    {{-- KOP TOKO & HEADER INVOICE --}}
    <table class="kop-table">
        <tr>
            <td style="width: 58%; vertical-align: top; padding-bottom: 10px;">
                @if(!empty($store['logo_data_uri']))
                    <img src="{{ $store['logo_data_uri'] }}" alt="Logo" class="kop-logo"><br>
                @endif
                <div class="store-name">{{ $store['name'] }}</div>
                @if(!empty($store['tagline']))
                    <div class="store-sub">{{ $store['tagline'] }}</div>
                @endif
                @if(!empty($store['address']))
                    <div class="store-sub">{{ $store['address'] }}</div>
                @endif
                <div class="store-sub">
                    @if(!empty($store['phone']) || !empty($store['whatsapp']))
                        Telp/WA: {{ $store['whatsapp'] ?: $store['phone'] }}
                    @endif
                    @if(!empty($store['email']))
                        &nbsp;|&nbsp; Email: {{ $store['email'] }}
                    @endif
                </div>
            </td>
            <td style="width: 42%; vertical-align: top; text-align: right; padding-bottom: 10px;">
                <div class="inv-title">INVOICE</div>
                <div class="inv-meta"><strong>No. Invoice:</strong> {{ $order->invoice_number ?: $order->order_number }}</div>
                <div class="inv-meta"><strong>No. Pesanan:</strong> {{ $order->order_number }}</div>
                <div class="inv-meta"><strong>Tanggal:</strong> {{ $order->created_at?->format('d/m/Y H:i') }} WIB</div>
                <div class="badge" style="background-color: {{ $statusMeta['bg'] }}; color: {{ $statusMeta['color'] }}; border: 1px solid {{ $statusMeta['border'] }};">
                    {{ $statusMeta['label'] }}
                </div>
            </td>
        </tr>
    </table>

    {{-- DATA PEMBELI & PENGIRIMAN --}}
    <table>
        <tr>
            <td class="box" style="width: 49%;">
                <div class="box-label">Ditagihkan &amp; Dikirim Kepada</div>
                <strong>{{ $order->shipping_name }}</strong><br>
                @if($order->user?->email)
                    Email: {{ $order->user->email }}<br>
                @endif
                Telp/WA: {{ $order->shipping_phone }}<br>
                {{ $order->shipping_address }}<br>
                {{ trim(($order->shipping_city ?? '') . ' ' . ($order->shipping_postal_code ?? '')) }}
            </td>
            <td style="width: 2%;"></td>
            <td class="box" style="width: 49%;">
                <div class="box-label">Rincian Pengiriman &amp; Berat</div>
                <strong>Mode:</strong>
                {{ $order->shipping_mode === 'manual_cargo_quote' ? 'Konfirmasi Ongkir Kargo' : 'Ekspedisi Reguler / Kargo' }}<br>
                <strong>Ekspedisi/Kargo:</strong> {{ $order->courier_name ?: 'Menunggu konfirmasi' }}<br>
                @if($order->tracking_number)
                    <strong>No. Resi:</strong> {{ $order->tracking_number }}<br>
                @endif
                <strong>Berat Aktual:</strong> {{ number_format(($weights['actual_weight_gram'] ?? 0) / 1000, 2, ',', '.') }} kg<br>
                <strong>Berat Volumetrik:</strong> {{ number_format(($weights['volumetric_weight_gram'] ?? 0) / 1000, 2, ',', '.') }} kg<br>
                <strong>Berat Tagih:</strong> <strong>{{ number_format(($weights['chargeable_weight_gram'] ?? 0) / 1000, 2, ',', '.') }} kg</strong>
            </td>
        </tr>
    </table>

    {{-- TABEL ITEM --}}
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 14%;">SKU</th>
                <th style="width: 42%;">Nama Produk</th>
                <th style="width: 10%;" class="text-center">Qty</th>
                <th style="width: 17%;" class="text-right">Harga Satuan</th>
                <th style="width: 17%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->variant?->sku ?: ($item->product?->sku ?: '-') }}</td>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if($item->variant_name)
                            <br><span style="color: #64748b; font-size: 8.8px;">Variasi: {{ $item->variant_name }}</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->quantity }} pcs</td>
                    <td class="text-right">Rp {{ number_format($item->product_price, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- RINGKASAN TAGIHAN & INFO PEMBAYARAN --}}
    <table>
        <tr>
            <td style="width: 55%; vertical-align: top; padding-right: 16px;">
                <div class="box">
                    <div class="box-label">Informasi Pembayaran</div>
                    @if(!empty($store['bank_account_info']))
                        {!! nl2br(e($store['bank_account_info'])) !!}<br>
                    @endif
                    <strong>Metode Tersedia:</strong> {{ str_replace(',', ', ', (string) $store['payment_methods']) }}<br>
                    @if($order->payment?->payment_type)
                        <strong>Dibayar via:</strong> {{ strtoupper($order->payment->payment_type) }}
                        @if($order->payment->midtrans_transaction_id)
                            ({{ $order->payment->midtrans_transaction_id }})
                        @endif
                    @endif
                </div>

                @if($order->notes || $order->shipping_notes)
                    <div class="note-box">
                        @if($order->notes)
                            <strong>Catatan Pembeli:</strong> {{ $order->notes }}<br>
                        @endif
                        @if($order->shipping_notes)
                            <strong>Catatan Ongkir/Kargo:</strong> {{ $order->shipping_notes }}
                        @endif
                    </div>
                @endif
            </td>
            <td style="width: 45%; vertical-align: top;">
                <table class="summary-table">
                    <tr>
                        <td>Subtotal Produk</td>
                        <td class="text-right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>
                            Ongkos Kirim
                            @if($order->courier_name)
                                <br><span style="font-size: 8.5px; color: #64748b;">({{ $order->courier_name }})</span>
                            @endif
                        </td>
                        <td class="text-right">
                            @if($order->status === 'awaiting_shipping_quote')
                                <em>Menunggu konfirmasi</em>
                            @else
                                Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}
                            @endif
                        </td>
                    </tr>
                    <tr class="summary-total">
                        <td>TOTAL TAGIHAN</td>
                        <td class="text-right">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                    </tr>
                </table>

                <table style="margin-top: 24px;">
                    <tr>
                        <td class="text-center" style="font-size: 9px; color: #475569;">
                            Hormat kami,<br><br><br>
                            <strong>{{ $store['name'] }}</strong>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="footer">
        Invoice ini diterbitkan secara elektronik oleh sistem {{ $store['name'] }} dan sah tanpa tanda tangan basah.
        Simpan dokumen ini sebagai bukti pemesanan dan pembayaran resmi.
    </div>
</body>
</html>
