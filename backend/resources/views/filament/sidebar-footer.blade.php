@php
    $frontendUrl = config('app.frontend_url', '/');
@endphp
<div class="mt-auto border-t border-slate-200 p-3 dark:border-white/10">
    {{-- Expanded Mode --}}
    <div x-show="!$store.sidebar || $store.sidebar.isOpen">
        <a
            href="{{ $frontendUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-[13px] font-semibold text-blue-700 transition hover:border-blue-200 hover:bg-blue-50 dark:border-white/10 dark:bg-white/5 dark:text-blue-400 dark:hover:bg-white/10"
        >
            <span class="flex items-center gap-2 whitespace-nowrap">
                <x-filament::icon icon="heroicon-o-building-storefront" class="h-4 w-4 shrink-0" />
                <span>Lihat Toko</span>
            </span>
            <span class="text-sm leading-none">↗</span>
        </a>
    </div>

    {{-- Collapsed Mode --}}
    <div x-show="$store.sidebar && !$store.sidebar.isOpen" x-cloak class="flex justify-center">
        <a
            href="{{ $frontendUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            title="Lihat Toko ↗"
            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-blue-700 transition hover:border-blue-200 hover:bg-blue-50 dark:border-white/10 dark:bg-white/5 dark:text-blue-400 dark:hover:bg-white/10"
        >
            <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" class="h-4 w-4" />
        </a>
    </div>
</div>
