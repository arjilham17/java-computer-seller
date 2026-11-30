<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    private string $backupPath;
    private string $storePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storePath = storage_path('app/catalog.json');
        $this->backupPath = storage_path('app/catalog.json.testbak');
        if (file_exists($this->storePath)) {
            copy($this->storePath, $this->backupPath);
            @unlink($this->storePath);
        }
    }

    protected function tearDown(): void
    {
        @unlink($this->storePath);
        if (file_exists($this->backupPath)) {
            rename($this->backupPath, $this->storePath);
        }
        parent::tearDown();
    }

    public function test_landing_page_renders_brand_bootstrap_and_all_categories(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Java Computer Seller');
        $response->assertDontSee('bootstrap@5.3.3/dist/css/bootstrap.min.css', false);
        $response->assertSee('rel="icon"', false);
        $response->assertSee('/favicon.svg');
        $response->assertSee('https://maps.app.goo.gl/qmSLZJgEqVFwbqXh8');
        $response->assertSee('-7.3425692,108.1080775');
        $response->assertSee('catalog-empty-state');
        $response->assertSee('Produk Tidak Ditemukan');

        foreach (['Laptop', 'PC', 'Printer', 'Monitor', 'Aksesoris'] as $category) {
            $response->assertSee($category);
        }
    }

    public function test_catalog_config_contains_valid_variants_and_whatsapp_links(): void
    {
        $catalog = config('catalog');
        $this->assertNotEmpty($catalog['whatsapp_number']);
        $this->assertNotEmpty($catalog['products']);

        foreach ($catalog['products'] as $product) {
            $this->assertNotEmpty($product['variants'], "Product {$product['name']} must have variants");
            foreach ($product['variants'] as $variant) {
                $this->assertGreaterThan(0, $variant['promo_price']);
                $this->assertLessThanOrEqual($variant['original_price'], $variant['promo_price']);
            }
        }

        $response = $this->get('/');
        $response->assertSee('https://wa.me/' . $catalog['whatsapp_number'], false);
    }

    public function test_admin_requires_login_and_can_update_landing_content_and_products(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertStatus(200)->assertSee('Login Admin');

        $this->post('/admin/login', ['password' => 'wrong-password'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('password');

        $this->post('/admin/login', [
            'password' => env('ADMIN_PASSWORD'),
        ])->assertRedirect('/admin');

        $this->get('/admin')->assertStatus(200)->assertSee('Dashboard Admin');

        $this->post('/admin/settings', [
            'store_name' => 'Java Computer Seller Official',
            'tagline' => 'Pusat Komputer Resmi & Bergaransi',
            'whatsapp_number' => '6281122334455',
            'address' => 'Jl. Merdeka No. 10',
            'hours' => '08.00 - 21.00 WIB',
            'instagram_url' => 'https://instagram.com/javacomp.id',
            'tiktok_url' => 'https://tiktok.com/@javacomp.id',
            'facebook_url' => 'https://facebook.com/javacomp.id',
            'hero_badge' => 'PROMO SPESIAL',
            'hero_title' => 'ASUS ROG Strix G16',
            'hero_subtitle' => 'Core i7 • RTX 4060 • 16GB RAM',
            'hero_original_price' => 22999000,
            'hero_promo_price' => 20999000,
            'hero_bonus' => 'Gratis Mouse Gaming',
        ])->assertRedirect('/admin');

        $this->post('/admin/products', [
            'id' => 'monitor-samsung-24',
            'name' => 'Samsung Essential Monitor S3',
            'brand' => 'Samsung',
            'category' => 'Monitor',
            'badge' => 'Produk Baru',
            'image' => 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=800&q=80',
            'specs_text' => "Panel IPS\n100Hz Refresh Rate",
            'variants_text' => "24 Inch FHD | 1450000 | 1690000\n27 Inch FHD | 1890000 | 2150000",
        ])->assertRedirect('/admin');

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Java Computer Seller Official');
        $home->assertSee('ASUS ROG Strix G16');
        $home->assertSee('Samsung Essential Monitor S3');
        $home->assertSee('https://wa.me/6281122334455', false);
        $home->assertSee('https://instagram.com/javacomp.id');
        $home->assertSee('https://tiktok.com/@javacomp.id');
        $home->assertSee('https://facebook.com/javacomp.id');

        $this->delete('/admin/products/monitor-samsung-24')->assertRedirect('/admin');
        $this->get('/')->assertDontSee('Samsung Essential Monitor S3');
    }

    public function test_admin_can_download_excel_template_and_bulk_import_products(): void
    {
        $this->post('/admin/login', [
            'password' => env('ADMIN_PASSWORD'),
        ])->assertRedirect('/admin');

        $template = $this->get('/admin/products/template');
        $template->assertStatus(200);
        $this->assertStringContainsString('name,brand,category,badge,specs_text,variants_text', $template->getContent());

        // Import menggunakan template ringkas 6 kolom tanpa ID dan tanpa foto
        $csv = implode("\n", [
            'name,brand,category,badge,specs_text,variants_text',
            '"HP 14s Ryzen 5","HP","laptop","Promo Kampus","Layar FHD;Garansi 2 Tahun","8GB / 512GB SSD | 6299000 | 6899000;16GB / 512GB SSD | 6999000 | 7599000"',
            '"Logitech G102 Lightsync","Logitech","Aksesoris","","Sensor 8000 DPI;RGB Lightsync","Hitam | 239000;Putih | 245000 | 299000"',
        ]);

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('produk-massal.csv', $csv);
        $this->post('/admin/products/import', ['file' => $file])
            ->assertRedirect('/admin')
            ->assertSessionHasNoErrors();

        $home = $this->get('/');
        $home->assertSee('HP 14s Ryzen 5');
        $home->assertSee('Logitech G102 Lightsync');
        $home->assertSee('[FOTO MENYUSUL]');

        $adminDash = $this->get('/admin');
        $adminDash->assertSee('BELUM ADA FOTO');
        $adminDash->assertSee('Edit / +Foto');

        // Upload foto menyusul setelah import selesai
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $laterPhoto = \Illuminate\Http\UploadedFile::fake()->createWithContent('hp-14s.png', $tinyPng);
        $this->post('/admin/products', [
            'original_id' => 'laptop-hp-14s-ryzen-5',
            'id' => 'laptop-hp-14s-ryzen-5',
            'name' => 'HP 14s Ryzen 5',
            'brand' => 'HP',
            'category' => 'Laptop',
            'badge' => 'Promo Kampus',
            'photos' => [$laterPhoto],
            'specs_text' => "Layar FHD\nGaransi 2 Tahun",
            'variants_text' => "8GB / 512GB SSD | 6299000 | 6899000",
        ])->assertRedirect('/admin')->assertSessionHasNoErrors();

        $this->get('/')->assertSee('/uploads/products/laptop-hp-14s-ryzen-5-', false);
        foreach (glob(public_path('uploads/products/laptop-hp-14s-ryzen-5-*')) ?: [] as $f) {
            @unlink($f);
        }

        $badCsv = "name,brand,category,badge,specs_text,variants_text\nProduk,Brand,KategoriSalah,Badge,Spec,Varian | 1000 | 2000";
        $badFile = \Illuminate\Http\UploadedFile::fake()->createWithContent('bad.csv', $badCsv);
        $this->post('/admin/products/import', ['file' => $badFile])
            ->assertRedirect('/admin')
            ->assertSessionHasErrors('import');
    }

    public function test_admin_can_upload_multiple_product_photos(): void
    {
        $this->post('/admin/login', [
            'password' => env('ADMIN_PASSWORD'),
        ])->assertRedirect('/admin');

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $photo1 = \Illuminate\Http\UploadedFile::fake()->createWithContent('depan.png', $tinyPng);
        $photo2 = \Illuminate\Http\UploadedFile::fake()->createWithContent('samping.png', $tinyPng);

        $this->post('/admin/products', [
            'id' => 'laptop-multi-foto',
            'name' => 'Laptop Multi Foto Series',
            'brand' => 'ASUS',
            'category' => 'Laptop',
            'badge' => 'Galeri Lengkap',
            'photos' => [$photo1, $photo2],
            'specs_text' => "Layar OLED\nRAM 16GB",
            'variants_text' => "16GB / 512GB | 9500000 | 10500000",
        ])->assertRedirect('/admin')->assertSessionHasNoErrors();

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('carousel-laptop-multi-foto', false);
        $home->assertSee('/uploads/products/laptop-multi-foto-', false);

        foreach (glob(public_path('uploads/products/laptop-multi-foto-*')) ?: [] as $f) {
            @unlink($f);
        }
    }

    public function test_admin_can_change_and_remove_logo(): void
    {
        $this->post('/admin/login', ['password' => env('ADMIN_PASSWORD')]);
        $settings = [
            'store_name' => 'Java Computer Seller',
            'tagline' => 'Tagline',
            'whatsapp_number' => '6281234567890',
            'address' => 'Alamat',
            'hours' => '09.00 - 20.00',
            'hero_badge' => 'PROMO',
            'hero_title' => 'Judul',
            'hero_subtitle' => 'Sub',
            'hero_original_price' => 2000,
            'hero_promo_price' => 1000,
            'hero_bonus' => 'Bonus',
        ];
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->post('/admin/settings', $settings + [
            'logo' => \Illuminate\Http\UploadedFile::fake()->createWithContent('logo.png', $png),
        ])->assertRedirect('/admin')->assertSessionHasNoErrors();
        $this->get('/')->assertSee('/uploads/logo/logo-', false)->assertDontSee('>JC<', false);

        $this->post('/admin/settings', $settings + ['remove_logo' => '1'])->assertRedirect('/admin');
        $this->get('/')->assertDontSee('/uploads/logo/', false)->assertSee('>JC<', false);

        $this->post('/admin/settings', $settings + [
            'logo' => \Illuminate\Http\UploadedFile::fake()->createWithContent('logo.svg', '<svg onload="alert(1)"/>'),
        ])->assertSessionHasErrors('logo');

        foreach (glob(public_path('uploads/logo/logo-*')) ?: [] as $f) {
            @unlink($f);
        }
    }

    public function test_admin_can_update_about_us_and_contact_content(): void
    {
        $this->post('/admin/login', ['password' => env('ADMIN_PASSWORD')]);
        $settings = [
            'store_name' => 'Java Computer Seller',
            'tagline' => 'Tagline Toko Komputer',
            'whatsapp_number' => '6281234567890',
            'address' => 'Jl. Kaliurang KM 5 No. 12, Sleman',
            'hours' => '09.00 - 21.00 WIB',
            'hero_badge' => 'PROMO SPECIAL',
            'hero_title' => 'PC Gaming Monster',
            'hero_subtitle' => 'RTX 4080 • Core i9',
            'hero_original_price' => 35000000,
            'hero_promo_price' => 32000000,
            'hero_bonus' => 'Bonus Keyboard Mechanical',
            'hero_badges_text' => "Garansi Tukar 14 Hari | Unit diganti baru jika ada kendala pabrik | workspace_premium\nRakitan Rapi | Manajemen kabel presisi dan airflow optimal | build\nKirim Instan | Siap kirim kurir toko atau packing kayu | rocket_launch",
            'about_title' => 'KEUNGGULAN UTAMA WORKSHOP KAMI',
            'about_subtitle' => 'Layanan rakit PC spesialis gaming & workstation.',
            'about_features_text' => "Komponen 100% Asli | Bergaransi distributor resmi dan ada nota fisik | verified_user\nTeknisi Berpengalaman | Siap bantu uji performa dan instalasi sistem",
            'contact_title' => 'KUNJUNGI SHOWROOM KAMI',
            'contact_subtitle' => 'Silakan datang langsung untuk konsultasi hardware dan benchmark.',
            'map_image' => 'https://example.com/custom-map.png',
            'map_link' => 'https://maps.app.goo.gl/custom-location',
            'faq_text' => "Apakah bisa rakit langsung di tempat? | Ya, teknisi kami dapat merakit di depan Anda langsung.\nApakah ada garansi toko? | Ya, ada garansi tukar baru 7 hari pertama.",
            'trust_stats_text' => "{ready_count} Unit Ready | Stok Aktual Toko\nGaransi 14 Hari | Tukar Unit Baru",
        ];

        $this->post('/admin/settings', $settings)
            ->assertRedirect('/admin')
            ->assertSessionHasNoErrors();

        $this->get('/admin')
            ->assertSee('id="f-trust-stats"', false)
            ->assertSee('id="f-hero-badges"', false)
            ->assertSee('data-icon="workspace_premium"', false)
            ->assertSee('data-icon="rocket_launch"', false);

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Garansi Tukar 14 Hari');
        $home->assertSee('Unit diganti baru jika ada kendala pabrik');
        $home->assertSee('Rakitan Rapi');
        $home->assertSee('Kirim Instan');
        $home->assertSee('workspace_premium', false);
        $home->assertSee('rocket_launch', false);
        $home->assertSee('6 Unit Ready');
        $home->assertSee('Stok Aktual Toko');
        $home->assertSee('Garansi 14 Hari');
        $home->assertSee('Tukar Unit Baru');
        $home->assertSee('KEUNGGULAN UTAMA WORKSHOP KAMI');
        $home->assertSee('Layanan rakit PC spesialis gaming & workstation.');
        $home->assertSee('Komponen 100% Asli');
        $home->assertSee('Bergaransi distributor resmi dan ada nota fisik');
        $home->assertSee('Teknisi Berpengalaman');
        $home->assertSee('KUNJUNGI SHOWROOM KAMI');
        $home->assertSee('Silakan datang langsung untuk konsultasi hardware dan benchmark.');
        $home->assertSee('Jl. Kaliurang KM 5 No. 12, Sleman');
        $home->assertSee('https://example.com/custom-map.png');
        $home->assertSee('https://maps.app.goo.gl/custom-location');
        $home->assertSee('Apakah bisa rakit langsung di tempat?');
        $home->assertSee('Ya, teknisi kami dapat merakit di depan Anda langsung.');
    }

    public function test_admin_can_toggle_product_sold_out(): void
    {
        $this->post('/admin/products/laptop-lenovo-ideapad/toggle-sold')
            ->assertRedirect('/admin/login');

        $this->post('/admin/login', ['password' => env('ADMIN_PASSWORD')]);

        $this->post('/admin/products/laptop-lenovo-ideapad/toggle-sold')
            ->assertRedirect('/admin')
            ->assertSessionHas('status');

        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('SOLD OUT');
        $home->assertSee('Sold Out (Tanya Restock)');

        $renderedProducts = $home->viewData('catalog')['products'];
        $this->assertTrue((bool) $renderedProducts[count($renderedProducts) - 1]['is_sold_out']);
        $this->assertSame('laptop-lenovo-ideapad', $renderedProducts[count($renderedProducts) - 1]['id']);

        $this->post('/admin/products/laptop-lenovo-ideapad/toggle-sold')
            ->assertRedirect('/admin');

        $homeAgain = $this->get('/');
        $homeAgain->assertStatus(200);
        $homeAgain->assertSee('UNIT READY STOCK');
    }

    public function test_admin_can_download_backup_json(): void
    {
        $this->get('/admin/backup')->assertRedirect('/admin/login');

        $this->post('/admin/login', ['password' => env('ADMIN_PASSWORD')]);

        $response = $this->get('/admin/backup');
        $response->assertStatus(200);
        $this->assertStringContainsString('application/json', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('catalog-backup-', (string) $response->headers->get('content-disposition'));

        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
        $this->assertArrayHasKey('store_name', $data);
        $this->assertArrayHasKey('products', $data);
    }

    public function test_admin_deleting_product_and_changing_logo_cleans_orphaned_files(): void
    {
        $this->post('/admin/login', ['password' => env('ADMIN_PASSWORD')]);

        // Test orphaned product image deletion
        $testUploadDir = public_path('uploads/products');
        @mkdir($testUploadDir, 0775, true);
        $testImageName = 'test-orphan-' . uniqid() . '.jpg';
        $testImagePath = $testUploadDir . '/' . $testImageName;
        file_put_contents($testImagePath, 'fake-image-bytes');
        $this->assertFileExists($testImagePath);

        // Save a test product referencing this uploaded image
        $this->post('/admin/products', [
            'id' => 'test-orphan-product',
            'name' => 'Produk Orphan Test',
            'brand' => 'TestBrand',
            'category' => 'Aksesoris',
            'badge' => 'Test',
            'image' => '/uploads/products/' . $testImageName,
            'specs_text' => 'Spec A;Spec B',
            'variants_text' => 'Varian 1 | 50000 | 60000',
        ])->assertRedirect('/admin');

        // Delete the product
        $this->delete('/admin/products/test-orphan-product')->assertRedirect('/admin');
        $this->assertFileDoesNotExist($testImagePath);

        // Test orphaned logo deletion when removed
        $logoDir = public_path('uploads/logo');
        @mkdir($logoDir, 0775, true);
        $testLogoName = 'logo-orphan-' . uniqid() . '.png';
        $testLogoPath = $logoDir . '/' . $testLogoName;
        file_put_contents($testLogoPath, 'fake-logo-bytes');
        $this->assertFileExists($testLogoPath);

        // Force set catalog logo to this test file
        $catalogPath = storage_path('app/catalog.json');
        $catalog = json_decode(file_get_contents($catalogPath), true);
        $catalog['logo'] = '/uploads/logo/' . $testLogoName;
        file_put_contents($catalogPath, json_encode($catalog));

        // Remove logo via admin settings
        $settingsData = [
            'store_name' => $catalog['store_name'],
            'tagline' => $catalog['tagline'],
            'whatsapp_number' => $catalog['whatsapp_number'],
            'address' => $catalog['address'],
            'hours' => $catalog['hours'],
            'hero_badge' => 'PROMO SPESIAL',
            'hero_title' => 'ASUS ROG Strix G16',
            'hero_subtitle' => 'Core i7 • RTX 4060 • 16GB RAM',
            'hero_original_price' => 22999000,
            'hero_promo_price' => 20999000,
            'hero_bonus' => 'Gratis Mouse Gaming',
            'remove_logo' => 1,
        ];
        $this->post('/admin/settings', $settingsData)->assertRedirect('/admin');
        $this->assertFileDoesNotExist($testLogoPath);
    }

    public function test_admin_can_upload_photo_exceeding_4mb_and_dashboard_has_compression_script(): void
    {
        $this->post('/admin/login', [
            'password' => env('ADMIN_PASSWORD'),
        ])->assertRedirect('/admin');

        $admin = $this->get('/admin');
        $admin->assertSee('compressImageIfNeeded');
        $admin->assertSee('Foto &gt; 4096 KB (4 MB) otomatis dikompres', false);

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $largePhoto = \Illuminate\Http\UploadedFile::fake()->createWithContent('foto-5mb.png', $tinyPng . str_repeat('0', 5000000));

        $this->post('/admin/products', [
            'id' => 'laptop-foto-besar',
            'name' => 'Laptop Foto Besar',
            'brand' => 'Lenovo',
            'category' => 'Laptop',
            'badge' => 'High Res',
            'photos' => [$largePhoto],
            'specs_text' => "Layar 4K\nRAM 32GB",
            'variants_text' => "32GB / 1TB | 15000000 | 16500000",
        ])->assertRedirect('/admin')->assertSessionHasNoErrors();

        $this->get('/')->assertSee('/uploads/products/laptop-foto-besar-', false);

        foreach (glob(public_path('uploads/products/laptop-foto-besar-*')) ?: [] as $f) {
            @unlink($f);
        }
    }

    public function test_audit_fixes_merging_photos_renaming_slug_clearing_faqs_and_import_validation(): void
    {
        $this->withSession(['admin_authenticated' => true]);

        // 1. Settings: clear FAQs and Features
        $this->post('/admin/settings', [
            'store_name' => 'Java Computer Test',
            'tagline' => 'Tagline',
            'whatsapp_number' => '6281111111111',
            'address' => 'Tasikmalaya',
            'hours' => '09.00 - 20.00',
            'hero_badge' => 'Badge',
            'hero_title' => 'Title',
            'hero_subtitle' => 'Subtitle',
            'hero_original_price' => 1000000,
            'hero_promo_price' => 900000,
            'hero_bonus' => 'Bonus',
            'instagram_url' => '',
            'tiktok_url' => '',
            'facebook_url' => '',
            'about_features_text' => '',
            'faq_text' => '',
        ])->assertRedirect('/admin')->assertSessionHasNoErrors();

        $catalog = json_decode(file_get_contents(storage_path('app/catalog.json')), true);
        $this->assertSame([], $catalog['faqs']);
        $this->assertSame([], $catalog['about_features']);

        // 2. Product: merge existing URL with new uploaded photo
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent('new-photo.png', $tinyPng);
        $existingUrl = 'https://images.unsplash.com/photo-test-merged';

        $this->post('/admin/products', [
            'id' => 'laptop-merge-test',
            'name' => 'Laptop Merge Test',
            'brand' => 'Lenovo',
            'category' => 'Laptop',
            'badge' => 'Promo',
            'image' => $existingUrl,
            'photos' => [$upload],
            'specs_text' => 'Specs',
            'variants_text' => 'Standard | 5000000 | 6000000',
        ])->assertRedirect('/admin')->assertSessionHasNoErrors();

        $catalog = json_decode(file_get_contents(storage_path('app/catalog.json')), true);
        $saved = collect($catalog['products'])->firstWhere('id', 'laptop-merge-test');
        $this->assertNotNull($saved);
        $this->assertCount(2, $saved['images']);
        $this->assertContains($existingUrl, $saved['images']);

        // 3. Product: rename slug via original_id avoids duplicate
        $this->post('/admin/products', [
            'original_id' => 'laptop-merge-test',
            'id' => 'laptop-renamed-slug',
            'name' => 'Laptop Renamed Slug',
            'brand' => 'Lenovo',
            'category' => 'Laptop',
            'badge' => 'Promo',
            'image' => $existingUrl,
            'specs_text' => 'Specs',
            'variants_text' => 'Standard | 5000000 | 6000000',
        ])->assertRedirect('/admin')->assertSessionHasNoErrors();

        $catalog = json_decode(file_get_contents(storage_path('app/catalog.json')), true);
        $this->assertNull(collect($catalog['products'])->firstWhere('id', 'laptop-merge-test'));
        $this->assertNotNull(collect($catalog['products'])->firstWhere('id', 'laptop-renamed-slug'));

        // 4. Bulk import: reject invalid mime type
        $invalidFile = \Illuminate\Http\UploadedFile::fake()->create('malicious.php', 100, 'application/x-php');
        $this->post('/admin/products/import', [
            'file' => $invalidFile,
        ])->assertSessionHasErrors(['file']);

        // Cleanup test images
        foreach (glob(public_path('uploads/products/laptop-merge-test-*')) ?: [] as $f) {
            @unlink($f);
        }
    }

    public function test_admin_dashboard_includes_story_card_generator_and_product_anchors(): void
    {
        $landing = $this->get('/');
        $landing->assertStatus(200);
        $landing->assertSee('id="produk-laptop-lenovo-ideapad"', false);
        $landing->assertSee('scroll-mt-24', false);

        $this->withSession(['admin_authenticated' => true]);
        $admin = $this->get('/admin');
        $admin->assertStatus(200);
        $admin->assertSee('story-btn', false);
        $admin->assertSee('id="storyModal"', false);
        $admin->assertSee('id="story-canvas"', false);
        $admin->assertSee('id="story-theme-select"', false);
        $admin->assertSee('id="story-variant-select"', false);
        $admin->assertSee('id="story-photo-select"', false);
        $admin->assertSee('id="btn-download-story"', false);
        $admin->assertSee('id="btn-copy-caption"', false);
        $admin->assertSee('STORE_LOGO', false);
        $admin->assertSee('STORY_THEMES', false);
        $admin->assertSee('Generator Story Card Produk');

        foreach (['default', 'ramadhan', 'idul_fitri', 'tahun_baru', 'kemerdekaan', 'back_to_school', 'pemilu'] as $themeKey) {
            $admin->assertSee('value="' . $themeKey . '"', false);
            $admin->assertSee('/images/story-themes/' . $themeKey . '/bg.png', false);
            $admin->assertSee('/images/story-themes/' . $themeKey . '/overlay.png', false);
            $this->assertFileExists(public_path('images/story-themes/' . $themeKey . '/bg.png'));
            $this->assertFileExists(public_path('images/story-themes/' . $themeKey . '/overlay.png'));
        }
        $admin->assertSee('bgAsset', false);
        $admin->assertSee('overlayAsset', false);
        $admin->assertSee('STORY_DEFAULT_LAYOUT', false);
        $admin->assertSee('document.fonts.ready', false);
        $admin->assertSee('Chat & Order WhatsApp: ${STORE_WA}', false);
        $admin->assertSee('captionHook', false);
        $admin->assertSee('id="settingsTabs"', false);
        $admin->assertSee('id="admin-table-search"', false);
        $admin->assertSee('id="admin-table-cat"', false);
        $admin->assertSee('id="admin-table-status"', false);
        $admin->assertSee('id="edit-mode-banner"', false);
        $admin->assertSee('updateAutoSlug', false);
        $admin->assertSee('pw-toggle-btn', false);

        $loginPage = $this->get('/admin/login');
        $loginPage->assertStatus(200);
        $loginPage->assertSee('id="toggle-login-password"', false);
    }

    public function test_admin_can_change_password_and_plaintext_password_is_not_stored(): void
    {
        $currentPass = (string) env('ADMIN_PASSWORD');

        // 1. Must be logged in
        $this->post('/admin/password', [
            'current_password' => $currentPass,
            'new_password' => 'new-secure-pass-123',
            'new_password_confirmation' => 'new-secure-pass-123',
        ])->assertRedirect('/admin/login');

        $this->post('/admin/login', ['password' => $currentPass])->assertRedirect('/admin');

        // 2. Reject wrong current password
        $this->post('/admin/password', [
            'current_password' => 'wrong-pass',
            'new_password' => 'new-secure-pass-123',
            'new_password_confirmation' => 'new-secure-pass-123',
        ])->assertRedirect('/admin')->assertSessionHasErrors('current_password');

        // 3. Reject mismatch confirmation
        $this->from('/admin')->post('/admin/password', [
            'current_password' => $currentPass,
            'new_password' => 'new-secure-pass-123',
            'new_password_confirmation' => 'different-pass',
        ])->assertRedirect('/admin')->assertSessionHasErrors('new_password');

        // 4. Reject short password (<8 chars)
        $this->from('/admin')->post('/admin/password', [
            'current_password' => $currentPass,
            'new_password' => 'short',
            'new_password_confirmation' => 'short',
        ])->assertRedirect('/admin')->assertSessionHasErrors('new_password');

        // 5. Successful password change
        $this->post('/admin/password', [
            'current_password' => $currentPass,
            'new_password' => 'new-secure-pass-123',
            'new_password_confirmation' => 'new-secure-pass-123',
        ])->assertRedirect('/admin')->assertSessionHas('status');

        // 6. Verify catalog.json has hash and no plaintext password
        $catalogData = json_decode(file_get_contents(storage_path('app/catalog.json')), true);
        $this->assertArrayNotHasKey('admin_password', $catalogData);
        $this->assertArrayHasKey('admin_password_hash', $catalogData);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('new-secure-pass-123', $catalogData['admin_password_hash']));

        // 7. Verify backup download censors passwords
        $backup = $this->get('/admin/backup');
        $backupData = json_decode($backup->getContent(), true);
        $this->assertArrayNotHasKey('admin_password', $backupData);
        $this->assertArrayNotHasKey('admin_password_hash', $backupData);

        // 8. Logout and verify old password is rejected while new password works
        $this->post('/admin/logout')->assertRedirect('/admin/login');

        $this->post('/admin/login', ['password' => $currentPass])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('password');

        $this->post('/admin/login', ['password' => 'new-secure-pass-123'])
            ->assertRedirect('/admin');
    }

    public function test_landing_page_ui_ux_improvements_and_guardrails(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $html = $response->getContent();

        // Balanced <section> tags & zero em dashes or fabricated claims
        $this->assertSame(substr_count($html, '<section'), substr_count($html, '</section>'));
        $this->assertStringNotContainsString("\u{2014}", $html);
        $response->assertDontSee('3.800+');
        $response->assertDontSee('4.9 / 5.0');
        $response->assertDontSee('Rian Pratama');
        $response->assertDontSee('Hemat Rp 0');

        // Navigation, accessibility, UX controls & Open Graph metadata
        $response->assertSee('Lewati ke Katalog Produk');
        $response->assertSee('id="mobile-menu-btn"', false);
        $response->assertSee('id="mobile-nav-drawer"', false);
        $response->assertSee('brutal-marquee', false);
        $response->assertSee('animation: marquee 28s linear infinite;', false);
        $response->assertDontSee('animation: none !important;', false);
        $response->assertDontSee('id="marquee-toggle"', false);
        $response->assertSee('id="catalog-sort"', false);
        $response->assertSee('id="catalog-ready-only"', false);
        $response->assertSee('id="catalog-search-clear"', false);
        $response->assertSee('id="catalog-reset-btn"', false);
        $response->assertSee('id="catalog-result-count"', false);
        $response->assertSee('id="product-lightbox"', false);
        $response->assertSee('copy-link-btn', false);
        $response->assertSee('fetchpriority="high"', false);
        $response->assertSee('property="og:title"', false);
        $response->assertSee('Lihat Ulasan Asli di Google Maps');

        // Edge case: equal original/promo price & sold-out product omits qty input, empty FAQ/about renders gracefully
        $this->withSession(['admin_authenticated' => true]);
        $this->post('/admin/settings', [
            'store_name' => 'Java Test Store',
            'tagline' => 'Tagline Toko',
            'whatsapp_number' => '6281234567890',
            'address' => 'Jl. Test',
            'hours' => '09.00 - 17.00',
            'hero_badge' => 'FLASH',
            'hero_title' => 'Hero Tanpa Diskon',
            'hero_subtitle' => 'Spec 1',
            'hero_original_price' => 5000000,
            'hero_promo_price' => 5000000,
            'hero_bonus' => 'Bonus Unit',
            'about_features_text' => '',
            'faq_text' => '',
            'trust_stats_text' => '',
            'map_image' => '',
            'instagram_url' => '',
            'tiktok_url' => '',
            'facebook_url' => '',
        ])->assertRedirect('/admin')->assertSessionHasNoErrors();

        foreach (config('catalog.products') as $p) {
            $this->delete('/admin/products/' . $p['id']);
        }

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $soldPhoto = \Illuminate\Http\UploadedFile::fake()->createWithContent('sold.png', $tinyPng);

        $this->post('/admin/products', [
            'id' => 'pc-tanpa-diskon-sold',
            'name' => 'PC Tanpa Diskon Sold Out',
            'brand' => 'Custom',
            'category' => 'PC',
            'badge' => 'Custom',
            'photos' => [$soldPhoto],
            'specs_text' => 'Spec A',
            'variants_text' => 'Unit | 4000000 | 4000000',
            'is_sold_out' => '1',
        ])->assertRedirect('/admin')->assertSessionHasNoErrors();

        $edge = $this->get('/');
        $edge->assertStatus(200);
        $edge->assertDontSee('class="qty-input', false);
        $edge->assertDontSee('HEMAT RP 0');
        $edge->assertDontSee('Hemat Rp 0');
        $edge->assertDontSee('Ready Stock Katalog');
        $edge->assertSee('Belum ada daftar pertanyaan ditambahkan');

        foreach (glob(public_path('uploads/products/pc-tanpa-diskon-sold-*')) ?: [] as $f) {
            @unlink($f);
        }
    }

    public function test_admin_dashboard_includes_client_side_video_framer_without_server_upload_route(): void
    {
        $this->withSession(['admin_authenticated' => true]);
        $admin = $this->get('/admin');
        $admin->assertStatus(200);
        $admin->assertSee('id="btn-open-video-framer"', false);
        $admin->assertSee('id="videoFrameModal"', false);
        $admin->assertSee('id="vf-canvas"', false);
        $admin->assertSee('id="vf-video-input"', false);
        $admin->assertSee('id="vf-style-select"', false);
        $admin->assertSee('id="vf-theme-select"', false);
        $admin->assertSee('id="vf-aspect-select"', false);
        $admin->assertSee('id="vf-thumb-mode"', false);
        $admin->assertSee('id="vf-thumb-duration"', false);
        $admin->assertSee('id="vf-thumb-time-range"', false);
        $admin->assertSee('id="vf-thumb-image-input"', false);
        $admin->assertSee('id="vf-download-thumb-btn"', false);
        $admin->assertSee('id="vf-render-btn"', false);
        $admin->assertSee('window.ADMIN_VIDEO_FRAMER_CONFIG', false);
        $admin->assertSee('mp4-muxer@5.2.2/build/mp4-muxer.js', false);
        $admin->assertSee('/js/admin-video-framer.js', false);
        $this->assertFileExists(public_path('js/admin-video-framer.js'));
        $vfJs = file_get_contents(public_path('js/admin-video-framer.js'));
        $this->assertStringContainsString('Mp4Muxer', (string) $vfJs);
        $this->assertStringContainsString('fastStart', (string) $vfJs);
        $this->assertStringContainsString('VideoEncoder', (string) $vfJs);
        $this->assertStringContainsString('resolveThumbnailSource', (string) $vfJs);

        // Verify zero server-side video upload endpoints exist
        $routes = collect(\Illuminate\Support\Facades\Route::getRoutes())->map(fn ($r) => $r->uri())->all();
        foreach ($routes as $uri) {
            $this->assertStringNotContainsString('video', strtolower((string) $uri));
        }
    }

    public function test_clicking_product_card_links_to_working_product_detail_page(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('/produk/laptop-lenovo-ideapad', false);
        $home->assertSee('product-detail-link', false);

        $detail = $this->get('/produk/laptop-lenovo-ideapad');
        $detail->assertStatus(200);
        $detail->assertSee('Lenovo IdeaPad Slim 3 14"');
        $detail->assertSee('Core i3-1215U / 8GB / 256GB SSD');
        $detail->assertSee('Core i5-1235U / 16GB / 512GB SSD');
        $detail->assertSee('Pesan Sekarang via WhatsApp');
        $detail->assertSee('Kembali ke Katalog');
        $detail->assertSee('Perangkat Lainnya untuk Dibandingkan');
        $this->assertStringNotContainsString("\u{2014}", $detail->getContent());

        // Non-existent product returns custom branded 404 recovery page
        $notFound = $this->get('/produk/produk-tidak-ditemukan-404');
        $notFound->assertStatus(404);
        $notFound->assertSee('Halaman atau Produk Tidak Ditemukan');
        $notFound->assertSee('Lihat Katalog Ready Stock');
        $notFound->assertSee('Tanya Stok ke Admin WhatsApp');
        $this->assertStringNotContainsString("\u{2014}", $notFound->getContent());

        // Variant & quantity query params (?v=2&qty=3) pre-select option & sticky mobile bar on detail page
        $detailWithParams = $this->get('/produk/laptop-lenovo-ideapad?v=2&qty=3');
        $detailWithParams->assertStatus(200);
        $detailWithParams->assertSee('id="mobile-sticky-order-bar"', false);
        $detailWithParams->assertSee('id="detail-mobile-menu-btn"', false);
        $detailWithParams->assertSee('Varian: Core i5-1235U / 16GB / 512GB SSD');
        $detailWithParams->assertSee('Total Estimasi (3 unit): Rp 23.997.000');

        // Landing copy-link & Admin Story caption point to /produk/{id}, plus Admin Variant Builder & individual photo deletion
        $home->assertSee('Lihat Detail &amp; Spek', false);
        $home->assertSee('${window.location.origin}/produk/${productId}', false);

        // Sold-out product detail renders sold-out restock state without quantity input
        $this->withSession(['admin_authenticated' => true]);
        $adminPage = $this->get('/admin');
        $adminPage->assertStatus(200);
        $adminPage->assertSee('id="variant-builder"', false);
        $adminPage->assertSee('id="btn-add-variant-row"', false);
        $adminPage->assertSee('${BASE_ORIGIN}/produk/${currentStoryProduct.id}', false);
        $adminPage->assertSee('/produk/laptop-lenovo-ideapad', false);
        $this->assertStringNotContainsString("\u{2014}", $adminPage->getContent());

        // Individual existing photo removal via images_modified=1 deletes removed local photo
        $testPhotoDir = public_path('uploads/products');
        @mkdir($testPhotoDir, 0775, true);
        $p1 = 'test-rm-1-' . uniqid() . '.jpg';
        $p2 = 'test-rm-2-' . uniqid() . '.jpg';
        file_put_contents($testPhotoDir . '/' . $p1, 'img1');
        file_put_contents($testPhotoDir . '/' . $p2, 'img2');

        $this->post('/admin/products', [
            'id' => 'test-photo-rm',
            'name' => 'Produk Hapus Foto Satuan',
            'brand' => 'Lenovo',
            'category' => 'Laptop',
            'badge' => 'Promo',
            'image' => '/uploads/products/' . $p1 . '; /uploads/products/' . $p2,
            'specs_text' => 'Spec 1',
            'variants_text' => 'Varian 1 | 5000000 | 5500000',
        ])->assertRedirect('/admin');

        $this->post('/admin/products', [
            'original_id' => 'test-photo-rm',
            'id' => 'test-photo-rm',
            'name' => 'Produk Hapus Foto Satuan',
            'brand' => 'Lenovo',
            'category' => 'Laptop',
            'badge' => 'Promo',
            'image' => '/uploads/products/' . $p2,
            'images_modified' => '1',
            'specs_text' => 'Spec 1',
            'variants_text' => 'Varian 1 | 5000000 | 5500000',
        ])->assertRedirect('/admin');

        $this->assertFileDoesNotExist($testPhotoDir . '/' . $p1);
        $this->assertFileExists($testPhotoDir . '/' . $p2);
        $this->delete('/admin/products/test-photo-rm')->assertRedirect('/admin');
        $this->assertFileDoesNotExist($testPhotoDir . '/' . $p2);

        $this->post('/admin/products/laptop-lenovo-ideapad/toggle-sold')->assertRedirect('/admin');

        $soldDetail = $this->get('/produk/laptop-lenovo-ideapad');
        $soldDetail->assertStatus(200);
        $soldDetail->assertSee('STOK HABIS (SOLD OUT)');
        $soldDetail->assertSee('Sold Out (Tanya Jadwal Restock via WA)');
        $soldDetail->assertDontSee('id="detail-qty-input"', false);
    }
}
