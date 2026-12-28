@php
    $frontendUrl = config('app.frontend_url', '/');
@endphp
<div style="border-top: 1px solid var(--tgm-border, #e2e8f0); margin-top: auto; padding: 12px;">
    {{-- Expanded Mode --}}
    <div x-show="$store.sidebar.isOpen">
        <a
            href="{{ $frontendUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            style="display: flex; align-items: center; justify-content: space-between; padding: 9px 12px; border-radius: 10px; font-size: 0.8125rem; font-weight: 600; text-decoration: none; color: #1D4ED8; background: #EFF6FF; border: 1px solid #BFDBFE; transition: all 0.15s ease;"
            onmouseover="this.style.background='#DBEAFE';"
            onmouseout="this.style.background='#EFF6FF';"
        >
            <span style="display: flex; align-items: center; gap: 8px; white-space: nowrap;">
                <svg style="width: 15px; height: 15px; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9.75L12 3l9 6.75V20a1 1 0 01-1 1h-5.25v-6.75h-5.5V21H4a1 1 0 01-1-1V9.75z"/>
                </svg>
                <span>Lihat Toko</span>
            </span>
            <span style="font-size: 0.85rem; line-height: 1;">↗</span>
        </a>
    </div>

    {{-- Collapsed Mode --}}
    <div x-show="! $store.sidebar.isOpen" x-cloak style="display: flex; justify-content: center;">
        <a
            href="{{ $frontendUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            title="Lihat Toko ↗"
            style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; color: #1D4ED8; background: #EFF6FF; border: 1px solid #BFDBFE; text-decoration: none;"
        >
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
            </svg>
        </a>
    </div>
</div>
