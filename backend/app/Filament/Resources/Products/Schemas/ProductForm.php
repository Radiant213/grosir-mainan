<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('Form Produk Mainan')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        // ==========================================
                        // TAB 1: INFO UTAMA & MEDIA
                        // ==========================================
                        Tab::make('Info Utama & Media')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Section::make('Identitas Produk')
                                    ->description('Nama, SKU unik, kategori mainan, dan status tampil di etalase.')
                                    ->schema([
                                        TextInput::make('name')
                                            ->required()
                                            ->maxLength(255)
                                            ->label('Nama Produk')
                                            ->placeholder('Contoh: Balok Kayu Susun Kota Edukatif 100 Pcs')
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),

                                        Grid::make(3)
                                            ->schema([
                                                TextInput::make('sku')
                                                    ->label('Kode SKU')
                                                    ->placeholder('Contoh: MN-EDU-001')
                                                    ->helperText('Otomatis dibuat bila dikosongkan'),

                                                Select::make('category_id')
                                                    ->relationship('category', 'name')
                                                    ->required()
                                                    ->searchable()
                                                    ->preload()
                                                    ->label('Kategori Mainan'),

                                                TextInput::make('slug')
                                                    ->label('URL Slug')
                                                    ->helperText('Otomatis dari nama produk')
                                                    ->maxLength(255),
                                            ]),

                                        Grid::make(2)
                                            ->schema([
                                                Toggle::make('is_active')
                                                    ->default(true)
                                                    ->onColor('success')
                                                    ->label('Tampilkan di Etalase Toko'),

                                                Toggle::make('is_featured')
                                                    ->default(false)
                                                    ->onColor('warning')
                                                    ->label('Sorot sebagai Produk Unggulan'),
                                            ]),

                                        Textarea::make('short_description')
                                            ->maxLength(500)
                                            ->rows(2)
                                            ->label('Ringkasan Singkat'),

                                        RichEditor::make('description')
                                            ->label('Deskripsi Lengkap Produk')
                                            ->fileAttachmentsDisk('public')
                                            ->fileAttachmentsDirectory('products/descriptions')
                                            ->fileAttachmentsVisibility('public')
                                            ->helperText('Anda dapat menyisipkan gambar atau daftar keunggulan produk.')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Galeri Foto & Video Produk')
                                    ->description('Foto yang di-upload otomatis dikompresi ke format WebP oleh server agar loading katalog cepat.')
                                    ->schema([
                                        Repeater::make('images')
                                            ->relationship('images')
                                            ->label('Daftar Foto / Video')
                                            ->schema([
                                                Grid::make(3)
                                                    ->schema([
                                                        Select::make('source_type')
                                                            ->label('Tipe Media')
                                                            ->options([
                                                                'upload' => 'Upload Foto (otomatis WebP)',
                                                                'url' => 'URL Foto Online',
                                                                'video_upload' => 'Upload Video (MP4/WEBM)',
                                                                'video_url' => 'URL Video (YouTube/MP4)',
                                                            ])
                                                            ->default('upload')
                                                            ->selectablePlaceholder(false)
                                                            ->dehydrated(false)
                                                            ->live()
                                                            ->afterStateHydrated(function ($component, $state, $record) {
                                                                if ($record && $record->image_path) {
                                                                    $raw = $record->getRawOriginal('image_path') ?? $record->image_path;
                                                                    $isUrl = str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://');
                                                                    $ext = strtolower(pathinfo(parse_url($raw, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                                                                    $isVideo = ($record->media_type === 'video') || in_array($ext, ['mp4', 'mov', 'webm', 'ogg']);

                                                                    if ($isVideo) {
                                                                        $component->state($isUrl ? 'video_url' : 'video_upload');
                                                                    } else {
                                                                        $component->state($isUrl ? 'url' : 'upload');
                                                                    }
                                                                }
                                                            }),

                                                        Toggle::make('is_primary')
                                                            ->label('Foto Utama (Cover)')
                                                            ->default(false)
                                                            ->onColor('success')
                                                            ->visible(fn ($get) => in_array($get('source_type'), ['upload', 'url'])),

                                                        TextInput::make('sort_order')
                                                            ->label('Urutan')
                                                            ->numeric()
                                                            ->default(1)
                                                            ->minValue(1),
                                                    ]),

                                                FileUpload::make('image_upload')
                                                    ->label('Pilih File Foto')
                                                    ->helperText('JPG, PNG, WEBP, GIF. Maks. 40 MB. Otomatis dikonversi ke WebP.')
                                                    ->image()
                                                    ->maxSize(40960)
                                                    ->disk('public')
                                                    ->directory('products')
                                                    ->visibility('public')
                                                    ->imageEditor()
                                                    ->openable()
                                                    ->downloadable()
                                                    ->previewable(true)
                                                    ->dehydrated(false)
                                                    ->visible(fn ($get) => $get('source_type') === 'upload')
                                                    ->afterStateHydrated(function ($component, $state, $record) {
                                                        if ($record && $record->image_path && $record->media_type !== 'video') {
                                                            $raw = $record->getRawOriginal('image_path') ?? $record->image_path;
                                                            if (!str_starts_with($raw, 'http://') && !str_starts_with($raw, 'https://')) {
                                                                $component->state(preg_replace('#^/?storage/#', '', $raw));
                                                            }
                                                        }
                                                    })
                                                    ->afterStateUpdated(function ($state, callable $set) {
                                                        $path = is_array($state) ? reset($state) : $state;
                                                        $set('image_path', $path ?: null);
                                                    }),

                                                TextInput::make('image_url')
                                                    ->label('URL Foto Online')
                                                    ->placeholder('https://...')
                                                    ->helperText('Otomatis diunduh dan dikonversi ke WebP lokal di server.')
                                                    ->dehydrated(false)
                                                    ->live(onBlur: true)
                                                    ->visible(fn ($get) => $get('source_type') === 'url')
                                                    ->afterStateHydrated(function ($component, $state, $record) {
                                                        if ($record && $record->image_path && $record->media_type !== 'video') {
                                                            $raw = $record->getRawOriginal('image_path') ?? $record->image_path;
                                                            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                                                                $component->state($raw);
                                                            }
                                                        }
                                                    })
                                                    ->afterStateUpdated(function ($state, callable $set) {
                                                        $set('image_path', filled($state) ? \App\Services\MediaUrlService::processImageUrl($state) : null);
                                                    }),

                                                FileUpload::make('video_item_upload')
                                                    ->label('Pilih File Video')
                                                    ->helperText('MP4, MOV, WEBM. Maks. 100 MB.')
                                                    ->acceptedFileTypes(['video/mp4', 'video/quicktime', 'video/webm', 'video/ogg'])
                                                    ->maxSize(102400)
                                                    ->disk('public')
                                                    ->directory('products/videos')
                                                    ->visibility('public')
                                                    ->openable()
                                                    ->downloadable()
                                                    ->dehydrated(false)
                                                    ->visible(fn ($get) => $get('source_type') === 'video_upload')
                                                    ->afterStateHydrated(function ($component, $state, $record) {
                                                        if ($record && $record->image_path) {
                                                            $raw = $record->getRawOriginal('image_path') ?? $record->image_path;
                                                            if (!str_starts_with($raw, 'http://') && !str_starts_with($raw, 'https://')) {
                                                                $component->state(preg_replace('#^/?storage/#', '', $raw));
                                                            }
                                                        }
                                                    })
                                                    ->afterStateUpdated(function ($state, callable $set) {
                                                        $path = is_array($state) ? reset($state) : $state;
                                                        $set('image_path', $path ?: null);
                                                    }),

                                                TextInput::make('video_item_url')
                                                    ->label('URL Video Online')
                                                    ->placeholder('https://www.youtube.com/watch?v=...')
                                                    ->dehydrated(false)
                                                    ->live(onBlur: true)
                                                    ->visible(fn ($get) => $get('source_type') === 'video_url')
                                                    ->afterStateHydrated(function ($component, $state, $record) {
                                                        if ($record && $record->image_path) {
                                                            $raw = $record->getRawOriginal('image_path') ?? $record->image_path;
                                                            if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                                                                $component->state($raw);
                                                            }
                                                        }
                                                    })
                                                    ->afterStateUpdated(function ($state, callable $set) {
                                                        $set('image_path', filled($state) ? \App\Services\MediaUrlService::processVideoUrl($state) : null);
                                                    }),

                                                Hidden::make('media_type')
                                                    ->default('image')
                                                    ->dehydrateStateUsing(function ($state, $get) {
                                                        $src = $get('source_type');
                                                        if (in_array($src, ['video_upload', 'video_url'])) {
                                                            return 'video';
                                                        }
                                                        $vUrl = $get('video_item_url') ?: $get('image_url');
                                                        return \App\Services\MediaUrlService::isYouTube($vUrl) ? 'video' : 'image';
                                                    }),

                                                Hidden::make('image_path')
                                                    ->default(null)
                                                    ->nullable()
                                                    ->dehydrateStateUsing(function ($state, $get) {
                                                        $src = $get('source_type');
                                                        if ($src === 'url') {
                                                            $u = $get('image_url');
                                                            return filled($u) ? \App\Services\MediaUrlService::processImageUrl($u) : null;
                                                        }
                                                        if ($src === 'video_url') {
                                                            $u = $get('video_item_url');
                                                            return filled($u) ? \App\Services\MediaUrlService::processVideoUrl($u) : null;
                                                        }
                                                        if ($src === 'video_upload') {
                                                            $v = $get('video_item_upload');
                                                            return is_array($v) ? (reset($v) ?: null) : ($v ?: null);
                                                        }
                                                        $uploaded = $get('image_upload');
                                                        return is_array($uploaded) ? (reset($uploaded) ?: null) : ($uploaded ?: null);
                                                    }),
                                            ])
                                            ->defaultItems(1)
                                            ->reorderable(true)
                                            ->orderColumn('sort_order')
                                            ->collapsible()
                                            ->itemLabel(function (array $state): ?string {
                                                $src = $state['source_type'] ?? 'upload';
                                                $prefix = in_array($src, ['video_upload', 'video_url']) ? 'Video' : 'Foto';
                                                $path = $state['image_upload'] ?? $state['image_url'] ?? $state['video_item_upload'] ?? $state['video_item_url'] ?? $state['image_path'] ?? null;
                                                if (is_array($path)) $path = reset($path);
                                                if ($path) {
                                                    return "{$prefix}: " . (strlen($path) > 36 ? substr($path, 0, 33) . '...' : $path);
                                                }
                                                return "{$prefix} Produk";
                                            }),
                                    ]),

                                Section::make('Video Showcase Utama (Opsional)')
                                    ->collapsible()
                                    ->collapsed()
                                    ->schema([
                                        Grid::make(3)
                                            ->schema([
                                                Select::make('video_source_type')
                                                    ->label('Sumber Video')
                                                    ->options([
                                                        'upload' => 'Upload File Video',
                                                        'url' => 'URL YouTube / MP4',
                                                    ])
                                                    ->default('upload')
                                                    ->selectablePlaceholder(false)
                                                    ->dehydrateStateUsing(fn ($state) => $state ?: 'upload')
                                                    ->live()
                                                    ->afterStateHydrated(function ($component, $state, $record) {
                                                        if ($record && $record->video_path) {
                                                            $raw = $record->video_path;
                                                            $component->state((str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) ? 'url' : 'upload');
                                                        } else {
                                                            $component->state($record->video_source_type ?? 'upload');
                                                        }
                                                    }),

                                                FileUpload::make('video_upload')
                                                    ->label('File Video Showcase')
                                                    ->acceptedFileTypes(['video/mp4', 'video/quicktime', 'video/webm', 'video/ogg'])
                                                    ->maxSize(102400)
                                                    ->disk('public')
                                                    ->directory('products/videos')
                                                    ->visibility('public')
                                                    ->dehydrated(false)
                                                    ->columnSpan(2)
                                                    ->visible(fn ($get) => $get('video_source_type') !== 'url')
                                                    ->afterStateHydrated(function ($component, $state, $record) {
                                                        if ($record && $record->video_path && !str_starts_with($record->video_path, 'http')) {
                                                            $component->state(preg_replace('#^/?storage/#', '', $record->video_path));
                                                        }
                                                    })
                                                    ->afterStateUpdated(function ($state, callable $set) {
                                                        $path = is_array($state) ? reset($state) : $state;
                                                        $set('video_path', $path ?: null);
                                                    }),

                                                TextInput::make('video_url_input')
                                                    ->label('URL Video Showcase')
                                                    ->placeholder('https://www.youtube.com/watch?v=...')
                                                    ->dehydrated(false)
                                                    ->live(onBlur: true)
                                                    ->columnSpan(2)
                                                    ->visible(fn ($get) => $get('video_source_type') === 'url')
                                                    ->afterStateHydrated(function ($component, $state, $record) {
                                                        if ($record && $record->video_path && str_starts_with($record->video_path, 'http')) {
                                                            $component->state($record->video_path);
                                                        }
                                                    })
                                                    ->afterStateUpdated(function ($state, callable $set) {
                                                        $set('video_path', filled($state) ? \App\Services\MediaUrlService::processVideoUrl($state) : null);
                                                    }),

                                                Hidden::make('video_path')
                                                    ->default(null)
                                                    ->nullable()
                                                    ->dehydrateStateUsing(function ($state, $get) {
                                                        if ($get('video_source_type') === 'url') {
                                                            $url = $get('video_url_input');
                                                            return filled($url) ? \App\Services\MediaUrlService::processVideoUrl($url) : null;
                                                        }
                                                        $uploaded = $get('video_upload');
                                                        return is_array($uploaded) ? (reset($uploaded) ?: null) : ($uploaded ?: null);
                                                    }),
                                            ]),
                                    ]),
                            ]),

                        // ==========================================
                        // TAB 2: HARGA & GROSIR
                        // ==========================================
                        Tab::make('Harga & Grosir')
                            ->icon('heroicon-o-currency-dollar')
                            ->schema([
                                Section::make('Harga Dasar & Aturan Pembelian Grosir')
                                    ->description('Tentukan harga satuan eceran/dasar, batas MOQ, kelipatan beli, dan isi per dus/karton.')
                                    ->schema([
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('price')
                                                    ->required()
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->prefix('Rp')
                                                    ->label('Harga Dasar / Satuan'),

                                                TextInput::make('sale_price')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->prefix('Rp')
                                                    ->label('Harga Promo / Coret (Opsional)')
                                                    ->helperText('Kosongkan jika tidak sedang promo'),
                                            ]),

                                        Grid::make(3)
                                            ->schema([
                                                TextInput::make('moq')
                                                    ->label('MOQ (Minimum Beli)')
                                                    ->numeric()
                                                    ->minValue(1)
                                                    ->default(1)
                                                    ->suffix('pcs')
                                                    ->helperText('Hanya wajib jika toggle "Wajibkan MOQ" diaktifkan.'),

                                                TextInput::make('qty_step')
                                                    ->label('Kelipatan Beli')
                                                    ->numeric()
                                                    ->minValue(1)
                                                    ->default(1)
                                                    ->suffix('pcs')
                                                    ->helperText('Misal: 1 (bebas), 3, atau 6 pcs.'),

                                                TextInput::make('pcs_per_carton')
                                                    ->label('Isi per Karton / Dus')
                                                    ->numeric()
                                                    ->minValue(1)
                                                    ->suffix('pcs')
                                                    ->placeholder('Contoh: 24')
                                                    ->helperText('Info referensi untuk order kartonan.'),
                                            ]),
                                    ]),

                                Section::make('Harga Grosir Bertingkat (Tiered Pricing)')
                                    ->description('Contoh: Min. 1 pcs = Rp 95.000, Min. 6 pcs = Rp 83.500, Min. 12 pcs = Rp 74.000. Sistem otomatis memilih harga termurah sesuai qty keranjang.')
                                    ->schema([
                                        Repeater::make('priceTiers')
                                            ->relationship('priceTiers')
                                            ->label('Daftar Tier Harga')
                                            ->addActionLabel('Tambah Tier Harga')
                                            ->schema([
                                                Grid::make(3)
                                                    ->schema([
                                                        TextInput::make('min_qty')
                                                            ->label('Min. Qty')
                                                            ->numeric()
                                                            ->minValue(1)
                                                            ->suffix('pcs')
                                                            ->required()
                                                            ->placeholder('Contoh: 6'),

                                                        TextInput::make('price')
                                                            ->label('Harga Satuan Grosir')
                                                            ->numeric()
                                                            ->minValue(0)
                                                            ->prefix('Rp')
                                                            ->required()
                                                            ->placeholder('Contoh: 83500'),

                                                        Select::make('variant_id')
                                                            ->label('Khusus Varian (Opsional)')
                                                            ->options(function ($record, $livewire) {
                                                                $product = $record?->product
                                                                    ?? (method_exists($livewire, 'getRecord') ? $livewire->getRecord() : null);
                                                                return $product?->variants()->pluck('name', 'id')->toArray() ?? [];
                                                            })
                                                            ->helperText('Kosongkan agar berlaku untuk semua varian')
                                                            ->placeholder('Semua varian')
                                                            ->searchable(),
                                                    ]),
                                            ])
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string =>
                                                filled($state['min_qty'] ?? null) && filled($state['price'] ?? null)
                                                    ? "Min. {$state['min_qty']} pcs → Rp " . number_format((float) $state['price'], 0, ',', '.') . '/pcs'
                                                    : 'Tier Harga Baru'
                                            ),
                                    ]),
                            ]),

                        // ==========================================
                        // TAB 3: SPESIFIKASI MAINAN & KARGO
                        // ==========================================
                        Tab::make('Spesifikasi Mainan & Kargo')
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                Section::make('Standar SNI & Rentang Usia')
                                    ->schema([
                                        Grid::make(3)
                                            ->schema([
                                                Toggle::make('is_sni')
                                                    ->label('Produk Berlabel SNI')
                                                    ->default(false)
                                                    ->onColor('success')
                                                    ->inline(false)
                                                    ->live(),

                                                TextInput::make('sni_number')
                                                    ->label('Nomor Sertifikat SNI')
                                                    ->placeholder('Contoh: SNI ISO 8124-1:2010')
                                                    ->maxLength(255)
                                                    ->visible(fn ($get) => (bool) $get('is_sni')),

                                                TextInput::make('age_range')
                                                    ->label('Rentang Usia')
                                                    ->placeholder('Contoh: 3-5 Tahun')
                                                    ->datalist([
                                                        '0-2 Tahun',
                                                        '3-5 Tahun',
                                                        '6-8 Tahun',
                                                        '6+ Tahun',
                                                        '8+ Tahun',
                                                        'Semua Usia',
                                                    ])
                                                    ->maxLength(100),
                                            ]),
                                    ]),

                                Section::make('Berat Aktual & Dimensi Paket (Hitung Volumetrik)')
                                    ->description('Dimensi P × L × T dipakai sistem untuk menghitung berat volumetrik otomatis: (P × L × T / 6000) × 1000 gram. Ongkir dihitung dari angka terbesar antara berat aktual dan volumetrik.')
                                    ->schema([
                                        Grid::make(4)
                                            ->schema([
                                                TextInput::make('weight_gram')
                                                    ->label('Berat Aktual')
                                                    ->numeric()
                                                    ->minValue(1)
                                                    ->suffix('gram')
                                                    ->default(500)
                                                    ->required(),

                                                TextInput::make('length_cm')
                                                    ->label('Panjang (P)')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->step('0.01')
                                                    ->suffix('cm')
                                                    ->placeholder('30'),

                                                TextInput::make('width_cm')
                                                    ->label('Lebar (L)')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->step('0.01')
                                                    ->suffix('cm')
                                                    ->placeholder('20'),

                                                TextInput::make('height_cm')
                                                    ->label('Tinggi (T)')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->step('0.01')
                                                    ->suffix('cm')
                                                    ->placeholder('15'),
                                            ]),
                                    ]),

                                Section::make('Tabel Spesifikasi Tambahan (Opsional)')
                                    ->collapsible()
                                    ->collapsed()
                                    ->schema([
                                        KeyValue::make('specifications')
                                            ->label('Atribut Spesifikasi')
                                            ->keyLabel('Parameter')
                                            ->valueLabel('Keterangan')
                                            ->keyPlaceholder('Misal: Material, Isi Paket')
                                            ->valuePlaceholder('Misal: Plastik ABS BPA-Free')
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // ==========================================
                        // TAB 4: VARIAN & STOK
                        // ==========================================
                        Tab::make('Varian & Stok')
                            ->icon('heroicon-o-squares-2x2')
                            ->schema([
                                Section::make('Stok Utama Gudang')
                                    ->schema([
                                        TextInput::make('stock')
                                            ->required()
                                            ->numeric()
                                            ->minValue(0)
                                            ->default(0)
                                            ->suffix('pcs')
                                            ->label('Jumlah Stok Utama')
                                            ->helperText('Produk aktif dengan stok <= 10 otomatis memunculkan peringatan di Dasbor & badge sidebar.'),
                                    ]),

                                Section::make('Daftar Varian (Opsional)')
                                    ->description('Tambahkan pilihan warna, ukuran, atau model jika produk memiliki lebih dari satu varian.')
                                    ->schema([
                                        Repeater::make('variants')
                                            ->relationship('variants')
                                            ->label('Variasi Produk')
                                            ->addActionLabel('Tambah Varian')
                                            ->schema([
                                                Grid::make(3)
                                                    ->schema([
                                                        TextInput::make('name')
                                                            ->label('Nama Varian')
                                                            ->placeholder('Contoh: Warna Merah')
                                                            ->required(),

                                                        TextInput::make('stock')
                                                            ->label('Stok Varian')
                                                            ->numeric()
                                                            ->default(10)
                                                            ->suffix('pcs')
                                                            ->required(),

                                                        TextInput::make('sku')
                                                            ->label('SKU Varian (Opsional)')
                                                            ->placeholder('MN-EDU-001-MRH'),
                                                    ]),

                                                Grid::make(3)
                                                    ->schema([
                                                        TextInput::make('price')
                                                            ->label('Harga Khusus Varian (Opsional)')
                                                            ->numeric()
                                                            ->prefix('Rp')
                                                            ->helperText('Kosongkan jika sama dengan harga dasar'),

                                                        FileUpload::make('image_path')
                                                            ->label('Foto Varian')
                                                            ->image()
                                                            ->disk('public')
                                                            ->directory('products/variants')
                                                            ->visibility('public'),

                                                        Toggle::make('is_active')
                                                            ->label('Varian Aktif')
                                                            ->default(true)
                                                            ->onColor('success')
                                                            ->inline(false),
                                                    ]),
                                            ])
                                            ->defaultItems(0)
                                            ->reorderable(true)
                                            ->orderColumn('sort_order')
                                            ->collapsible()
                                            ->itemLabel(fn (array $state): ?string =>
                                                isset($state['name']) && filled($state['name'])
                                                    ? "Varian: {$state['name']} (Stok: " . ($state['stock'] ?? 0) . ' pcs)'
                                                    : 'Pilihan Varian'
                                            ),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
