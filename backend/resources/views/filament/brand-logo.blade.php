@php
    $siteName = 'Toko Grosir Mainan';
    if (\Illuminate\Support\Facades\Schema::hasTable('cms_settings')) {
        $siteName = \App\Models\Cms\CmsSetting::where('key', 'site_name')->value('value') ?: $siteName;
    }
    $words = preg_split('/\s+/', trim($siteName)) ?: [];
    $monogram = strtoupper(substr(implode('', array_map(fn ($w) => $w[0] ?? '', array_slice($words, 0, 3))), 0, 3)) ?: 'TGM';
@endphp
<div style="display: flex; align-items: center; gap: 9px; min-width: 0; height: 100%;" title="{{ $siteName }}">
    {{-- Expanded Sidebar Brand --}}
    <div x-show="$store.sidebar.isOpen" style="display: flex; align-items: center; gap: 8px; min-width: 0;">
        <svg width="30" height="30" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" style="width: 30px; height: 30px; flex-shrink: 0;" aria-hidden="true">
            <rect width="36" height="36" rx="10" fill="#1D4ED8"/>
            <path d="M18 7.5L27 12.6V22.9L18 28L9 22.9V12.6L18 7.5Z" fill="#DBEAFE" fill-opacity="0.24" stroke="#FFFFFF" stroke-width="1.9" stroke-linejoin="round"/>
            <path d="M9.5 12.9L18 17.8L26.5 12.9M18 17.8V27.6" stroke="#FFFFFF" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="26.5" cy="10.2" r="3.2" fill="#F59E0B"/>
        </svg>
        <div style="display: flex; flex-direction: column; min-width: 0; line-height: 1.15;">
            <span class="fi-logo" style="font-weight: 800; font-size: 13.5px; letter-spacing: -0.02em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-family: 'Plus Jakarta Sans', sans-serif;">
                {{ $siteName }}
            </span>
            <span style="font-size: 10px; font-weight: 600; color: #1D4ED8; letter-spacing: 0.03em; white-space: nowrap;">
                Panel Admin B2B
            </span>
        </div>
    </div>

    {{-- Collapsed Sidebar Monogram --}}
    <div x-show="! $store.sidebar.isOpen" x-cloak style="display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 9px; background: #1D4ED8; color: #FFFFFF; font-size: 10px; font-weight: 800; letter-spacing: -0.02em; flex-shrink: 0; box-shadow: 0 2px 6px rgba(29, 78, 216, 0.25);">
        {{ $monogram }}
    </div>
</div>
