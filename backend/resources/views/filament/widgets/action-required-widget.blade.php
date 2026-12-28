<x-filament-widgets::widget>
    @php
        $items = $this->getItems();
    @endphp

    <x-filament::section
        heading="Perlu Tindakan Segera"
        description="Antrean konfirmasi ongkir kargo dan SKU stok menipis (maks. 5 item)."
    >
        @if (empty($items))
            <div class="flex flex-col items-center justify-center py-8 text-center">
                <div class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <x-filament::icon icon="heroicon-o-check-circle" class="h-6 w-6" />
                </div>
                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">Semua operasional aman</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Tidak ada order kargo menunggu maupun produk stok menipis saat ini.
                </p>
            </div>
        @else
            <div class="divide-y divide-slate-200/80 dark:divide-slate-800">
                @foreach ($items as $item)
                    <div class="flex items-center justify-between gap-3 py-3 first:pt-1 last:pb-1">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span @class([
                                    'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums',
                                    'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-800' => $item['badge_color'] === 'amber',
                                    'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-800' => $item['badge_color'] === 'rose',
                                ])>
                                    {{ $item['badge'] }}
                                </span>
                                <span class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $item['title'] }}
                                </span>
                            </div>
                            <p class="mt-0.5 truncate text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                {{ $item['subtitle'] }}
                            </p>
                        </div>

                        <a
                            href="{{ $item['url'] }}"
                            class="shrink-0 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-700 hover:text-white dark:border-blue-800 dark:bg-blue-950/60 dark:text-blue-300 dark:hover:bg-blue-600 dark:hover:text-white"
                        >
                            {{ $item['action_label'] }}
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
