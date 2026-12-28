@php
    $order = $getRecord();
    $items = $order?->items ?? collect();
    $fallbackThumb = 'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=120&q=80';
@endphp

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs dark:border-white/10 dark:bg-gray-900">
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-400">
                    <th class="w-[48%] px-4 py-3">Produk</th>
                    <th class="w-[20%] px-4 py-3 text-right">Harga Satuan</th>
                    <th class="w-[12%] px-4 py-3 text-center">Qty</th>
                    <th class="w-[20%] px-4 py-3 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200/70 dark:divide-white/10">
                @forelse($items as $item)
                    @php
                        $product = $item->product;
                        $thumb = $product?->thumbnail_url ?? $fallbackThumb;
                    @endphp
                    <tr class="transition hover:bg-slate-50/80 dark:hover:bg-white/[0.03]">
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-3">
                                <img
                                    src="{{ $thumb }}"
                                    alt="{{ $item->product_name }}"
                                    class="h-12 w-12 shrink-0 rounded-lg border border-slate-200 object-cover dark:border-white/10"
                                />
                                <div class="min-w-0">
                                    <span class="block text-sm font-semibold leading-snug text-slate-900 dark:text-white">
                                        {{ $item->product_name }}
                                    </span>
                                    @if($item->variant_name)
                                        <span class="mt-0.5 block text-xs text-blue-600 dark:text-blue-400">
                                            Varian: {{ $item->variant_name }}
                                        </span>
                                    @endif
                                    @if($product?->sku)
                                        <span class="mt-0.5 inline-block font-mono text-xs text-slate-500 dark:text-gray-400">
                                            SKU: {{ $product->sku }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-right font-medium text-slate-700 tabular-nums dark:text-gray-300">
                            Rp {{ number_format($item->product_price, 0, ',', '.') }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-center">
                            <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 tabular-nums dark:border-white/10 dark:bg-white/10 dark:text-gray-200">
                                {{ $item->quantity }}x
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-right font-bold text-slate-900 tabular-nums dark:text-white">
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-sm text-slate-500 dark:text-gray-400">
                            Tidak ada item produk dalam pesanan ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot class="border-t border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/[0.03]">
                <tr class="text-[13px] text-slate-600 dark:text-gray-400">
                    <td colspan="3" class="px-4 py-2.5 text-right font-medium">Subtotal Produk:</td>
                    <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold text-slate-900 tabular-nums dark:text-white">
                        Rp {{ number_format($order?->subtotal ?? 0, 0, ',', '.') }}
                    </td>
                </tr>
                <tr class="text-[13px] text-slate-600 dark:text-gray-400">
                    <td colspan="3" class="px-4 py-2 text-right font-medium">Biaya Pengiriman:</td>
                    <td class="whitespace-nowrap px-4 py-2 text-right font-semibold text-slate-900 tabular-nums dark:text-white">
                        Rp {{ number_format($order?->shipping_cost ?? 0, 0, ',', '.') }}
                    </td>
                </tr>
                <tr class="border-t border-slate-200 dark:border-white/10">
                    <td colspan="3" class="px-4 py-3 text-right text-[15px] font-bold text-slate-900 dark:text-white">
                        Total Pembayaran:
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-lg font-extrabold text-blue-700 tabular-nums dark:text-blue-400">
                        Rp {{ number_format($order?->total ?? 0, 0, ',', '.') }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
