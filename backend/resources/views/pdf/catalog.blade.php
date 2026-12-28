<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Katalog Grosir - {{ $storeName }}</title>
    <style>
        @page { margin: 22px 24px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #0f172a; margin: 0; }
        .header { border-bottom: 2px solid #1d4ed8; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 16px; font-weight: bold; color: #0f172a; margin: 0; }
        .sub { font-size: 8.5px; color: #475569; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0f172a; color: #fff; font-size: 8px; text-transform: uppercase; padding: 6px; text-align: left; border: 1px solid #0f172a; }
        td { padding: 5px 6px; border: 1px solid #cbd5e1; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .right { text-align: right; }
        .center { text-align: center; }
        .sni { color: #166534; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">KATALOG HARGA GROSIR — {{ strtoupper($storeName) }}</div>
        <div class="sub">Dicetak pada: {{ $generatedAt }} &bull; Total {{ $products->count() }} SKU aktif &bull; Harga dalam Rupiah (IDR)</div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 10%;">SKU</th>
                <th style="width: 24%;">Nama Produk</th>
                <th style="width: 12%;">Kategori</th>
                <th style="width: 6%;" class="center">SNI</th>
                <th style="width: 8%;" class="center">Usia</th>
                <th style="width: 6%;" class="center">MOQ</th>
                <th style="width: 7%;" class="center">Isi/Dus</th>
                <th style="width: 6%;" class="right">Stok</th>
                <th style="width: 9%;" class="right">Harga Dasar</th>
                <th style="width: 12%;">Tier Grosir</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $p)
                <tr>
                    <td>{{ $p->sku ?: '-' }}</td>
                    <td><strong>{{ $p->name }}</strong></td>
                    <td>{{ $p->category?->name ?: '-' }}</td>
                    <td class="center">{!! $p->is_sni ? '<span class="sni">SNI</span>' : '-' !!}</td>
                    <td class="center">{{ $p->age_range ?: '-' }}</td>
                    <td class="center">{{ $p->moq ?? 1 }} pcs</td>
                    <td class="center">{{ $p->pcs_per_carton ? $p->pcs_per_carton . ' pcs' : '-' }}</td>
                    <td class="right">{{ $p->stock }}</td>
                    <td class="right">Rp {{ number_format((float) $p->effective_price, 0, ',', '.') }}</td>
                    <td>
                        @if(!$showTiers)
                            <em>Login untuk harga grosir</em>
                        @else
                            @php $tiers = $p->priceTiers->whereNull('variant_id')->sortBy('min_qty'); @endphp
                            @forelse($tiers as $t)
                                {{ $t->min_qty }}+ pcs: Rp {{ number_format((float) $t->price, 0, ',', '.') }}<br>
                            @empty
                                -
                            @endforelse
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
