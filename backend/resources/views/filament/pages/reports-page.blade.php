<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Navigation Category Tabs --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-4 dark:border-white/10">
            @php
                $tabs = [
                    'sales' => ['label' => 'Penjualan & Omset', 'icon' => 'heroicon-m-banknotes'],
                    'inventory' => ['label' => 'Stok & Inventaris', 'icon' => 'heroicon-m-cube'],
                    'bestseller' => ['label' => 'Produk Terlaris', 'icon' => 'heroicon-m-fire'],
                    'customers' => ['label' => 'Pelanggan Loyal', 'icon' => 'heroicon-m-user-group'],
                ];
            @endphp

            @foreach($tabs as $tabKey => $tabMeta)
                <button
                    type="button"
                    wire:click="setActiveTab('{{ $tabKey }}')"
                    @class([
                        'inline-flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-semibold transition cursor-pointer',
                        'border-blue-700 bg-blue-700 text-white shadow-xs dark:border-blue-500 dark:bg-blue-600' => $activeTab === $tabKey,
                        'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:border-white/10 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white' => $activeTab !== $tabKey,
                    ])
                >
                    <x-filament::icon :icon="$tabMeta['icon']" class="h-4 w-4 shrink-0" />
                    <span>{{ $tabMeta['label'] }}</span>
                </button>
            @endforeach
        </div>

        {{-- TAB 1: PENJUALAN & OMSET --}}
        @if($activeTab === 'sales')
            @php $salesData = $this->getSalesData(); @endphp

            <x-filament::section>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="flex flex-wrap items-end gap-4">
                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Dari</label>
                            <input
                                type="date"
                                wire:model.live="salesStartDate"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/15 dark:bg-white/5 dark:text-white"
                            />
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Sampai</label>
                            <input
                                type="date"
                                wire:model.live="salesEndDate"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/15 dark:bg-white/5 dark:text-white"
                            />
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Status</label>
                            <select
                                wire:model.live="salesStatus"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                            >
                                <option value="all">Semua Status</option>
                                <option value="awaiting_shipping_quote">Butuh Ongkir Kargo</option>
                                <option value="pending">Menunggu Bayar</option>
                                <option value="paid">Lunas (Paid)</option>
                                <option value="processing">Diproses</option>
                                <option value="shipped">Dikirim</option>
                                <option value="delivered">Selesai (Delivered)</option>
                                <option value="cancelled">Dibatalkan</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-filament::button
                            color="success"
                            icon="heroicon-m-arrow-down-tray"
                            wire:click="exportSalesExcel"
                        >
                            Ekspor Excel (.xlsx)
                        </x-filament::button>

                        <x-filament::button
                            tag="a"
                            color="primary"
                            icon="heroicon-m-printer"
                            href="{{ route('admin.reports.print.sales', ['start_date' => $salesStartDate, 'end_date' => $salesEndDate, 'status' => $salesStatus]) }}"
                            target="_blank"
                        >
                            Cetak / PDF
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                        <x-filament::icon icon="heroicon-o-currency-dollar" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Total Omset (Lunas)</p>
                        <p class="mt-0.5 text-lg font-extrabold text-slate-900 tabular-nums dark:text-white">
                            Rp&nbsp;{{ number_format($salesData['summary']['total_revenue'], 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400">
                        <x-filament::icon icon="heroicon-o-shopping-bag" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Total Transaksi</p>
                        <p class="mt-0.5 text-lg font-extrabold text-slate-900 tabular-nums dark:text-white">
                            {{ $salesData['summary']['total_orders'] }} Pesanan
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-400">
                        <x-filament::icon icon="heroicon-o-check-badge" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Pesanan Lunas</p>
                        <p class="mt-0.5 text-lg font-extrabold text-slate-900 tabular-nums dark:text-white">
                            {{ $salesData['summary']['paid_orders_count'] }} Pesanan
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                        <x-filament::icon icon="heroicon-o-archive-box" class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Produk Terjual</p>
                        <p class="mt-0.5 text-lg font-extrabold text-slate-900 tabular-nums dark:text-white">
                            {{ $salesData['summary']['total_items_sold'] }} Unit
                        </p>
                    </div>
                </div>
            </div>

            <x-filament::section
                heading="Pratinjau Data Pesanan"
                :description="'Menampilkan ' . count($salesData['orders']) . ' dari ' . $salesData['total_count'] . ' transaksi'"
            >
                <div class="-mx-6 -mb-6 overflow-x-auto border-t border-slate-200 dark:border-white/10">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-400">
                                <th class="w-12 px-4 py-3">No</th>
                                <th class="px-4 py-3">No Pesanan</th>
                                <th class="px-4 py-3">Waktu</th>
                                <th class="px-4 py-3">Pembeli</th>
                                <th class="px-4 py-3">Metode Bayar</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Total Tagihan</th>
                                <th class="px-4 py-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-white/10">
                            @forelse($salesData['orders'] as $idx => $order)
                                @php
                                    $statusStyle = match($order->status) {
                                        'paid', 'delivered' => 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800',
                                        'pending', 'awaiting_shipping_quote' => 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-800',
                                        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-800',
                                        default => 'bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:ring-blue-800',
                                    };
                                @endphp
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                                    <td class="px-4 py-3 text-slate-500 tabular-nums dark:text-gray-400">{{ $idx + 1 }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $order->order_number }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600 tabular-nums dark:text-gray-400">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ $order->shipping_name }}</div>
                                        <div class="text-xs text-slate-500 dark:text-gray-400">{{ $order->shipping_phone }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-semibold text-slate-700 dark:text-gray-300">{{ strtoupper($order->payment?->payment_type ?? 'Online') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase ring-1 ring-inset {{ $statusStyle }}">
                                            {{ str_replace('_', ' ', $order->status) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-slate-900 tabular-nums dark:text-white">
                                        Rp&nbsp;{{ number_format($order->total, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <a
                                            href="{{ route('admin.orders.invoice-pdf', $order->id) }}"
                                            target="_blank"
                                            class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 hover:underline dark:text-blue-400"
                                        >
                                            <x-filament::icon icon="heroicon-m-document-arrow-down" class="h-4 w-4" />
                                            <span>Invoice</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-gray-400">
                                        Tidak ada data pesanan pada periode atau filter yang dipilih.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 2: STOK & INVENTARIS --}}
        @if($activeTab === 'inventory')
            @php $invData = $this->getInventoryData(); @endphp

            <x-filament::section>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="flex flex-wrap items-end gap-4">
                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Kategori</label>
                            <select
                                wire:model.live="inventoryCategoryId"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                            >
                                <option value="all">Semua Kategori</option>
                                @foreach($invData['categories'] as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Kondisi Stok</label>
                            <select
                                wire:model.live="inventoryStockFilter"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                            >
                                <option value="all">Semua Produk</option>
                                <option value="out_of_stock">Stok Habis (0)</option>
                                <option value="low_stock">Stok Kritis (&le; 10)</option>
                                <option value="in_stock">Stok Aman (&gt; 10)</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <x-filament::button
                            color="success"
                            icon="heroicon-m-arrow-down-tray"
                            wire:click="exportInventoryExcel"
                        >
                            Ekspor Excel (.xlsx)
                        </x-filament::button>

                        <x-filament::button
                            tag="a"
                            color="primary"
                            icon="heroicon-m-printer"
                            href="{{ route('admin.reports.print.inventory', ['category_id' => $inventoryCategoryId, 'stock_filter' => $inventoryStockFilter]) }}"
                            target="_blank"
                        >
                            Cetak / PDF
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400">
                        <x-filament::icon icon="heroicon-o-cube" class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Total Unit Fisik</p>
                        <p class="mt-0.5 text-lg font-extrabold text-slate-900 tabular-nums dark:text-white">
                            {{ number_format($invData['summary']['total_units'], 0, ',', '.') }} Unit
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                        <x-filament::icon icon="heroicon-o-calculator" class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Valuasi Nilai Aset</p>
                        <p class="mt-0.5 text-lg font-extrabold text-slate-900 tabular-nums dark:text-white">
                            Rp&nbsp;{{ number_format($invData['summary']['total_valuation'], 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400">
                        <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Stok Habis (0)</p>
                        <p class="mt-0.5 text-lg font-extrabold text-rose-600 tabular-nums dark:text-rose-400">
                            {{ $invData['summary']['out_of_stock'] }} Produk
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/60 dark:text-amber-400">
                        <x-filament::icon icon="heroicon-o-clock" class="h-6 w-6" />
                    </div>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Stok Kritis (&le; 10)</p>
                        <p class="mt-0.5 text-lg font-extrabold text-amber-600 tabular-nums dark:text-amber-400">
                            {{ $invData['summary']['low_stock'] }} Produk
                        </p>
                    </div>
                </div>
            </div>

            <x-filament::section
                heading="Pratinjau Inventaris Produk"
                :description="'Menampilkan ' . count($invData['products']) . ' dari ' . $invData['total_count'] . ' produk'"
            >
                <div class="-mx-6 -mb-6 overflow-x-auto border-t border-slate-200 dark:border-white/10">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-400">
                                <th class="w-12 px-4 py-3">No</th>
                                <th class="px-4 py-3">SKU</th>
                                <th class="px-4 py-3">Nama Produk</th>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3 text-right">Harga Satuan</th>
                                <th class="px-4 py-3 text-right">Sisa Stok</th>
                                <th class="px-4 py-3 text-right">Total Valuasi</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-white/10">
                            @forelse($invData['products'] as $idx => $prod)
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                                    <td class="px-4 py-3 text-slate-500 tabular-nums dark:text-gray-400">{{ $idx + 1 }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-bold text-slate-900 dark:text-white">{{ $prod->sku ?: '-' }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white">{{ $prod->name }}</td>
                                    <td class="px-4 py-3 text-slate-600 dark:text-gray-400">{{ $prod->category?->name ?? 'Tanpa Kategori' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right text-slate-700 tabular-nums dark:text-gray-300">Rp&nbsp;{{ number_format($prod->price, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-slate-900 tabular-nums dark:text-white">{{ $prod->stock }} Unit</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-slate-900 tabular-nums dark:text-white">
                                        Rp&nbsp;{{ number_format($prod->stock * ($prod->price ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($prod->stock <= 0)
                                            <span class="inline-flex rounded-full bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold uppercase text-rose-700 ring-1 ring-inset ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-800">HABIS</span>
                                        @elseif($prod->stock <= 10)
                                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold uppercase text-amber-700 ring-1 ring-inset ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-800">MENIPIS</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold uppercase text-emerald-700 ring-1 ring-inset ring-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-800">TERSEDIA</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-gray-400">
                                        Tidak ada produk yang cocok dengan kriteria filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 3: PRODUK TERLARIS --}}
        @if($activeTab === 'bestseller')
            @php $bsData = $this->getBestSellerData(); @endphp

            <x-filament::section>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="flex flex-wrap items-end gap-4">
                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Rentang Waktu</label>
                            <select
                                wire:model.live="bestsellerDays"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                            >
                                <option value="7">7 Hari Terakhir</option>
                                <option value="30">30 Hari Terakhir</option>
                                <option value="90">3 Bulan Terakhir</option>
                                <option value="365">1 Tahun Terakhir</option>
                            </select>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Tampilkan</label>
                            <select
                                wire:model.live="bestsellerLimit"
                                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                            >
                                <option value="5">Top 5</option>
                                <option value="10">Top 10</option>
                                <option value="25">Top 25</option>
                                <option value="50">Top 50</option>
                            </select>
                        </div>
                    </div>

                    <x-filament::button
                        color="success"
                        icon="heroicon-m-arrow-down-tray"
                        wire:click="exportBestSellerExcel"
                    >
                        Ekspor Excel (.xlsx)
                    </x-filament::button>
                </div>
            </x-filament::section>

            <x-filament::section
                heading="Daftar Produk Terlaris"
                :description="'Periode ' . $bestsellerDays . ' hari terakhir'"
            >
                <div class="-mx-6 -mb-6 overflow-x-auto border-t border-slate-200 dark:border-white/10">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-400">
                                <th class="w-16 px-4 py-3">Rank</th>
                                <th class="px-4 py-3">Nama Produk</th>
                                <th class="px-4 py-3 text-right">Total Terjual</th>
                                <th class="px-4 py-3 text-right">Total Nilai Penjualan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-white/10">
                            @forelse($bsData['items'] as $idx => $item)
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                                    <td class="px-4 py-3">
                                        @if($idx === 0)
                                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-400 text-xs font-extrabold text-slate-950">1</span>
                                        @elseif($idx === 1)
                                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-300 text-xs font-extrabold text-slate-900">2</span>
                                        @elseif($idx === 2)
                                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-amber-600 text-xs font-extrabold text-white">3</span>
                                        @else
                                            <span class="font-bold text-slate-500 tabular-nums dark:text-gray-400">{{ $idx + 1 }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white">{{ $item->product_name }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-blue-700 tabular-nums dark:text-blue-400">{{ $item->total_sold }} Unit</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-bold text-slate-900 tabular-nums dark:text-white">
                                        Rp&nbsp;{{ number_format($item->total_revenue, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-gray-400">
                                        Belum ada data produk terjual pada periode ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif

        {{-- TAB 4: PELANGGAN LOYAL --}}
        @if($activeTab === 'customers')
            @php $custData = $this->getCustomerData(); @endphp

            <x-filament::section>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="flex flex-col gap-1">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-gray-400">Minimal Pesanan</label>
                        <input
                            type="number"
                            min="1"
                            wire:model.live="customerMinOrders"
                            class="w-24 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-900 tabular-nums focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500/20 dark:border-white/15 dark:bg-white/5 dark:text-white"
                        />
                    </div>

                    <x-filament::button
                        color="success"
                        icon="heroicon-m-arrow-down-tray"
                        wire:click="exportCustomerExcel"
                    >
                        Ekspor Excel (.xlsx)
                    </x-filament::button>
                </div>
            </x-filament::section>

            <x-filament::section heading="Peringkat Pelanggan Berdasarkan Akumulasi Belanja">
                <div class="-mx-6 -mb-6 overflow-x-auto border-t border-slate-200 dark:border-white/10">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-white/5 dark:text-gray-400">
                                <th class="w-12 px-4 py-3">No</th>
                                <th class="px-4 py-3">Nama Pelanggan</th>
                                <th class="px-4 py-3">Kontak &amp; Email</th>
                                <th class="px-4 py-3 text-right">Jumlah Transaksi Lunas</th>
                                <th class="px-4 py-3 text-right">Total Akumulasi Belanja</th>
                                <th class="px-4 py-3">Transaksi Terakhir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/70 dark:divide-white/10">
                            @forelse($custData['customers'] as $idx => $cust)
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                                    <td class="px-4 py-3 text-slate-500 tabular-nums dark:text-gray-400">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-900 dark:text-white">{{ $cust->shipping_name }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-slate-800 dark:text-gray-200">{{ $cust->shipping_phone }}</div>
                                        <div class="text-xs text-slate-500 dark:text-gray-400">{{ $cust->customer_email ?: '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-blue-700 tabular-nums dark:text-blue-400">{{ $cust->order_count }} Pesanan</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-extrabold text-slate-900 tabular-nums dark:text-white">
                                        Rp&nbsp;{{ number_format($cust->total_spent, 0, ',', '.') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600 tabular-nums dark:text-gray-400">
                                        {{ $cust->last_order_at ? \Illuminate\Support\Carbon::parse($cust->last_order_at)->format('d/m/Y H:i') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <x-filament::icon icon="heroicon-o-user-group" class="h-9 w-9 text-slate-400 dark:text-gray-500" />
                                            <p class="text-sm font-semibold text-slate-700 dark:text-gray-200">Belum Ada Data Pelanggan</p>
                                            <p class="text-xs text-slate-500 dark:text-gray-400">
                                                Belum ada pelanggan yang memenuhi kriteria minimal {{ $customerMinOrders }} pesanan lunas.
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
