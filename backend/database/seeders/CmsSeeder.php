<?php

namespace Database\Seeders;

use App\Models\Cms\Banner;
use App\Models\Cms\CmsSetting;
use App\Models\Cms\EmailTemplate;
use App\Models\Cms\HomepageSection;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Page;
use App\Models\Cms\PageBlock;
use App\Models\Cms\Popup;
use App\Models\User;
use App\Support\CmsCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create or migrate Content Editor test account (non-destructive if already exists)
        $legacyEditor = User::where('email', 'editor@radiantstudio.com')->first();
        if ($legacyEditor) {
            $legacyEditor->update([
                'email' => 'cms@radiantcode.web.id',
                'name' => 'Content Editor',
                'password' => Hash::make('password'),
                'role' => 'content_editor',
                'email_verified_at' => now(),
            ]);
        } else {
            User::firstOrCreate(
                ['email' => 'cms@radiantcode.web.id'],
                [
                    'name' => 'Content Editor',
                    'password' => Hash::make('password'),
                    'role' => 'content_editor',
                    'email_verified_at' => now(),
                ]
            );
        }

        // 2. Default CMS Settings — Toko Grosir Mainan B2B (non-destructive: firstOrCreate preserves admin edits)
        $settings = [
            // General
            ['key' => 'site_name', 'label' => 'Nama Toko', 'value' => 'Toko Grosir Mainan', 'type' => 'text', 'group' => 'general'],
            ['key' => 'site_tagline', 'label' => 'Tagline', 'value' => 'Pusat Grosir & Distributor Mainan Anak Ber-SNI', 'type' => 'text', 'group' => 'general'],
            ['key' => 'site_email', 'label' => 'Email Toko', 'value' => 'admin@tokogrosirmainan.com', 'type' => 'text', 'group' => 'general'],
            ['key' => 'site_phone', 'label' => 'No. Telepon', 'value' => '+62 812-3456-7890', 'type' => 'text', 'group' => 'general'],
            ['key' => 'site_whatsapp', 'label' => 'WhatsApp CS', 'value' => '+6281234567890', 'type' => 'text', 'group' => 'general'],
            ['key' => 'site_address', 'label' => 'Alamat Gudang', 'value' => 'Kawasan Pergudangan Sentra Niaga Blok B No. 12, Tangerang, Banten', 'type' => 'textarea', 'group' => 'general'],
            ['key' => 'site_currency', 'label' => 'Mata Uang', 'value' => 'IDR', 'type' => 'text', 'group' => 'general'],
            ['key' => 'copyright_text', 'label' => 'Copyright', 'value' => '© {year} Toko Grosir Mainan. Hak cipta dilindungi undang-undang.', 'type' => 'text', 'group' => 'general'],
            ['key' => 'powered_by_text', 'label' => 'Powered By', 'value' => 'Platform Grosir Mainan B2B • Invoice Resmi PDF', 'type' => 'text', 'group' => 'general'],
            ['key' => 'maintenance_mode', 'label' => 'Maintenance Mode', 'value' => '0', 'type' => 'boolean', 'group' => 'general'],
            ['key' => 'enable_language_switcher', 'label' => 'Tampilkan Pengganti Bahasa (ID/EN)', 'value' => '0', 'type' => 'boolean', 'group' => 'general'],

            // Branding
            ['key' => 'primary_color', 'label' => 'Warna Primer', 'value' => '#0F172A', 'type' => 'color', 'group' => 'branding'],
            ['key' => 'accent_color', 'label' => 'Warna Aksen', 'value' => '#1D4ED8', 'type' => 'color', 'group' => 'branding'],
            ['key' => 'font_family', 'label' => 'Font Family', 'value' => 'Plus Jakarta Sans', 'type' => 'select', 'group' => 'branding'],

            // Announcement Bar
            ['key' => 'announcement_active', 'label' => 'Announcement Aktif', 'value' => '1', 'type' => 'boolean', 'group' => 'announcement'],
            ['key' => 'announcement_text', 'label' => 'Teks Announcement (ID)', 'value' => 'Order Kartonan? Konsultasi Ongkir Kargo JTR & Indah Cargo Gratis via WhatsApp', 'type' => 'text', 'group' => 'announcement'],
            ['key' => 'announcement_text_en', 'label' => 'Teks Announcement (EN)', 'value' => 'Carton Orders? Free Cargo Shipping Consultation via WhatsApp', 'type' => 'text', 'group' => 'announcement'],
            ['key' => 'announcement_right_text', 'label' => 'Teks Topbar Kanan', 'value' => 'Portal Grosir B2B • Invoice Resmi PDF', 'type' => 'text', 'group' => 'announcement'],
            ['key' => 'announcement_link', 'label' => 'Link Announcement', 'value' => '/products?view=table', 'type' => 'text', 'group' => 'announcement'],
            ['key' => 'announcement_bg_color', 'label' => 'BG Announcement', 'value' => '#0F172A', 'type' => 'color', 'group' => 'announcement'],
            ['key' => 'announcement_text_color', 'label' => 'Teks BG Announcement', 'value' => '#FFFFFF', 'type' => 'color', 'group' => 'announcement'],

            // Social Media
            ['key' => 'social_whatsapp', 'label' => 'WhatsApp Link', 'value' => 'https://wa.me/6281234567890', 'type' => 'text', 'group' => 'social'],
            ['key' => 'social_instagram', 'label' => 'Instagram', 'value' => '', 'type' => 'text', 'group' => 'social'],
            ['key' => 'social_twitter', 'label' => 'Twitter / X', 'value' => '', 'type' => 'text', 'group' => 'social'],
            ['key' => 'social_github', 'label' => 'GitHub', 'value' => '', 'type' => 'text', 'group' => 'social'],
            ['key' => 'social_tiktok', 'label' => 'TikTok', 'value' => '', 'type' => 'text', 'group' => 'social'],
            ['key' => 'social_youtube', 'label' => 'YouTube', 'value' => '', 'type' => 'text', 'group' => 'social'],

            // Footer
            ['key' => 'footer_about_desc', 'label' => 'Deskripsi Footer (ID)', 'value' => 'Toko Grosir Mainan adalah pusat grosir & distributor mainan anak ber-SNI terpercaya untuk toko mainan, reseller marketplace, sekolah/PAUD, dan pengadaan partai di seluruh Indonesia.', 'type' => 'textarea', 'group' => 'footer'],
            ['key' => 'footer_about_desc_en', 'label' => 'Deskripsi Footer (EN)', 'value' => 'Toko Grosir Mainan is a trusted B2B wholesale distributor of SNI-certified kids toys for retail shops, resellers, and institutions across Indonesia.', 'type' => 'textarea', 'group' => 'footer'],
            ['key' => 'footer_verified_payment', 'label' => 'Label Pembayaran', 'value' => 'Metode Pembayaran Resmi', 'type' => 'text', 'group' => 'footer'],
            ['key' => 'footer_payment_methods', 'label' => 'Metode Pembayaran', 'value' => 'MIDTRANS,QRIS,BCA,MANDIRI,BNI,BRI,GOPAY,SHOPEEPAY', 'type' => 'text', 'group' => 'footer'],
            [
                'key' => 'footer_trust_pillars',
                'label' => 'Trust Pillars',
                'value' => json_encode([
                    ['icon' => 'ShieldCheck', 'title' => 'Produk Ber-SNI', 'title_en' => 'SNI Certified', 'subtitle' => 'Aman & resmi untuk ritel', 'subtitle_en' => 'Safe for retail'],
                    ['icon' => 'BarChart3', 'title' => 'Harga Bertingkat', 'title_en' => 'Tiered Pricing', 'subtitle' => 'Makin banyak makin hemat', 'subtitle_en' => 'Volume discounts'],
                    ['icon' => 'Truck', 'title' => 'Support Kargo', 'title_en' => 'Cargo Support', 'subtitle' => 'JTR, Indah & Sentral Cargo', 'subtitle_en' => 'Nationwide cargo'],
                    ['icon' => 'FileText', 'title' => 'Invoice PDF', 'title_en' => 'PDF Invoice', 'subtitle' => 'Otomatis terbit per order', 'subtitle_en' => 'Ready for accounting'],
                ]),
                'type' => 'json',
                'group' => 'footer',
            ],

            // SEO
            ['key' => 'seo_title_template', 'label' => 'SEO Title Template', 'value' => '{page} | Toko Grosir Mainan', 'type' => 'text', 'group' => 'seo'],
            ['key' => 'seo_default_description', 'label' => 'SEO Default Description (ID)', 'value' => 'Toko Grosir Mainan — Pusat grosir & distributor mainan anak ber-SNI dengan harga bertingkat otomatis, order kartonan, estimasi kargo, dan Invoice resmi PDF.', 'type' => 'textarea', 'group' => 'seo'],
            ['key' => 'seo_default_description_en', 'label' => 'SEO Default Description (EN)', 'value' => 'Toko Grosir Mainan — B2B wholesale distributor for SNI-certified kids toys with automatic tiered pricing, cargo quotes, and official PDF invoices.', 'type' => 'textarea', 'group' => 'seo'],
        ];

        foreach ($settings as $setting) {
            CmsSetting::firstOrCreate(['key' => $setting['key']], $setting);
        }

        // 3. Navigation Menus
        $headerMenu = Menu::firstOrCreate(
            ['location' => 'header'],
            ['name' => 'Navigasi Utama', 'is_active' => true]
        );

        $headerItems = [
            ['label' => 'Beranda', 'label_translations' => ['id' => 'Beranda', 'en' => 'Home'], 'url' => '/', 'sort_order' => 1],
            ['label' => 'Katalog Grosir', 'label_translations' => ['id' => 'Katalog Grosir', 'en' => 'Wholesale Catalog'], 'url' => '/products', 'sort_order' => 2],
            ['label' => 'Order Cepat', 'label_translations' => ['id' => 'Order Cepat', 'en' => 'Quick Order'], 'url' => '/products?view=table', 'sort_order' => 3],
            ['label' => 'Syarat Grosir', 'label_translations' => ['id' => 'Syarat Grosir', 'en' => 'Wholesale Terms'], 'url' => '/pages/terms', 'sort_order' => 4],
            ['label' => 'Bantuan & FAQ', 'label_translations' => ['id' => 'Bantuan & FAQ', 'en' => 'Help & FAQ'], 'url' => '/pages/faq', 'sort_order' => 5],
        ];

        foreach ($headerItems as $item) {
            MenuItem::firstOrCreate(
                ['menu_id' => $headerMenu->id, 'url' => $item['url']],
                array_merge($item, ['menu_id' => $headerMenu->id, 'type' => 'custom', 'is_visible' => true])
            );
        }

        // Footer Column 1: Katalog Grosir
        $footerCol1 = Menu::firstOrCreate(
            ['location' => 'footer_col_1'],
            ['name' => 'Katalog Grosir', 'is_active' => true]
        );
        $col1Items = [
            ['label' => 'Semua Produk Mainan', 'label_translations' => ['id' => 'Semua Produk Mainan', 'en' => 'All Toy Products'], 'url' => '/products', 'sort_order' => 1],
            ['label' => 'Mode Order Cepat', 'label_translations' => ['id' => 'Mode Order Cepat', 'en' => 'Quick Order Table'], 'url' => '/products?view=table', 'sort_order' => 2],
            ['label' => 'Produk Ber-SNI', 'label_translations' => ['id' => 'Produk Ber-SNI', 'en' => 'SNI Certified Toys'], 'url' => '/products?is_sni=1', 'sort_order' => 3],
            ['label' => 'Wishlist Saya', 'label_translations' => ['id' => 'Wishlist Saya', 'en' => 'My Wishlist'], 'url' => '/wishlist', 'sort_order' => 4],
        ];
        foreach ($col1Items as $item) {
            MenuItem::firstOrCreate(
                ['menu_id' => $footerCol1->id, 'url' => $item['url']],
                array_merge($item, ['menu_id' => $footerCol1->id, 'type' => 'custom', 'is_visible' => true])
            );
        }

        // Footer Column 2: Layanan Mitra
        $footerCol2 = Menu::firstOrCreate(
            ['location' => 'footer_col_2'],
            ['name' => 'Layanan Mitra', 'is_active' => true]
        );
        $col2Items = [
            ['label' => 'Checkout & Kargo', 'label_translations' => ['id' => 'Checkout & Kargo', 'en' => 'Checkout & Cargo'], 'url' => '/checkout', 'sort_order' => 1],
            ['label' => 'Riwayat & Invoice PDF', 'label_translations' => ['id' => 'Riwayat & Invoice PDF', 'en' => 'Orders & PDF Invoice'], 'url' => '/dashboard?tab=orders', 'sort_order' => 2],
            ['label' => 'Syarat Grosir & Retur', 'label_translations' => ['id' => 'Syarat Grosir & Retur', 'en' => 'Wholesale & Returns'], 'url' => '/pages/returns', 'sort_order' => 3],
            ['label' => 'Bantuan & FAQ', 'label_translations' => ['id' => 'Bantuan & FAQ', 'en' => 'Help & FAQ'], 'url' => '/pages/faq', 'sort_order' => 4],
        ];
        foreach ($col2Items as $item) {
            MenuItem::firstOrCreate(
                ['menu_id' => $footerCol2->id, 'url' => $item['url']],
                array_merge($item, ['menu_id' => $footerCol2->id, 'type' => 'custom', 'is_visible' => true])
            );
        }

        // Footer Column 3: Perusahaan
        $footerCol3 = Menu::firstOrCreate(
            ['location' => 'footer_col_3'],
            ['name' => 'Perusahaan', 'is_active' => true]
        );
        $col3Items = [
            ['label' => 'Tentang Toko Grosir Mainan', 'label_translations' => ['id' => 'Tentang Toko Grosir Mainan', 'en' => 'About Toko Grosir Mainan'], 'url' => '/pages/about', 'sort_order' => 1],
            ['label' => 'Informasi Pengiriman & Kargo', 'label_translations' => ['id' => 'Informasi Pengiriman & Kargo', 'en' => 'Shipping & Cargo'], 'url' => '/pages/shipping', 'sort_order' => 2],
            ['label' => 'Hubungi Kami', 'label_translations' => ['id' => 'Hubungi Kami', 'en' => 'Contact Us'], 'url' => '/pages/contact', 'sort_order' => 3],
            ['label' => 'Kebijakan Privasi', 'label_translations' => ['id' => 'Kebijakan Privasi', 'en' => 'Privacy Policy'], 'url' => '/pages/privacy', 'sort_order' => 4],
        ];
        foreach ($col3Items as $item) {
            MenuItem::firstOrCreate(
                ['menu_id' => $footerCol3->id, 'url' => $item['url']],
                array_merge($item, ['menu_id' => $footerCol3->id, 'type' => 'custom', 'is_visible' => true])
            );
        }

        // 4. Static Pages
        $pages = [
            [
                'title' => 'Tentang Kami',
                'title_translations' => ['id' => 'Tentang Kami', 'en' => 'About Us'],
                'slug' => 'about',
                'template' => 'default',
                'status' => 'published',
                'show_in_nav' => true,
                'show_in_footer' => true,
                'blocks' => [
                    [
                        'type' => 'heading',
                        'content' => ['level' => 1, 'text' => 'Tentang Toko Grosir Mainan: Partner Grosir Mainan Anak Ber-SNI'],
                        'content_translations' => ['en' => ['text' => 'About Toko Grosir Mainan: Your SNI Toy Wholesale Partner']],
                    ],
                    [
                        'type' => 'text',
                        'content' => ['body' => 'Toko Grosir Mainan melayani pengadaan stok mainan anak ber-SNI untuk toko ritel, reseller marketplace, koperasi sekolah, dan PAUD di seluruh Indonesia dengan skema harga grosir bertingkat yang transparan.'],
                        'content_translations' => ['en' => ['body' => 'Toko Grosir Mainan supplies SNI-certified kids toys to retail stores, marketplace resellers, and schools across Indonesia with transparent tiered wholesale pricing.']],
                    ],
                    [
                        'type' => 'accordion',
                        'content' => [
                            'items' => [
                                ['title' => 'Visi Kami', 'body' => 'Menjadi pusat distribusi grosir mainan B2B paling rapi, transparan, dan terpercaya bagi pelaku usaha di Indonesia.'],
                                ['title' => 'Komitmen Layanan', 'body' => '1. Harga bertingkat otomatis langsung gudang.\n2. Packing aman dengan dukungan kargo JTR, Indah Cargo, dan Sentral Cargo.\n3. Invoice resmi PDF otomatis untuk pembukuan toko.'],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Bantuan & FAQ',
                'title_translations' => ['id' => 'Bantuan & FAQ', 'en' => 'Help & FAQ'],
                'slug' => 'faq',
                'template' => 'default',
                'status' => 'published',
                'show_in_nav' => true,
                'show_in_footer' => true,
                'blocks' => [
                    [
                        'type' => 'heading',
                        'content' => ['level' => 1, 'text' => 'Pertanyaan yang Sering Diajukan (FAQ Grosir)'],
                        'content_translations' => ['en' => ['text' => 'Frequently Asked Questions (Wholesale FAQ)']],
                    ],
                    [
                        'type' => 'accordion',
                        'content' => [
                            'items' => [
                                ['title' => 'Apakah wajib beli 1 karton?', 'body' => 'Tidak wajib. Anda bisa mulai order satuan maupun mengikuti rekomendasi MOQ 3–12 pcs untuk langsung mendapatkan harga grosir bertingkat.'],
                                ['title' => 'Bagaimana cara hitung ongkir kargo untuk order banyak?', 'body' => 'Di halaman Checkout tersedia estimasi otomatis (JNE REG, J&T, JTR, Indah Cargo, Sentral Cargo) berdasarkan berat aktual & volumetrik, serta opsi Konfirmasi Ongkir Kargo Manual oleh admin.'],
                                ['title' => 'Apakah setiap pesanan mendapatkan invoice resmi?', 'body' => 'Ya. Setiap pesanan otomatis menerbitkan nomor invoice format INV/YYYYMM/XXXX yang bisa diunduh dalam format PDF dari halaman Riwayat Pesanan.'],
                                ['title' => 'Metode pembayaran apa saja yang tersedia?', 'body' => 'Kami menerima Virtual Account (BCA, Mandiri, BNI, BRI), QRIS, e-Wallet, dan pembayaran terverifikasi via Midtrans.'],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Syarat Grosir & Ketentuan',
                'title_translations' => ['id' => 'Syarat Grosir & Ketentuan', 'en' => 'Wholesale Terms & Conditions'],
                'slug' => 'terms',
                'template' => 'default',
                'status' => 'published',
                'show_in_nav' => false,
                'show_in_footer' => true,
                'blocks' => [
                    [
                        'type' => 'heading',
                        'content' => ['level' => 1, 'text' => 'Syarat & Ketentuan Grosir Toko Grosir Mainan'],
                        'content_translations' => ['en' => ['text' => 'Toko Grosir Mainan Wholesale Terms & Conditions']],
                    ],
                    [
                        'type' => 'text',
                        'content' => ['body' => 'Harga grosir bertingkat otomatis aktif sesuai jumlah pembelian per SKU. Untuk pesanan partai besar (di atas 30 kg), kami sarankan memilih opsi Konfirmasi Ongkir Kargo Manual agar tim gudang dapat mencarikan tarif ekspedisi termurah.'],
                    ],
                ],
            ],
            [
                'title' => 'Kebijakan Privasi',
                'title_translations' => ['id' => 'Kebijakan Privasi', 'en' => 'Privacy Policy'],
                'slug' => 'privacy',
                'template' => 'default',
                'status' => 'published',
                'show_in_nav' => false,
                'show_in_footer' => true,
                'blocks' => [
                    [
                        'type' => 'heading',
                        'content' => ['level' => 1, 'text' => 'Kebijakan Privasi Mitra'],
                        'content_translations' => ['en' => ['text' => 'Partner Privacy Policy']],
                    ],
                    [
                        'type' => 'text',
                        'content' => ['body' => 'Toko Grosir Mainan menjaga kerahasiaan data toko, riwayat pembelian, dan alamat pengiriman mitra. Kami tidak membagikan data Anda kepada pihak ketiga tanpa izin.'],
                    ],
                ],
            ],
            [
                'title' => 'Informasi Pengiriman & Kargo',
                'title_translations' => ['id' => 'Informasi Pengiriman & Kargo', 'en' => 'Shipping & Cargo Information'],
                'slug' => 'shipping',
                'template' => 'default',
                'status' => 'published',
                'show_in_nav' => false,
                'show_in_footer' => true,
                'blocks' => [
                    [
                        'type' => 'heading',
                        'content' => ['level' => 1, 'text' => 'Pengiriman Reguler & Kargo Partai'],
                        'content_translations' => ['en' => ['text' => 'Regular Courier & Bulk Cargo']],
                    ],
                    [
                        'type' => 'text',
                        'content' => ['body' => 'Berat tagih menggunakan nilai terbesar antara berat aktual dan berat volumetrik ((P × L × T / 6000) × 1000 gram). Kami mendukung JNE REG, J&T EZ, JNE JTR, Indah Cargo, dan Sentral Cargo ke seluruh Indonesia.'],
                    ],
                ],
            ],
            [
                'title' => 'Kebijakan Pengembalian & Retur',
                'title_translations' => ['id' => 'Kebijakan Pengembalian & Retur', 'en' => 'Return Policy'],
                'slug' => 'returns',
                'template' => 'default',
                'status' => 'published',
                'show_in_nav' => false,
                'show_in_footer' => true,
                'blocks' => [
                    [
                        'type' => 'heading',
                        'content' => ['level' => 1, 'text' => 'Kebijakan Retur Barang Grosir'],
                        'content_translations' => ['en' => ['text' => 'Wholesale Return Policy']],
                    ],
                    [
                        'type' => 'text',
                        'content' => ['body' => 'Klaim barang kurang atau cacat produksi dapat diajukan maksimal 3×24 jam setelah paket diterima dengan melampirkan video unboxing lengkap tanpa jeda dan nomor invoice.'],
                    ],
                ],
            ],
            [
                'title' => 'Hubungi Kami',
                'title_translations' => ['id' => 'Hubungi Kami', 'en' => 'Contact Us'],
                'slug' => 'contact',
                'template' => 'default',
                'status' => 'published',
                'show_in_nav' => true,
                'show_in_footer' => true,
                'blocks' => [
                    [
                        'type' => 'heading',
                        'content' => ['level' => 1, 'text' => 'Hubungi Tim Grosir Toko Grosir Mainan'],
                        'content_translations' => ['en' => ['text' => 'Contact the Toko Grosir Mainan Wholesale Team']],
                    ],
                    [
                        'type' => 'text',
                        'content' => ['body' => 'Butuh rekomendasi paket usaha, penawaran partai kontainer, atau cek ongkir kargo? Hubungi tim kami melalui WhatsApp atau email ke admin@tokogrosirmainan.com (Senin–Sabtu, 08.30–17.00 WIB).'],
                    ],
                ],
            ],
        ];

        foreach ($pages as $p) {
            $blocks = $p['blocks'];
            unset($p['blocks']);

            $page = Page::firstOrCreate(
                ['slug' => $p['slug']],
                array_merge($p, ['published_at' => now()])
            );

            if ($page->blocks()->count() === 0) {
                foreach ($blocks as $idx => $block) {
                    PageBlock::create([
                        'page_id' => $page->id,
                        'type' => $block['type'],
                        'content' => $block['content'],
                        'content_translations' => $block['content_translations'] ?? null,
                        'sort_order' => $idx + 1,
                        'is_visible' => true,
                    ]);
                }
            }
        }

        // 5. Homepage Sections
        $sections = [
            [
                'type' => 'hero',
                'title' => 'Hero Banner',
                'sort_order' => 1,
                'is_active' => true,
                'config' => [
                    'badge' => 'GROSIR & PARTAI SNI',
                    'title' => 'Stok Grosir Mainan Ber-SNI Siap Kirim Se-Indonesia',
                    'subtitle' => 'Beli satuan atau partai dus-dusan dengan harga grosir bertingkat otomatis mulai 6 pcs. Dukungan ekspedisi reguler, kargo hemat, dan Invoice resmi PDF.',
                    'cta_primary_text' => 'Lihat Katalog Grosir',
                    'cta_primary_link' => '/products',
                    'cta_secondary_text' => 'Order Cepat',
                    'cta_secondary_link' => '/products?view=table',
                ],
                'config_translations' => [
                    'en' => [
                        'badge' => 'WHOLESALE & BULK SNI',
                        'title' => 'Ready-Stock SNI Wholesale Toys Shipped Nationwide',
                        'subtitle' => 'Buy single units or full cartons with automatic tiered pricing starting at 6 pcs, cargo shipping quotes, and official PDF invoices.',
                        'cta_primary_text' => 'Browse Catalog',
                        'cta_secondary_text' => 'Quick Order',
                    ],
                ],
            ],
            [
                'type' => 'categories',
                'title' => 'Kategori & Usia Mainan',
                'sort_order' => 2,
                'is_active' => true,
                'config' => [
                    'badge' => 'Koleksi Grosir',
                    'title' => 'Kategori & Kelompok Usia',
                    'subtitle' => 'Telusuri koleksi mainan ber-SNI berdasarkan kategori atau rentang usia anak.',
                    'limit' => 8,
                ],
            ],
            [
                'type' => 'product_showcase',
                'title' => 'Showcase Produk Grosir',
                'sort_order' => 3,
                'is_active' => true,
                'config' => [
                    'badge' => 'Stok Unggulan',
                    'title' => 'Produk Grosir Pilihan',
                    'subtitle' => 'Stok siap kirim langsung gudang dengan tier harga otomatis.',
                    'limit' => 6,
                    'selection_mode' => 'auto',
                    'show_tabs' => true,
                    'pinned_product_ids' => [],
                    'manual_tab_label' => 'Pilihan Kami',
                ],
            ],
            [
                'type' => 'promo_strip',
                'title' => 'Banner Promo Kartonan',
                'sort_order' => 4,
                'is_active' => true,
                'config' => [
                    'badge' => 'PROMO KARTONAN',
                    'title' => 'Penawaran Partai & Edukasi',
                    'subtitle' => 'Harga lebih hemat untuk pembelian dus-dusan dan paket usaha toko mainan.',
                ],
            ],
            [
                'type' => 'brand_story',
                'title' => 'Kenapa Toko Grosir Mainan?',
                'sort_order' => 5,
                'is_active' => true,
                'config' => [
                    'badge' => 'Kenapa Toko Grosir Mainan?',
                    'title' => 'Supplier Mainan Praktis untuk Toko & Reseller',
                    'subtitle' => 'Kelola kulakan toko lebih cepat melalui Mode Order Cepat, cek ongkir volumetrik real-time, dan unduh invoice pembukuan otomatis.',
                    'image' => 'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=1000&q=80',
                    'points' => [
                        [
                            'title' => 'Harga Transparan Langsung Gudang',
                            'description' => 'Tier harga grosir otomatis tanpa markup tersembunyi.',
                            'text' => 'Harga Transparan Langsung Gudang',
                        ],
                        [
                            'title' => 'Packing Aman + Opsi Kargo Hemat',
                            'description' => 'Dukungan JNE JTR, Indah Cargo, Sentral Cargo & konfirmasi ongkir manual.',
                            'text' => 'Packing Aman + Opsi Kargo Hemat',
                        ],
                        [
                            'title' => 'Invoice PDF Resmi & Support Reseller',
                            'description' => 'Setiap order otomatis menghasilkan invoice formal siap cetak.',
                            'text' => 'Invoice PDF Resmi & Support Reseller',
                        ],
                    ],
                    'cta_text' => 'Mulai Order Cepat Sekarang',
                    'cta_link' => '/products?view=table',
                ],
            ],
            [
                'type' => 'newsletter',
                'title' => 'Bantuan Harga Partai Besar',
                'sort_order' => 6,
                'is_active' => true,
                'config' => [
                    'title' => 'Butuh Daftar Harga Partai Besar atau Konsultasi Paket Usaha?',
                    'subtitle' => 'Unduh katalog harga grosir lengkap (PDF/XLSX) atau hubungi admin kami langsung melalui WhatsApp untuk rekomendasi stok toko Anda.',
                    'button_text' => 'Hubungi Admin via WhatsApp',
                ],
            ],
        ];

        foreach ($sections as $section) {
            $existing = HomepageSection::where('type', $section['type'])->first();
            if (!$existing) {
                HomepageSection::create($section);
            } elseif ($section['type'] === 'brand_story' && empty($existing->config['points'])) {
                $existing->update([
                    'config' => array_merge($existing->config ?? [], [
                        'points' => $section['config']['points'],
                        'image' => $existing->config['image'] ?? $section['config']['image'],
                    ]),
                ]);
            }
        }

        // 6. Promotional Banners — 3 Hero Slider + 2 Promo Strip (2 kolom sejajar)
        Banner::firstOrCreate(
            ['title' => 'Stok Grosir Mainan Ber-SNI Siap Kirim Se-Indonesia'],
            [
                'title_translations' => ['en' => 'SNI Wholesale Toys Ready to Ship Nationwide'],
                'subtitle' => 'Balok edukasi, RC, boneka, diecast & board game lengkap untuk toko dan reseller.',
                'subtitle_translations' => ['en' => 'Educational blocks, RC cars, plush, diecast & board games ready for retail.'],
                'image' => 'https://images.unsplash.com/photo-1596461404969-9ae70f2830c1?auto=format&fit=crop&w=1200&q=80',
                'link' => '/products',
                'placement' => Banner::PLACEMENT_HERO_SLIDER,
                'cta_text' => 'Lihat Katalog',
                'cta_text_translations' => ['en' => 'Browse Catalog'],
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        Banner::firstOrCreate(
            ['title' => 'Paket Usaha Toko Mainan — Harga Bertingkat Mulai 6 Pcs'],
            [
                'title_translations' => ['en' => 'Toy Shop Starter Packs — Tiered Prices from 6 Pcs'],
                'subtitle' => 'Makin banyak jumlah order per SKU, harga satuan otomatis turun hingga 22%.',
                'subtitle_translations' => ['en' => 'Order higher volume per SKU and unlock automatic discounts up to 22%.'],
                'image' => 'https://images.unsplash.com/photo-1558060370-d644479cb6f7?auto=format&fit=crop&w=1200&q=80',
                'link' => '/products?view=table',
                'placement' => Banner::PLACEMENT_HERO_SLIDER,
                'cta_text' => 'Buka Order Cepat',
                'cta_text_translations' => ['en' => 'Quick Order'],
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        Banner::firstOrCreate(
            ['title' => 'Order Kartonan Hemat via JTR & Indah Cargo'],
            [
                'title_translations' => ['en' => 'Save More on Carton Orders via Cargo Shipping'],
                'subtitle' => 'Perhitungan berat volumetrik otomatis dan opsi konfirmasi ongkir kargo manual.',
                'subtitle_translations' => ['en' => 'Automatic volumetric weight calculation plus manual cargo quote option.'],
                'image' => 'https://images.unsplash.com/photo-1566576912321-d58ddd7a6088?auto=format&fit=crop&w=1200&q=80',
                'link' => '/products?is_sni=1',
                'placement' => Banner::PLACEMENT_HERO_SLIDER,
                'cta_text' => 'Cek Produk SNI',
                'cta_text_translations' => ['en' => 'View SNI Toys'],
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        // Promo Strip (2 kolom sejajar agar tidak pincang)
        Banner::firstOrCreate(
            ['title' => 'Promo Kartonan Libur Sekolah'],
            [
                'title_translations' => ['en' => 'School Holiday Carton Deals'],
                'subtitle' => 'Potongan ekstra pembelian 1–2 dus untuk produk outdoor, RC, dan board game.',
                'subtitle_translations' => ['en' => 'Extra savings on 1–2 carton orders for outdoor toys, RC, and board games.'],
                'image' => 'https://images.unsplash.com/photo-1641708620788-76fafb66787a?auto=format&fit=crop&w=1200&q=80',
                'link' => '/products?view=table',
                'placement' => Banner::PLACEMENT_PROMO_STRIP,
                'cta_text' => 'Order Kartonan',
                'cta_text_translations' => ['en' => 'Order Cartons'],
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        Banner::firstOrCreate(
            ['title' => 'Katalog Mainan Edukasi Terlaris'],
            [
                'title_translations' => ['en' => 'Best-Selling Educational Toys'],
                'subtitle' => 'Balok kayu Montessori, brick konstruksi, dan puzzle ber-SNI siap stok PAUD & toko.',
                'subtitle_translations' => ['en' => 'Wooden Montessori blocks, bricks, and SNI puzzles ready for schools & shops.'],
                'image' => 'https://images.unsplash.com/photo-1587654780291-39c9404d746b?auto=format&fit=crop&w=1200&q=80',
                'link' => '/products?age_range=3-5+Tahun',
                'placement' => Banner::PLACEMENT_PROMO_STRIP,
                'cta_text' => 'Lihat Edukasi',
                'cta_text_translations' => ['en' => 'Explore Toys'],
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // 7. Popups (default nonaktif)
        Popup::firstOrCreate(
            ['name' => 'welcome_modal'],
            [
                'title' => 'Selamat Datang di Toko Grosir Mainan!',
                'title_translations' => ['en' => 'Welcome to Toko Grosir Mainan!'],
                'description' => 'Gunakan Mode Order Cepat untuk melihat seluruh tier harga grosir per karton dan unduh katalog PDF/Excel.',
                'type' => 'welcome',
                'show_on' => 'home',
                'cta_text' => 'Buka Mode Order Cepat',
                'cta_link' => '/products?view=table',
                'delay_seconds' => 5,
                'show_once_per_session' => true,
                'is_active' => false,
            ]
        );

        // 8. Email Templates
        EmailTemplate::firstOrCreate(
            ['slug' => 'order_confirmation'],
            [
                'name' => 'Konfirmasi Pesanan',
                'subject' => 'Pesanan #{order_number} Telah Diterima — Toko Grosir Mainan',
                'subject_translations' => ['en' => 'Order #{order_number} Received — Toko Grosir Mainan'],
                'header_text' => 'Terima kasih atas pesanan grosir Anda!',
                'body_content' => 'Halo {customer_name}, pesanan Anda #{order_number} telah berhasil kami terima dan sedang diproses tim gudang Toko Grosir Mainan.',
                'footer_text' => 'Butuh bantuan ongkir kargo? Balas email ini atau hubungi WhatsApp CS kami.',
                'is_active' => true,
            ]
        );

        // 9. Invalidate CMS cache
        CmsCache::bump();
    }
}
