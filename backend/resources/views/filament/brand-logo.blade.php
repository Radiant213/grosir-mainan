@php
    $siteName = 'Toko Grosir Mainan';
    if (\Illuminate\Support\Facades\Schema::hasTable('cms_settings')) {
        $siteName = \App\Models\Cms\CmsSetting::where('key', 'site_name')->value('value') ?: $siteName;
    }
    $isAuthPage = request()->routeIs('filament.admin.auth.*');
@endphp
<div class="flex items-center gap-2.5 min-w-0 h-full" title="{{ $siteName }}">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" fill="none" class="h-8 w-8 shrink-0" aria-hidden="true">
        <rect x="13" y="5" width="5" height="4" rx="1.2" fill="#FBBF24"/>
        <rect x="22" y="5" width="5" height="4" rx="1.2" fill="#FBBF24"/>
        <rect x="10" y="8.5" width="20" height="12" rx="2.5" fill="#F59E0B"/>
        <rect x="12.5" y="10.75" width="15" height="2" rx="1" fill="#FEF3C7" fill-opacity="0.65"/>
        <rect x="4.5" y="18.5" width="4.5" height="3.5" rx="1.1" fill="#3B82F6"/>
        <rect x="3" y="21.5" width="16" height="13.5" rx="2.5" fill="#1D4ED8"/>
        <rect x="5.2" y="23.8" width="11.6" height="2" rx="1" fill="#93C5FD" fill-opacity="0.45"/>
        <rect x="31" y="18.5" width="4.5" height="3.5" rx="1.1" fill="#38BDF8"/>
        <rect x="21" y="21.5" width="16" height="13.5" rx="2.5" fill="#0284C7"/>
        <rect x="23.2" y="23.8" width="11.6" height="2" rx="1" fill="#E0F2FE" fill-opacity="0.55"/>
    </svg>

    <div
        @if (! $isAuthPage)
            x-show="!$store.sidebar || $store.sidebar.isOpen"
        @endif
        class="flex flex-col justify-center leading-tight min-w-0"
    >
        <span class="text-[15px] font-bold tracking-tight whitespace-nowrap text-slate-900 dark:text-white leading-tight">
            {{ $siteName }}
        </span>
        <span class="text-[11px] font-medium whitespace-nowrap text-blue-600 dark:text-blue-400 leading-tight">
            Panel Admin B2B
        </span>
    </div>
</div>
