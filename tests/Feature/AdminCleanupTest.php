<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\CarVariant;
use App\Models\Category;
use App\Models\Gallery;
use App\Models\Lead;
use App\Models\Order;
use App\Models\ProductModel;
use App\Models\ShippingRate;
use App\Models\User;
use App\Models\VehicleCategory;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCleanupTest extends TestCase
{
    use RefreshDatabase;

    // ── 0.5A: Debug routes removed (404) ─────────────────────────

    public function test_public_debug_routes_return_404(): void
    {
        $debugPaths = ['/debug-path', '/fix-db', '/rescue-files', '/find-file'];

        foreach ($debugPaths as $path) {
            $this->get($path)->assertStatus(404);
        }

        $admin = User::factory()->create(['role' => 'admin']);
        foreach ($debugPaths as $path) {
            $this->actingAs($admin)->get($path)->assertStatus(404);
        }
    }

    // ── 0.5B: Admin layout separated from public layout ──────────

    public function test_admin_pages_do_not_render_public_wa_widget_or_public_footer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $adminUrls = [
            '/dashboard',
            '/dashboard/leads',
            '/dashboard/history',
            '/admin/orders',
            '/admin/categories',
            '/admin/vehicle-categories',
            '/admin/galleries',
            '/admin/pricelist',
            '/admin/schedule',
            '/admin/products',
            '/admin/car-variants',
            '/admin/shipping-rates',
        ];

        foreach ($adminUrls as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertStatus(200);
            $response->assertDontSee('id="wa-float"', false);
            $response->assertDontSee('id="wa-popup"', false);
            $response->assertDontSee('Handcrafted with precision.');
            $response->assertDontSee('"@type": "AutoRepair"', false);
            $response->assertSee('name="csrf-token"', false);
            $response->assertSee('name="robots" content="noindex, nofollow"', false);
        }
    }

    public function test_login_page_hides_wa_widget_and_public_footer_while_homepage_keeps_footer(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertDontSee('id="wa-float"', false);
        $response->assertDontSee('id="wa-popup"', false);
        $response->assertDontSee('<footer', false);
        $response->assertDontSee('Handcrafted with precision.');
        $response->assertSee('Masuk ke Dashboard');

        // Public homepage still renders footer
        $this->get('/')->assertStatus(200)->assertSee('<footer', false);
    }

    public function test_leads_page_renders_mobile_cards_and_valid_overflow_table_with_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $lead = Lead::factory()->create([
            'customer_name'   => 'Andi Pratama',
            'whatsapp_number' => '081234567890',
            'status'          => 'raw',
        ]);

        $response = $this->actingAs($admin)->get('/dashboard/leads');
        $response->assertStatus(200);
        $response->assertDontSee('overflow-x-auto;"', false);
        $response->assertSee('class="hidden lg:block overflow-x-auto"', false);
        $response->assertSee('class="lg:hidden space-y-3 mb-4"', false);
        $response->assertSee(route('dashboard.leads.status', $lead), false);
        $response->assertSee(route('dashboard.leads.destroy', $lead), false);
    }

    public function test_dashboard_kanban_uses_two_column_desktop_grid(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertDontSee('xl:grid-cols-6', false);
        $response->assertSee('grid-cols-1 md:grid-cols-2 gap-6', false);
        $response->assertSee('Antrian');
        $response->assertSee('Sedang Proses');
    }

    // ── 0.5C: Leads page free of developer CLI text ──────────────

    public function test_leads_page_hides_developer_cli_notes_and_raw_enum_labels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Lead::factory()->create([
            'customer_name' => 'Budi Santoso',
            'status'        => 'raw',
        ]);

        $response = $this->actingAs($admin)->get('/dashboard/leads');
        $response->assertStatus(200);
        $response->assertDontSee('php artisan');
        $response->assertDontSee('leads:prune');
        $response->assertDontSee('Baru (Raw)');
        $response->assertDontSee('Batal (Dropped)');
        $response->assertSee('Deal');
    }

    // ── 0.5D: EDIT Kategori Galeri, Kategori Kendaraan, Galeri ───

    public function test_admin_can_update_gallery_category_and_duplicate_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $technician = User::factory()->create(['role' => 'technician']);

        $cat1 = Category::create(['name' => 'Sedan', 'slug' => 'sedan']);
        $cat2 = Category::create(['name' => 'SUV', 'slug' => 'suv']);

        // Happy path + whitespace normalization
        $this->actingAs($admin)
            ->put(route('admin.categories.update', $cat1), ['name' => '  Sedan   Sport  '])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'id'   => $cat1->id,
            'name' => 'Sedan Sport',
            'slug' => 'sedan-sport',
        ]);

        // Same name (no change) must pass unique rule
        $this->actingAs($admin)
            ->put(route('admin.categories.update', $cat1), ['name' => 'Sedan Sport'])
            ->assertSessionHasNoErrors();

        // Duplicate name belonging to another category must fail
        $this->actingAs($admin)
            ->put(route('admin.categories.update', $cat1), ['name' => 'SUV'])
            ->assertSessionHasErrors('name');

        // Technician forbidden
        $this->actingAs($technician)
            ->put(route('admin.categories.update', $cat2), ['name' => 'MPV'])
            ->assertStatus(403);
    }

    public function test_admin_can_update_vehicle_category_and_duplicate_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $technician = User::factory()->create(['role' => 'technician']);

        $vc1 = VehicleCategory::create(['name' => '2 Baris', 'slug' => '2-baris']);
        $vc2 = VehicleCategory::create(['name' => '3 Baris', 'slug' => '3-baris']);

        // Happy path
        $this->actingAs($admin)
            ->put(route('admin.vehicle-categories.update', $vc1), ['name' => '2 Baris City Car'])
            ->assertRedirect(route('admin.vehicle-categories.index'));

        $this->assertDatabaseHas('vehicle_categories', [
            'id'   => $vc1->id,
            'name' => '2 Baris City Car',
            'slug' => '2-baris-city-car',
        ]);

        // Duplicate rejected
        $this->actingAs($admin)
            ->put(route('admin.vehicle-categories.update', $vc1), ['name' => '3 Baris'])
            ->assertSessionHasErrors('name');

        // Technician forbidden
        $this->actingAs($technician)
            ->put(route('admin.vehicle-categories.update', $vc2), ['name' => 'Pick Up'])
            ->assertStatus(403);
    }

    public function test_admin_can_update_gallery_metadata_and_optionally_replace_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $technician = User::factory()->create(['role' => 'technician']);

        $cat1 = Category::create(['name' => 'Pick Up', 'slug' => 'pick-up']);
        $cat2 = Category::create(['name' => 'MPV', 'slug' => 'mpv']);

        $initialFile = UploadedFile::fake()->image('old-seat.jpg', 800, 600);
        $initialPath = $initialFile->store('galleries', 'public');
        $initialUrl = Storage::disk('public')->url($initialPath);

        $gallery = Gallery::create([
            'category_id' => $cat1->id,
            'image_url'   => $initialUrl,
            'title'       => 'Jok Lama',
            'is_featured' => false,
        ]);

        // 1. Metadata-only update (image kept intact)
        $this->actingAs($admin)
            ->put(route('admin.galleries.update', $gallery), [
                'category_id' => $cat2->id,
                'title'       => 'Jok Baru Tanpa Ganti Foto',
                'is_featured' => '1',
            ])
            ->assertRedirect();

        $gallery->refresh();
        $this->assertSame($cat2->id, $gallery->category_id);
        $this->assertSame('Jok Baru Tanpa Ganti Foto', $gallery->title);
        $this->assertTrue((bool) $gallery->is_featured);
        $this->assertSame($initialUrl, $gallery->image_url);
        Storage::disk('public')->assertExists($initialPath);

        // 2. Replace image safely (new exists, old deleted)
        $newFile = UploadedFile::fake()->image('new-seat.jpg', 800, 600);
        $this->actingAs($admin)
            ->put(route('admin.galleries.update', $gallery), [
                'category_id' => $cat1->id,
                'title'       => 'Jok Dengan Foto Baru',
                'image'       => $newFile,
            ])
            ->assertRedirect();

        $gallery->refresh();
        $this->assertNotSame($initialUrl, $gallery->image_url);
        Storage::disk('public')->assertMissing($initialPath);

        // 3. Invalid non-image file rejected without deleting current image
        $badFile = UploadedFile::fake()->create('malicious.pdf', 100, 'application/pdf');
        $currentUrl = $gallery->image_url;
        $this->actingAs($admin)
            ->put(route('admin.galleries.update', $gallery), [
                'category_id' => $cat1->id,
                'title'       => 'Gagal Upload',
                'image'       => $badFile,
            ])
            ->assertSessionHasErrors('image');
        $this->assertSame($currentUrl, $gallery->fresh()->image_url);

        // 4. Technician forbidden
        $this->actingAs($technician)
            ->put(route('admin.galleries.update', $gallery), [
                'category_id' => $cat1->id,
                'title'       => 'Ditolak',
            ])
            ->assertStatus(403);
    }

    // ── 0.5E: 4 Critical Hotfixes ────────────────────────────────

    public function test_tracker_search_works_for_plate_and_whatsapp_number(): void
    {
        $lead = Lead::factory()->create([
            'whatsapp_number' => '081234567890',
        ]);

        WorkOrder::create([
            'lead_id'             => $lead->id,
            'raw_plat'            => 'AE 1234 XX',
            'vehicle_type'        => '2 Baris',
            'work_units_required' => 1,
            'scheduled_at'        => now()->toDateString(),
            'current_status'      => 'proses',
        ]);

        // Search by plate number (contains digits -> previously triggered SQL 500 on leads.phone)
        $this->postJson(route('tracker.search'), ['query' => 'AE 1234 XX'])
            ->assertStatus(200)
            ->assertJsonPath('type', 'offline')
            ->assertJsonPath('invoice_number', 'PLAT: AE 1234 XX');

        // Search by WhatsApp number
        $this->postJson(route('tracker.search'), ['query' => '081234567890'])
            ->assertStatus(200)
            ->assertJsonPath('type', 'offline')
            ->assertJsonPath('production_status_label', 'Sedang Dikerjakan');
    }

    public function test_paid_order_payment_page_redirects_to_tracker_index(): void
    {
        $order = Order::factory()->create([
            'invoice_number' => 'BJN-20261226-0001',
            'payment_status' => PaymentStatus::Paid,
        ]);

        $this->get(route('payment.show', $order->id))
            ->assertRedirect(route('tracker.index', ['q' => 'BJN-20261226-0001']));
    }

    public function test_webhook_does_not_downgrade_already_paid_order(): void
    {
        $paidAt = now()->subHour();
        $order = Order::factory()->create([
            'invoice_number' => 'BJN-PAID-001',
            'grand_total'    => 2500000,
            'payment_status' => PaymentStatus::Paid,
            'paid_at'        => $paidAt,
        ]);

        config(['midtrans.server_key' => 'SB-Mid-server-testkey']);

        foreach (['pending', 'expire', 'cancel'] as $lateStatus) {
            $payload = [
                'order_id'           => 'BJN-PAID-001',
                'status_code'        => '201',
                'gross_amount'       => '2500000.00',
                'transaction_status' => $lateStatus,
            ];
            $payload['signature_key'] = hash('sha512', 'BJN-PAID-0012012500000.00SB-Mid-server-testkey');

            $this->postJson(route('webhook.midtrans'), $payload)->assertStatus(200);

            $order->refresh();
            $this->assertTrue($order->payment_status->isPaid());
            $this->assertSame($paidAt->toDateTimeString(), $order->paid_at->toDateTimeString());
        }
    }

    public function test_checkout_rejects_unknown_or_inactive_shipping_province(): void
    {
        $product = ProductModel::factory()->create(['is_active' => true]);
        $variant = CarVariant::factory()->create(['is_active' => true]);
        ShippingRate::factory()->create([
            'province_name' => 'Provinsi Nonaktif',
            'is_active'     => false,
            'cost_per_row'  => 200000,
        ]);

        $basePayload = [
            'product_model_id' => $product->id,
            'car_variant_id'   => $variant->id,
            'seat_row'         => '1',
            'primary_color'    => 'Hitam',
            'customer_name'    => 'Pelanggan Uji',
            'customer_wa'      => '081234567890',
            'shipping_city'    => 'Magetan',
            'shipping_address' => 'Jl. Raya Magetan No. 1',
        ];

        // Unknown province rejected
        $this->post(route('checkout.store'), array_merge($basePayload, [
            'shipping_province' => 'Provinsi Fiktif',
        ]))->assertSessionHasErrors('shipping_province');

        // Inactive province rejected
        $this->post(route('checkout.store'), array_merge($basePayload, [
            'shipping_province' => 'Provinsi Nonaktif',
        ]))->assertSessionHasErrors('shipping_province');

        $this->assertDatabaseCount('orders', 0);
    }

    // ── 0.5F: History & Export CSV locked to admin ───────────────

    public function test_technician_cannot_access_history_or_export_csv_and_link_is_hidden(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $technician = User::factory()->create(['role' => 'technician']);

        // Technician gets 403 on history & export-csv
        $this->actingAs($technician)->get(route('dashboard.work-orders.history'))->assertStatus(403);
        $this->actingAs($technician)->get(route('dashboard.work-orders.export'))->assertStatus(403);

        // Technician dashboard hides Riwayat link
        $this->actingAs($technician)
            ->get(route('dashboard.index'))
            ->assertStatus(200)
            ->assertDontSee(route('dashboard.work-orders.history'));

        // Admin still accesses both and sees the link
        $this->actingAs($admin)
            ->get(route('dashboard.index'))
            ->assertStatus(200)
            ->assertSee(route('dashboard.work-orders.history'));

        $this->actingAs($admin)->get(route('dashboard.work-orders.history'))->assertStatus(200);
        $this->actingAs($admin)->get(route('dashboard.work-orders.export'))->assertStatus(200);
    }
}
