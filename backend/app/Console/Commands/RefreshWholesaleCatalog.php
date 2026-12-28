<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Cms\Banner;
use App\Models\Cms\CmsSetting;
use App\Models\Cms\EmailTemplate;
use App\Models\Cms\HomepageSection;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Page;
use App\Models\Cms\PageBlock;
use App\Models\Cms\Popup;
use App\Models\Order;
use App\Models\Product;
use App\Support\CmsCache;
use Database\Seeders\CmsSeeder;
use Database\Seeders\WholesaleSettingsSeeder;
use Database\Seeders\WholesaleToySeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RefreshWholesaleCatalog extends Command
{
    protected $signature = 'grosir:refresh-catalog
        {--force : Jalankan tanpa konfirmasi interaktif}
        {--keep-cms : Jangan reset tabel CMS (hanya reset kategori & produk)}';

    protected $description = 'Reset katalog lama (elektronik/fashion) & konten CMS menjadi Toko Grosir Mainan tanpa menghapus akun admin atau user.';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $ok = $this->confirm(
                'Ini akan menghapus kategori/produk lama di luar katalog WholesaleToySeeder' .
                ($this->option('keep-cms') ? '' : ' serta mereset data CMS ke default Toko Grosir Mainan') .
                '. Akun user/admin & pengaturan grosir TIDAK akan dihapus. Lanjutkan?',
                false
            );
            if (! $ok) {
                $this->info('Dibatalkan.');
                return self::SUCCESS;
            }
        }

        // Preserve any cms@radiantcode.web.id hashed password before running CmsSeeder
        $cmsEditor = \App\Models\User::where('email', 'cms@radiantcode.web.id')->first();
        $savedEditorPassword = $cmsEditor?->password;

        DB::transaction(function () {
            // 1. Delete non-toy products & non-toy categories (never touches users or settings)
            Product::whereNotIn('sku', WholesaleToySeeder::PRODUCT_SKUS)->delete();
            Category::whereNotIn('slug', WholesaleToySeeder::CATEGORY_SLUGS)->delete();

            // Clean up orphaned demo order if its dummy product was deleted
            Order::where('order_number', 'ORD-DEMO-001')
                ->doesntHave('items')
                ->delete();

            // 2. Refresh CMS records cleanly unless --keep-cms
            if (! $this->option('keep-cms')) {
                Schema::disableForeignKeyConstraints();
                PageBlock::query()->delete();
                Page::query()->delete();
                MenuItem::query()->delete();
                Menu::query()->delete();
                Banner::query()->delete();
                HomepageSection::query()->delete();
                Popup::query()->delete();
                EmailTemplate::query()->delete();
                CmsSetting::query()->delete();
                Schema::enableForeignKeyConstraints();
            }
        });

        // 3. Re-seed wholesale settings (idempotent), CMS Toko Grosir Mainan, and 8 categories / 16 toys
        $this->call(WholesaleSettingsSeeder::class);

        if (! $this->option('keep-cms')) {
            $this->call(CmsSeeder::class);

            // Restore previously locked/rotated cms editor password if it existed
            if ($cmsEditor && $savedEditorPassword) {
                $cmsEditor->update(['password' => $savedEditorPassword]);
            }
        }

        $this->call(WholesaleToySeeder::class);

        CmsCache::bump();
        Artisan::call('cache:clear');

        $this->info('Selesai! Katalog & CMS Toko Grosir Mainan aktif. Akun user/admin tetap aman.');
        $this->table(
            ['Tabel', 'Jumlah'],
            [
                ['users (aman)', DB::table('users')->count()],
                ['categories', DB::table('categories')->count()],
                ['products', DB::table('products')->count()],
                ['product_price_tiers', DB::table('product_price_tiers')->count()],
                ['product_images', DB::table('product_images')->count()],
                ['banners', DB::table('banners')->count()],
                ['cms_settings', DB::table('cms_settings')->count()],
                ['menus', DB::table('menus')->count()],
            ]
        );

        return self::SUCCESS;
    }
}
