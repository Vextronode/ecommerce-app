<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PlatformSetting;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class StagingBugRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function inertiaHeaders(): array
    {
        return [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
            'X-Requested-With' => 'XMLHttpRequest',
        ];
    }

    public function test_inertia_navigation_updates_previous_url_and_fetch_does_not_pollute_back_redirect(): void
    {
        $buyer = User::factory()->create(['role' => 'user']);
        $merchant = User::factory()->create(['role' => 'pedagang']);
        $store = Store::create([
            'user_id' => $merchant->id,
            'name' => 'Toko Test',
            'slug' => 'toko-test-'.Str::random(5),
        ]);
        $store->forceFill(['sid_status' => 'verified'])->save();

        // 1. Simulasi buka halaman profil via Inertia GET (tanpa Referer, seperti di proxy no-referrer)
        $this->actingAs($buyer)
            ->get('/profile', $this->inertiaHeaders())
            ->assertOk();

        // 2. Simulasi background fetch calculate-fee dengan X-Requested-With: XMLHttpRequest
        $this->actingAs($buyer)
            ->get('/checkout/calculate-fee?delivery_method=local_delivery', [
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->assertOk();

        // 3. Submit tambah alamat TANPA header Referer -> harus kembali ke /profile, BUKAN /checkout/calculate-fee atau /
        $response = $this->actingAs($buyer)
            ->post('/profile/address', [
                'recipient_name' => 'Budi Santoso',
                'phone' => '81234567890',
                'full_address' => 'Jl. Pantai Barat No. 10, Pangandaran',
                'label' => 'Rumah',
                'is_primary' => true,
                'latitude' => -7.6876,
                'longitude' => 108.6506,
            ], $this->inertiaHeaders());

        $response->assertRedirect(url('/profile'));
    }

    public function test_destroy_address_is_idempotent_and_does_not_404_on_double_delete(): void
    {
        $buyer = User::factory()->create(['role' => 'user']);
        $address = $buyer->addresses()->create([
            'recipient_name' => 'Siti',
            'phone' => '081234567890',
            'full_address' => 'Cibenda',
            'label' => 'Rumah',
            'is_primary' => false,
            'latitude' => -7.6876,
            'longitude' => 108.6506,
        ]);

        // Hapus pertama
        $this->actingAs($buyer)
            ->from('/profile')
            ->delete("/profile/address/{$address->id}")
            ->assertRedirect('/profile');

        $this->assertDatabaseMissing($address->getTable(), ['id' => $address->id]);

        // Hapus kedua (double-tap) -> tidak boleh 404
        $this->actingAs($buyer)
            ->from('/profile')
            ->delete("/profile/address/{$address->id}")
            ->assertRedirect('/profile');
    }

    public function test_product_review_with_emoji_and_exclamation_returns_redirect_to_rating_page_not_json(): void
    {
        $buyer = User::factory()->create(['role' => 'user']);
        $merchant = User::factory()->create(['role' => 'pedagang']);
        $store = Store::create([
            'user_id' => $merchant->id,
            'name' => 'Toko Review',
            'slug' => 'toko-review-'.Str::random(5),
        ]);
        $category = Category::create(['name' => 'Ikan', 'slug' => 'ikan-'.Str::random(4)]);
        $product = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Ikan Segar',
            'slug' => 'ikan-segar-'.Str::random(4),
            'price' => 25000,
            'stock' => 10,
            'is_active' => true,
        ]);
        $order = Order::create([
            'store_id' => $store->id,
            'user_id' => $buyer->id,
            'invoice_number' => 'ORD-REV-'.Str::random(6),
            'customer_name' => $buyer->name,
            'customer_phone' => '081234567890',
            'shipping_address' => 'Cibenda',
            'delivery_method' => 'local_delivery',
            'subtotal' => 25000,
            'shipping_cost' => 0,
            'total_amount' => 25000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'shipping_status' => 'delivered',
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'price' => 25000,
        ]);

        // Simulasi buka halaman rating via Inertia GET (tanpa Referer)
        $this->actingAs($buyer)
            ->get("/history/rating/{$orderItem->id}", $this->inertiaHeaders())
            ->assertOk();

        // Submit ulasan dengan emotikon & tanda seru (tanpa Referer)
        $response = $this->actingAs($buyer)
            ->post("/history/rating/{$orderItem->id}", [
                'rating' => 5,
                'comment' => 'Mantap banget ikannya segar!! 😍🐟',
                'is_anonymous' => false,
            ], $this->inertiaHeaders());

        $response->assertRedirect(route('history.index', ['status' => 'rating']));
    }

    public function test_merchant_password_update_failure_redirects_back_to_settings_without_405(): void
    {
        $merchant = User::factory()->create([
            'role' => 'pedagang',
            'password' => Hash::make('PasswordLama123!'),
            'is_password_changed' => true,
        ]);
        $store = Store::create([
            'user_id' => $merchant->id,
            'name' => 'Toko Sandi',
            'slug' => 'toko-sandi-'.Str::random(5),
        ]);
        $store->forceFill(['sid_status' => 'verified'])->save();

        // Simulasi buka /pedagang/settings via Inertia GET tanpa Referer
        $this->actingAs($merchant)
            ->get('/pedagang/settings', $this->inertiaHeaders())
            ->assertOk();

        // Kirim password asal (salah) TANPA Referer -> harus kembali ke /pedagang/settings, bukan 405
        $this->actingAs($merchant)
            ->put('/password', [
                'current_password' => 'salah',
                'password' => 'baru',
                'password_confirmation' => 'tidakcocok',
            ], $this->inertiaHeaders())
            ->assertRedirect(url('/pedagang/settings'));
    }

    public function test_merchant_can_successfully_change_password_from_settings_without_referer(): void
    {
        $merchant = User::factory()->create([
            'role' => 'pedagang',
            'password' => Hash::make('PasswordLama123!'),
            'is_password_changed' => true,
        ]);
        $store = Store::create([
            'user_id' => $merchant->id,
            'name' => 'Toko Ganti Sandi',
            'slug' => 'toko-ganti-sandi-'.Str::random(5),
        ]);
        $store->forceFill(['sid_status' => 'verified'])->save();

        $this->actingAs($merchant)
            ->get('/pedagang/settings', $this->inertiaHeaders())
            ->assertOk();

        $response = $this->actingAs($merchant)
            ->put('/password', [
                'current_password' => 'PasswordLama123!',
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ], $this->inertiaHeaders());

        $response->assertRedirect(url('/pedagang/settings'));
        $response->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('PasswordBaru123!', $merchant->fresh()->password));
    }

    public function test_admin_settings_update_succeeds_even_when_reverb_broadcast_fails(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        PlatformSetting::set('enable_tax', '0');
        PlatformSetting::set('tax_percentage', '0');

        // Paksa broadcaster reverb dengan host tidak terjangkau agar broadcast() melempar error
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 59999,
        ]);

        $adminPrefix = config('admin.prefix', 'cibenda-portal');

        $response = $this->actingAs($admin)
            ->from("/{$adminPrefix}/pengaturan")
            ->put("/{$adminPrefix}/pengaturan", [
                'settings' => [
                    ['key' => 'enable_tax', 'value' => true],
                    ['key' => 'tax_percentage', 'value' => 11],
                ],
            ]);

        $response->assertRedirect("/{$adminPrefix}/pengaturan");
        $response->assertSessionHas('success');
        $this->assertEquals('1', PlatformSetting::where('key', 'enable_tax')->value('value'));
        $this->assertEquals('11', PlatformSetting::where('key', 'tax_percentage')->value('value'));
    }

    public function test_http_405_renders_custom_inertia_error_page_instead_of_raw_symfony_html(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->get('/password');

        $response->assertStatus(405);
        $response->assertInertia(fn ($page) => $page
            ->component('Error')
            ->where('status', 405)
        );
    }

    public function test_chat_notification_redirect_goes_to_dashboard_with_open_chat_instead_of_500(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get('/chat?room=42')
            ->assertRedirect(route('dashboard', ['open_chat' => '42']));

        $this->actingAs($user)
            ->get('/chat')
            ->assertRedirect(route('dashboard', ['open_chat' => '1']));
    }

    public function test_merchant_can_update_bank_account_without_referer_and_without_405(): void
    {
        $merchant = User::factory()->create([
            'role' => 'pedagang',
            'password' => Hash::make('Password123!'),
            'is_password_changed' => true,
        ]);
        $store = Store::create([
            'user_id' => $merchant->id,
            'name' => 'Toko Bank Test',
            'slug' => 'toko-bank-test-'.Str::random(5),
        ]);
        $store->forceFill(['sid_status' => 'verified'])->save();

        $this->actingAs($merchant)
            ->get('/pedagang/withdrawals', $this->inertiaHeaders())
            ->assertOk();

        $response = $this->actingAs($merchant)
            ->post('/pedagang/withdrawals/bank', [
                'bank_name' => 'bca',
                'bank_account_number' => '1234567890',
                'bank_account_holder' => 'Budi Santoso',
                'password' => 'Password123!',
            ], $this->inertiaHeaders());

        $response->assertRedirect(url('/pedagang/withdrawals'));
        $response->assertSessionHasNoErrors();
        $this->assertEquals('1234567890', $store->fresh()->bank_account_number);
    }

    public function test_buyer_can_toggle_notifications_without_referer_and_without_405(): void
    {
        $buyer = User::factory()->create([
            'role' => 'user',
            'notification_settings' => [
                'menunggu_pembayaran' => true,
                'menunggu_konfirmasi' => true,
                'pesanan_diproses' => true,
                'pesanan_dikirim' => true,
                'pesanan_selesai' => true,
                'pengingat' => true,
            ],
        ]);

        $this->actingAs($buyer)
            ->get('/profile?tab=notifikasi', $this->inertiaHeaders())
            ->assertOk();

        $response = $this->actingAs($buyer)
            ->post('/profile/notifications', [
                'menunggu_pembayaran' => true,
                'menunggu_konfirmasi' => true,
                'pesanan_diproses' => false,
                'pesanan_dikirim' => true,
                'pesanan_selesai' => true,
                'pengingat' => true,
            ], $this->inertiaHeaders());

        $response->assertRedirect(url('/profile?tab=notifikasi'));
        $response->assertSessionHasNoErrors();
        $this->assertFalse($buyer->fresh()->notification_settings['pesanan_diproses']);
    }

    public function test_admin_report_export_returns_valid_styled_xlsx_with_separated_columns(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_password_changed' => true,
        ]);
        $merchant = User::factory()->create(['role' => 'pedagang']);
        $buyer = User::factory()->create(['role' => 'user']);
        $category = Category::create([
            'name' => 'Seafood',
            'slug' => 'seafood-'.Str::random(5),
        ]);
        $store = Store::create([
            'user_id' => $merchant->id,
            'name' => 'Toko Asin Bu Siti',
            'slug' => 'toko-asin-bu-siti-'.Str::random(5),
        ]);
        $product = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Ikan Asin Kecil Asli',
            'slug' => 'ikan-asin-kecil-asli-'.Str::random(5),
            'price' => 25000,
            'stock' => 1000,
            'is_active' => true,
        ]);
        $order = Order::create([
            'store_id' => $store->id,
            'user_id' => $buyer->id,
            'invoice_number' => 'INV-XLSX-'.Str::random(6),
            'customer_name' => 'Pembeli Uji',
            'customer_phone' => '081234567890',
            'shipping_address' => 'Pangandaran',
            'delivery_method' => 'local_delivery',
            'subtotal' => 50000,
            'shipping_cost' => 0,
            'total_amount' => 50000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'shipping_status' => 'delivered',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 25000,
            'quantity' => 2,
            'subtotal' => 50000,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.export'));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));

        $file = $response->getFile();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file->getPathname()) === true);
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $stylesXml = $zip->getFromName('xl/styles.xml');
        $zip->close();

        $this->assertIsString($sheetXml);
        $this->assertIsString($stylesXml);
        $this->assertNotFalse(simplexml_load_string($sheetXml));
        $this->assertNotFalse(simplexml_load_string($stylesXml));
        $this->assertStringContainsString('Ikan Asin Kecil Asli', $sheetXml);
        $this->assertStringContainsString('r="A5"', $sheetXml);
        $this->assertStringContainsString('r="B5"', $sheetXml);
        $this->assertStringContainsString('r="I5"', $sheetXml);
        $this->assertStringContainsString('SUM(I5:I5)', $sheetXml);

        // CSV format remains available when explicitly requested via ?format=csv
        $csvResponse = $this->actingAs($admin)->get(route('admin.reports.export', ['format' => 'csv']));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $this->assertStringContainsString('.csv', (string) $csvResponse->headers->get('content-disposition'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Rank;"Nama Produk Unggulan";Kategori', $csvContent);
        $this->assertStringContainsString('Ikan Asin Kecil Asli', $csvContent);
        $this->assertStringContainsString('TOTAL KESELURUHAN', $csvContent);
    }

    public function test_buyer_can_submit_star_only_product_review_without_comment_or_images(): void
    {
        $merchant = User::factory()->create(['role' => 'pedagang']);
        $buyer = User::factory()->create(['role' => 'user']);
        $store = Store::create([
            'user_id' => $merchant->id,
            'name' => 'Toko Ulasan',
            'slug' => 'toko-ulasan-'.Str::random(5),
        ]);
        $category = Category::create([
            'name' => 'Umum',
            'slug' => 'umum-'.Str::random(5),
        ]);
        $product = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Produk Uji Ulasan',
            'slug' => 'produk-uji-ulasan-'.Str::random(5),
            'price' => 15000,
            'stock' => 10,
            'is_active' => true,
        ]);
        $order = Order::create([
            'store_id' => $store->id,
            'user_id' => $buyer->id,
            'invoice_number' => 'INV-REV-'.Str::random(6),
            'customer_name' => 'Pembeli',
            'customer_phone' => '081234567890',
            'shipping_address' => 'Pangandaran',
            'delivery_method' => 'local_delivery',
            'subtotal' => 15000,
            'shipping_cost' => 0,
            'total_amount' => 15000,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'shipping_status' => 'delivered',
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 15000,
            'quantity' => 1,
            'subtotal' => 15000,
        ]);

        $response = $this->actingAs($buyer)
            ->post(route('history.rating.store', $orderItem->id), [
                'rating' => 5,
                'comment' => '',
                'is_anonymous' => false,
                'seller_rating' => 5,
                'shipping_rating' => 5,
                'courier_rating' => 5,
            ], $this->inertiaHeaders());

        $response->assertRedirect(route('history.index', ['status' => 'rating']));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_reviews', [
            'order_item_id' => $orderItem->id,
            'user_id' => $buyer->id,
            'rating' => 5,
        ]);
    }

    public function test_buy_now_with_duplicate_idempotency_key_does_not_double_quantity(): void
    {
        $merchant = User::factory()->create(['role' => 'pedagang']);
        $buyer = User::factory()->create(['role' => 'user']);
        $category = Category::create([
            'name' => 'Makanan',
            'slug' => 'makanan-'.Str::random(5),
        ]);
        $store = Store::create([
            'user_id' => $merchant->id,
            'name' => 'Toko Beli Langsung',
            'slug' => 'toko-beli-langsung-'.Str::random(5),
        ]);
        $store->forceFill(['sid_status' => 'verified'])->save();

        $product = Product::create([
            'store_id' => $store->id,
            'category_id' => $category->id,
            'name' => 'Kerupuk Udang',
            'slug' => 'kerupuk-udang-'.Str::random(5),
            'price' => 20000,
            'stock' => 25,
            'is_active' => true,
        ]);

        $payload = [
            'product_id' => $product->id,
            'quantity' => 1,
            'preparation_option' => '',
            'checkout' => true,
            'idempotency_key' => 'click-'.Str::uuid(),
        ];

        $first = $this->actingAs($buyer)->post('/cart', $payload);
        $second = $this->actingAs($buyer)->post('/cart', $payload);

        $first->assertRedirect();
        $second->assertRedirect();
        $this->assertDatabaseHas('carts', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
    }

    public function test_inertia_mutation_rate_limit_returns_http_429_instead_of_redirecting_to_200(): void
    {
        $merchant = User::factory()->create([
            'role' => 'pedagang',
            'is_password_changed' => true,
        ]);
        $store = Store::create([
            'user_id' => $merchant->id,
            'name' => 'Toko Throttle',
            'slug' => 'toko-throttle-'.Str::random(5),
        ]);
        $store->forceFill(['sid_status' => 'verified'])->save();

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($merchant)->post('/pedagang/withdrawals', [], $this->inertiaHeaders());
        }

        $response = $this->actingAs($merchant)->post('/pedagang/withdrawals', [], $this->inertiaHeaders());

        $response->assertStatus(429);
        $response->assertJsonStructure(['message']);
    }

    public function test_checkout_rate_limit_with_inertia_header_returns_http_429(): void
    {
        $buyer = User::factory()->create(['role' => 'user']);

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($buyer)->post('/checkout', [], $this->inertiaHeaders());
        }

        $response = $this->actingAs($buyer)->post('/checkout', [], $this->inertiaHeaders());

        $response->assertStatus(429);
        $response->assertJsonStructure(['message']);
    }
}
