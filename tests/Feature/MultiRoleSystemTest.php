<?php

namespace Tests\Feature;

use App\Models\MitraProfile;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PaymentService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiRoleSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $mitraUser;

    private User $konsumenUser;

    private MitraProfile $mitra;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama' => 'Super Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->mitra = MitraProfile::create([
            'nama_usaha' => 'Resto Padang Uji',
            'alamat' => 'Jl. Sudirman No. 1, Pekanbaru',
            'status_verifikasi' => 'verified',
        ]);

        $this->mitraUser = User::create([
            'nama' => 'Manager Mitra',
            'email' => 'mitra@test.com',
            'password' => bcrypt('password123'),
            'role' => 'mitra_manager',
            'mitra_profile_id' => $this->mitra->id,
        ]);

        $this->konsumenUser = User::create([
            'nama' => 'Pelanggan Uji',
            'email' => 'pelanggan@test.com',
            'password' => bcrypt('password123'),
            'role' => 'konsumen',
            'google_id' => 'google_test_123',
        ]);

        $this->product = Product::create([
            'mitra_profile_id' => $this->mitra->id,
            'nama_produk' => 'Nasi Rendang Komplit',
            'kategori' => 'nasi',
            'stok' => 5,
            'harga_asli' => 40000,
            'harga_diskon' => 15000,
            'titik_penjemputan' => 'Kasir Lt. 1',
            'batas_waktu_konsumsi' => Carbon::now()->addHours(3),
            'status' => 'tersedia',
        ]);
    }

    public function test_guest_can_access_home_and_katalog(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('class="bs-skip-link"', false)
            ->assertSee('<main id="main">', false);
        $this->get('/katalog')
            ->assertStatus(200)
            ->assertSee('class="bs-skip-link"', false)
            ->assertSee('aria-label="Navigasi utama"', false);
    }

    public function test_konsumen_cannot_access_admin_or_mitra_dashboard(): void
    {
        $this->actingAs($this->konsumenUser)->get('/admin')->assertStatus(403);
        $this->actingAs($this->konsumenUser)->get('/mitra-dashboard')->assertStatus(403);
    }

    public function test_login_limits_five_attempts_per_minute_and_allows_retry_after_window(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.post'), [
                'email' => $this->admin->email,
                'password' => 'salah',
            ])->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        }

        $this->post(route('login.post'), [
            'email' => $this->admin->email,
            'password' => 'password123',
        ])->assertSessionHasErrors(['email' => 'Email atau password salah.']);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post(route('login.post'), [
            'email' => $this->admin->email,
            'password' => 'password123',
        ])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);
        $this->travelBack();
    }

    public function test_mitra_can_access_mitra_dashboard_and_reports_but_not_admin(): void
    {
        $this->actingAs($this->mitraUser)->get('/mitra-dashboard')
            ->assertStatus(200)
            ->assertSee('bs-card', false)
            ->assertSee('aria-label="Transaksi terbaru"', false);
        $this->actingAs($this->mitraUser)->get('/mitra-dashboard/products')->assertStatus(200);
        $this->actingAs($this->mitraUser)->get('/mitra-dashboard/kasir')->assertStatus(200);
        $this->actingAs($this->mitraUser)->get('/mitra-dashboard/reports')->assertStatus(200);
        $this->actingAs($this->mitraUser)->get('/admin')->assertStatus(403);
    }

    public function test_admin_can_access_admin_dashboard_and_mitra_management(): void
    {
        $this->actingAs($this->admin)->get('/admin')
            ->assertStatus(200)
            ->assertSee('bs-card', false)
            ->assertSee('aria-label="Transaksi terbaru"', false);
        $this->actingAs($this->admin)->get('/admin/mitra')->assertStatus(200);
        $this->actingAs($this->admin)->get('/admin/users')->assertStatus(200);
    }

    public function test_order_and_receipt_pages_expose_status_timeline_and_print_action(): void
    {
        $transaction = $this->buatTransaksi($this->product, 'BS-20261213-ACCESS');

        $this->actingAs($this->konsumenUser)
            ->get(route('pesanan.index'))
            ->assertOk()
            ->assertSee('aria-label="Tahapan pesanan BS-20261213-ACCESS"', false)
            ->assertSee('Pembayaran: Lunas')
            ->assertSee('Pengambilan: Belum Diambil')
            ->assertSee('Tampilkan QR')
            ->assertSee('data-pickup-countdown', false);

        $receipt = $this->get(route('pesanan.show', $transaction->kode_transaksi))
            ->assertOk()
            ->assertSee('<main class="receipt-page" id="main">', false)
            ->assertSee('<dl class="dl-info">', false)
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('data-print', false);
        $this->assertSame(
            1,
            preg_match('/<dl class="dl-info">(.*?)<\/dl>/s', $receipt->getContent(), $details),
        );
        $this->assertSame(6, substr_count($details[1], 'class="dl-row"'));
    }

    public function test_order_history_filters_status_and_hangus_orders_hide_qr_action(): void
    {
        $siapDiambil = $this->buatTransaksi($this->product, 'BS-20261213-SIAP');
        $hangus = $this->buatTransaksi($this->product, 'BS-20261213-HANGUSUI');
        $hangus->update(['status_pengambilan' => 'hangus']);

        $this->actingAs($this->konsumenUser)
            ->get(route('pesanan.index', ['status' => 'siap_diambil']))
            ->assertOk()
            ->assertSee($siapDiambil->kode_transaksi)
            ->assertSee('Tampilkan QR')
            ->assertDontSee($hangus->kode_transaksi);

        $this->get(route('pesanan.index', ['status' => 'hangus']))
            ->assertOk()
            ->assertSee($hangus->kode_transaksi)
            ->assertSee('Hangus')
            ->assertDontSee('Tampilkan QR');

        $this->get(route('pesanan.index', ['status' => 'invalid']))
            ->assertRedirect()
            ->assertSessionHasErrors('status');
    }

    public function test_server_validation_errors_render_inline_field_metadata(): void
    {
        $this->actingAs($this->mitraUser)
            ->from(route('mitra.products.create'))
            ->followingRedirects()
            ->post(route('mitra.products.store'), [])
            ->assertOk()
            ->assertSee('data-field-error="nama_produk"', false);
    }

    public function test_landing_catalog_dashboards_and_report_stay_under_query_budget(): void
    {
        $this->buatTransaksi($this->product, 'BS-20261213-QUERY');
        $queryCount = 0;
        DB::listen(function () use (&$queryCount) {
            $queryCount++;
        });

        $pages = [
            'landing' => fn () => $this->get(route('home'))->assertOk(),
            'katalog' => fn () => $this->get(route('katalog'))->assertOk(),
            'dashboard admin' => fn () => $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk(),
            'dashboard mitra' => fn () => $this->actingAs($this->mitraUser)->get(route('mitra.dashboard'))->assertOk(),
            'laporan mitra' => fn () => $this->actingAs($this->mitraUser)->get(route('mitra.reports.index'))->assertOk(),
        ];
        $counts = [];

        Model::preventLazyLoading();
        try {
            foreach ($pages as $page => $request) {
                $before = $queryCount;
                $request();
                $counts[$page] = $queryCount - $before;
            }
        } finally {
            Model::preventLazyLoading(false);
        }

        foreach ($counts as $page => $count) {
            $this->assertLessThan(15, $count, "{$page} menjalankan {$count} query.");
        }
    }

    public function test_mitra_report_has_daily_chart_and_scoped_csv_export(): void
    {
        $this->product->update(['nama_produk' => '=HYPERLINK("https://example.test")']);
        $this->buatTransaksi($this->product, 'BS-20261213-CSVOWN');

        $mitraLain = MitraProfile::create([
            'nama_usaha' => 'Mitra CSV Lain',
            'alamat' => 'Pekanbaru',
            'status_verifikasi' => 'verified',
        ]);
        $produkLain = Product::create([
            'mitra_profile_id' => $mitraLain->id,
            'nama_produk' => 'Deal Mitra Lain',
            'kategori' => 'nasi',
            'stok' => 1,
            'harga_asli' => 10000,
            'harga_diskon' => 5000,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => Carbon::now()->addHour(),
            'status' => 'tersedia',
        ]);
        $this->buatTransaksi($produkLain, 'BS-20261213-CSVPUBLIC');

        $this->actingAs($this->mitraUser)
            ->get(route('mitra.reports.index', ['period' => '7_hari']))
            ->assertOk()
            ->assertSee('Grafik Omset Harian')
            ->assertSee('sales-chart__bar', false);

        $csv = $this->get(route('mitra.reports.export', ['period' => '7_hari']))
            ->assertOk()
            ->assertDownload('laporan-mitra.csv')
            ->streamedContent();

        $this->assertStringContainsString('BS-20261213-CSVOWN', $csv);
        $this->assertStringNotContainsString('BS-20261213-CSVPUBLIC', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $this->get(route('mitra.reports.index', [
            'period' => 'kustom',
            'start_date' => '2025-01-01',
            'end_date' => '2026-02-01',
        ]))->assertRedirect()->assertSessionHasErrors('end_date');
    }

    public function test_admin_trend_date_filter_and_management_table_filters_are_validated(): void
    {
        $this->buatTransaksi($this->product, 'BS-20261213-ADMINFILTER');
        $this->buatTransaksi($this->product, 'BS-20261213-OTHER');
        $mitraLain = MitraProfile::create([
            'nama_usaha' => 'Mitra Filter Lain',
            'alamat' => 'Pekanbaru',
            'status_verifikasi' => 'pending',
        ]);
        User::create([
            'nama' => 'Pengguna Filter',
            'email' => 'filter@test.com',
            'password' => bcrypt('password123'),
            'role' => 'mitra_manager',
            'mitra_profile_id' => $mitraLain->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard', [
                'start_date' => today()->toDateString(),
                'end_date' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Tren Transaksi')
            ->assertSee('data-trend-date', false);

        $this->get(route('admin.dashboard', [
            'start_date' => '2025-01-01',
            'end_date' => '2026-02-01',
        ]))->assertRedirect()->assertSessionHasErrors('end_date');

        $this->get(route('admin.mitra.index', ['search' => 'Filter Lain', 'status' => 'pending']))
            ->assertOk()
            ->assertSee('Mitra Filter Lain')
            ->assertDontSee('Resto Padang Uji');
        $this->get(route('admin.users.index', ['search' => 'Pengguna Filter', 'role' => 'mitra_manager']))
            ->assertOk()
            ->assertSee('filter@test.com')
            ->assertDontSee('pelanggan@test.com');
        $this->get(route('admin.transactions.index', [
            'search' => 'ADMINFILTER',
            'status_bayar' => 'paid',
            'status_pengambilan' => 'belum_diambil',
        ]))
            ->assertOk()
            ->assertSee('BS-20261213-ADMINFILTER')
            ->assertDontSee('BS-20261213-OTHER');

        $this->get(route('admin.transactions.index', ['status_bayar' => 'unexpected']))
            ->assertRedirect()
            ->assertSessionHasErrors('status_bayar');
    }

    public function test_home_and_catalog_maps_include_deals_at_valid_mitra_coordinates(): void
    {
        $this->mitra->update(['koordinat' => '0.5000,101.4000']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('home-map-deals', false)
            ->assertSee('"lat":0.5', false)
            ->assertSee('Peta mitra BiteSavr', false);

        $this->get(route('katalog'))
            ->assertOk()
            ->assertSee('catalog-map', false)
            ->assertSee('"mapDeals"', false)
            ->assertSee('"lat":0.5', false);

        $this->actingAs($this->mitraUser)
            ->put(route('mitra.profile.update'), [
                'nama_usaha' => $this->mitra->nama_usaha,
                'alamat' => $this->mitra->alamat,
                'koordinat' => '91,101.4000',
            ])
            ->assertSessionHasErrors('koordinat');
    }

    public function test_catalog_filters_search_and_paginates_twelve_products_on_server(): void
    {
        foreach (range(1, 13) as $index) {
            $this->mitra->products()->create([
                'nama_produk' => 'Produk Paginasi '.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'kategori' => $index === 13 ? 'roti_kue' : 'nasi',
                'stok' => 1,
                'harga_asli' => 10000 + $index,
                'harga_diskon' => 5000 + $index,
                'titik_penjemputan' => 'Kasir',
                'batas_waktu_konsumsi' => Carbon::now()->addMinutes(30 + $index),
                'status' => 'tersedia',
            ]);
        }

        $this->get(route('katalog'))
            ->assertOk()
            ->assertSee('Produk Paginasi 12')
            ->assertDontSee('Produk Paginasi 13')
            ->assertSee('page=2');

        $this->get(route('katalog', ['page' => 2]))
            ->assertOk()
            ->assertSee('Produk Paginasi 13');

        $this->get(route('katalog', ['q' => 'Produk Paginasi 02']))
            ->assertOk()
            ->assertSee('Produk Paginasi 02')
            ->assertDontSee('Produk Paginasi 01');

        $this->get(route('katalog', ['kat' => 'roti_kue']))
            ->assertOk()
            ->assertSee('Produk Paginasi 13')
            ->assertDontSee('Produk Paginasi 01');

        $this->get(route('katalog', ['urut' => 'termurah']))
            ->assertOk()
            ->assertSeeInOrder(['Produk Paginasi 01', 'Produk Paginasi 02']);

        $this->get(route('katalog', ['urut' => 'diskon']))
            ->assertOk()
            ->assertSeeInOrder(['Produk Paginasi 01', 'Produk Paginasi 02']);
    }

    public function test_catalog_sorts_by_distance_using_server_coordinates(): void
    {
        $mitraDekat = MitraProfile::create([
            'nama_usaha' => 'Mitra Dekat',
            'alamat' => 'Pekanbaru',
            'koordinat' => '0.5300,101.4478',
            'status_verifikasi' => 'verified',
        ]);
        $mitraDekat->products()->create([
            'nama_produk' => 'Produk Terdekat',
            'kategori' => 'nasi',
            'stok' => 1,
            'harga_asli' => 10000,
            'harga_diskon' => 5000,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => Carbon::now()->addHour(),
            'status' => 'tersedia',
        ]);

        $this->get(route('katalog', [
            'urut' => 'terdekat',
            'lat' => '0.5300',
            'lng' => '101.4478',
        ]))
            ->assertOk()
            ->assertSeeInOrder(['Produk Terdekat', 'Nasi Rendang Komplit']);
    }

    public function test_catalog_ajax_returns_filtered_products_without_html_page(): void
    {
        $this->mitra->products()->create([
            'nama_produk' => 'AJAX Surplus Nasi',
            'kategori' => 'nasi',
            'stok' => 2,
            'harga_asli' => 12000,
            'harga_diskon' => 6000,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => Carbon::now()->addHour(),
            'status' => 'tersedia',
        ]);
        $this->mitra->products()->create([
            'nama_produk' => 'AJAX Surplus Roti',
            'kategori' => 'roti_kue',
            'stok' => 1,
            'harga_asli' => 10000,
            'harga_diskon' => 4000,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => Carbon::now()->addHour(),
            'status' => 'tersedia',
        ]);

        $this->withHeaders([
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ])->get(route('katalog', ['kat' => 'roti_kue']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('pagination.currentPage', 1)
            ->assertJsonPath('filters.k', 'roti_kue')
            ->assertJsonPath('products.0.nama', 'AJAX Surplus Roti');
    }

    public function test_new_order_invalidates_cached_dashboard_statistics(): void
    {
        Cache::put('dashboard.home.stats', ['stale' => true], 60);
        Cache::put('dashboard.admin.stats', ['stale' => true], 60);
        Cache::put("dashboard.mitra.{$this->mitra->id}.stats", ['stale' => true], 60);

        $this->actingAs($this->konsumenUser)->post(route('pesanan.store'), [
            'product_id' => $this->product->id,
            'jumlah' => 1,
        ])->assertRedirect();

        $this->assertFalse(Cache::has('dashboard.home.stats'));
        $this->assertFalse(Cache::has('dashboard.admin.stats'));
        $this->assertFalse(Cache::has("dashboard.mitra.{$this->mitra->id}.stats"));
    }

    public function test_pelanggan_can_order_food_and_stock_is_reduced(): void
    {
        $initialStock = $this->product->stok;

        $response = $this->actingAs($this->konsumenUser)->post('/pesanan', [
            'product_id' => $this->product->id,
            'jumlah' => 2,
        ]);

        $response->assertSessionHasNoErrors();
        $transaction = Transaction::where('user_id', $this->konsumenUser->id)->firstOrFail();
        $response->assertRedirect(route('pesanan.pembayaran', $transaction->kode_transaksi));

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->konsumenUser->id,
            'product_id' => $this->product->id,
            'jumlah' => 2,
            'status_bayar' => 'pending',
            'status_pengambilan' => 'belum_diambil',
        ]);

        $this->assertEquals($initialStock - 2, $this->product->fresh()->stok);
        $this->assertNotNull($transaction->batas_bayar);
    }

    public function test_pembeli_dapat_menyelesaikan_pembayaran_simulasi(): void
    {
        $this->actingAs($this->konsumenUser)->post(route('pesanan.store'), [
            'product_id' => $this->product->id,
            'jumlah' => 1,
        ]);
        $transaction = Transaction::firstOrFail();

        $this->get(route('pesanan.pembayaran', $transaction->kode_transaksi))
            ->assertOk()
            ->assertSee('QRIS')
            ->assertSee('Transfer Bank')
            ->assertSee('E-wallet');

        $this->post(route('pesanan.bayar', $transaction->kode_transaksi), [
            'metode_pembayaran' => 'qris',
        ])->assertRedirect(route('pesanan.show', $transaction->kode_transaksi));

        $this->assertSame('paid', $transaction->fresh()->status_bayar);
        $this->assertSame('qris', $transaction->fresh()->metode_pembayaran);
    }

    public function test_notifications_are_sent_to_the_mitra_and_buyer_and_are_owner_scoped(): void
    {
        $this->actingAs($this->konsumenUser)->post(route('pesanan.store'), [
            'product_id' => $this->product->id,
            'jumlah' => 1,
        ]);
        $transaction = Transaction::firstOrFail();

        $sellerNotification = $this->mitraUser->notifications()->firstOrFail();
        $this->assertSame('order_received', $sellerNotification->data['event']);

        $this->post(route('pesanan.bayar', $transaction->kode_transaksi), [
            'metode_pembayaran' => 'qris',
        ])->assertRedirect(route('pesanan.show', $transaction->kode_transaksi));

        $buyerNotification = $this->konsumenUser->notifications()->firstOrFail();
        $this->assertSame('ready_for_pickup', $buyerNotification->data['event']);
        $this->assertSame('Pesanan siap diambil', $buyerNotification->data['title']);

        $this->actingAs($this->mitraUser)
            ->post(route('notifications.read', $buyerNotification->id))
            ->assertNotFound();
        $this->assertNull($buyerNotification->fresh()->read_at);

        $this->actingAs($this->konsumenUser)
            ->get(route('home'))
            ->assertSee('bs-notification-bell', false)
            ->assertSee('class="bs-notification-bell__count">1<', false);

        $this->post(route('notifications.read', $buyerNotification->id))
            ->assertRedirect(route('pesanan.index'));
        $this->assertNotNull($buyerNotification->fresh()->read_at);
    }

    public function test_checkout_membatasi_stok_dan_menolak_mitra_belum_terverifikasi(): void
    {
        $this->product->update(['stok' => 1]);
        $this->actingAs($this->konsumenUser)
            ->post(route('pesanan.store'), [
                'product_id' => $this->product->id,
                'jumlah' => 2,
            ])
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(1, $this->product->fresh()->stok);
        $this->assertDatabaseCount('transactions', 0);

        $this->post(route('pesanan.store'), [
            'product_id' => $this->product->id,
            'jumlah' => 1,
        ])->assertSessionHasNoErrors();

        $this->post(route('pesanan.store'), [
            'product_id' => $this->product->id,
            'jumlah' => 1,
        ])->assertSessionHasErrors('product_id');

        $this->assertSame(0, $this->product->fresh()->stok);
        $this->assertDatabaseCount('transactions', 1);

        $mitraPending = MitraProfile::create([
            'nama_usaha' => 'Mitra Belum Aktif',
            'alamat' => 'Jl. Riau',
            'status_verifikasi' => 'pending',
        ]);
        $produkPending = Product::create([
            'mitra_profile_id' => $mitraPending->id,
            'nama_produk' => 'Produk Belum Terverifikasi',
            'kategori' => 'nasi',
            'stok' => 2,
            'harga_asli' => 10000,
            'harga_diskon' => 5000,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => Carbon::now()->addHour(),
            'status' => 'tersedia',
        ]);

        $this->post(route('pesanan.store'), [
            'product_id' => $produkPending->id,
            'jumlah' => 1,
        ])->assertSessionHasErrors('product_id');

        $this->assertSame(2, $produkPending->fresh()->stok);
    }

    public function test_two_buyers_competing_for_the_last_unit_only_create_one_order(): void
    {
        $this->product->update(['stok' => 1]);
        $buyerTwo = User::factory()->create();

        $this->actingAs($this->konsumenUser)
            ->post(route('pesanan.store'), [
                'product_id' => $this->product->id,
                'jumlah' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($buyerTwo)
            ->post(route('pesanan.store'), [
                'product_id' => $this->product->id,
                'jumlah' => 1,
            ])
            ->assertSessionHasErrors('product_id');

        $this->assertSame(0, $this->product->fresh()->stok);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_pembatalan_dan_kedaluwarsa_mengembalikan_stok(): void
    {
        $this->actingAs($this->konsumenUser)->post(route('pesanan.store'), [
            'product_id' => $this->product->id,
            'jumlah' => 2,
        ]);
        $transaction = Transaction::firstOrFail();
        $this->assertSame(3, $this->product->fresh()->stok);

        $this->post(route('pesanan.batalkan', $transaction->kode_transaksi))
            ->assertRedirect(route('pesanan.index'));
        $this->assertSame('failed', $transaction->fresh()->status_bayar);
        $this->assertSame('batal', $transaction->fresh()->status_pengambilan);
        $this->assertSame(5, $this->product->fresh()->stok);

        $this->post(route('pesanan.batalkan', $transaction->kode_transaksi));
        $this->assertSame(5, $this->product->fresh()->stok);

        $this->post(route('pesanan.store'), [
            'product_id' => $this->product->id,
            'jumlah' => 1,
        ]);
        $expiredTransaction = Transaction::where('status_bayar', 'pending')->firstOrFail();
        $this->travel(11)->minutes();

        $this->actingAs($this->konsumenUser)
            ->get(route('pesanan.index'))
            ->assertOk()
            ->assertSee('Kadaluarsa');

        $this->assertSame(0, app(PaymentService::class)->expirePendingTransactions($this->konsumenUser->id));
        $this->assertSame('expired', $expiredTransaction->fresh()->status_bayar);
        $this->assertSame('batal', $expiredTransaction->fresh()->status_pengambilan);
        $this->assertSame(5, $this->product->fresh()->stok);
        $this->travelBack();
    }

    public function test_checkout_retries_when_transaction_code_collides(): void
    {
        $kodeBentrok = 'BS-'.now()->format('Ymd').'-DUP123';
        $this->buatTransaksi($this->product, $kodeBentrok);
        $jumlahKodeDibuat = 0;
        Str::createRandomStringsUsing(function (int $length) use (&$jumlahKodeDibuat) {
            if ($length !== 6) {
                return str_repeat('X', $length);
            }

            return $jumlahKodeDibuat++ === 0 ? 'DUP123' : 'NEW123';
        });

        try {
            $this->actingAs($this->konsumenUser)->post(route('pesanan.store'), [
                'product_id' => $this->product->id,
                'jumlah' => 1,
            ])->assertSessionHasNoErrors();
        } finally {
            Str::createRandomStringsNormally();
        }

        $this->assertDatabaseHas('transactions', [
            'kode_transaksi' => 'BS-'.now()->format('Ymd').'-NEW123',
            'status_bayar' => 'pending',
        ]);
        $this->assertSame(4, $this->product->fresh()->stok);
    }

    public function test_produk_kedaluwarsa_dihilangkan_dari_semua_katalog_publik(): void
    {
        $produkKedaluwarsa = Product::create([
            'mitra_profile_id' => $this->mitra->id,
            'nama_produk' => 'Produk Kadaluwarsa Uji',
            'kategori' => 'nasi',
            'stok' => 1,
            'harga_asli' => 10000,
            'harga_diskon' => 5000,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => Carbon::now()->subMinute(),
            'status' => 'tersedia',
        ]);

        $this->assertTrue(Product::aktif()->whereKey($this->product->id)->exists());
        $this->assertFalse(Product::aktif()->whereKey($produkKedaluwarsa->id)->exists());
        $this->get(route('home'))->assertOk()->assertDontSee($produkKedaluwarsa->nama_produk);
        $this->get(route('katalog'))->assertOk()->assertDontSee($produkKedaluwarsa->nama_produk);

        $this->actingAs($this->konsumenUser)
            ->post(route('pesanan.store'), [
                'product_id' => $produkKedaluwarsa->id,
                'jumlah' => 1,
            ])
            ->assertSessionHasErrors('product_id');
        $this->assertSame(1, $produkKedaluwarsa->fresh()->stok);
    }

    public function test_command_expire_memproses_produk_dan_pembayaran_dalam_satu_jalankan(): void
    {
        $transaction = app(PaymentService::class)->createPendingOrder(
            $this->konsumenUser->id,
            $this->product->id,
            1,
            null
        );
        $produkKedaluwarsa = Product::create([
            'mitra_profile_id' => $this->mitra->id,
            'nama_produk' => 'Produk Lewat Batas',
            'kategori' => 'nasi',
            'stok' => 1,
            'harga_asli' => 10000,
            'harga_diskon' => 5000,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => Carbon::now()->subMinute(),
            'status' => 'tersedia',
        ]);

        $transaksiBerbayar = $this->buatTransaksi($produkKedaluwarsa, 'BS-20261213-HANGUS');
        $this->travel(11)->minutes();

        $this->artisan('bitesavr:expire')
            ->expectsOutput('BiteSavr: 1 produk kadaluarsa, 1 transaksi expired, 1 pesanan hangus.')
            ->assertExitCode(0);

        $this->assertSame('kadaluarsa', $produkKedaluwarsa->fresh()->status);
        $this->assertSame('expired', $transaction->fresh()->status_bayar);
        $this->assertSame('hangus', $transaksiBerbayar->fresh()->status_pengambilan);
        $this->assertSame(5, $this->product->fresh()->stok);
        $this->travelBack();
    }

    public function test_struk_qr_dihasilkan_dari_kode_transaksi_asli(): void
    {
        $transaction = $this->buatTransaksi($this->product, 'BS-20261213-QR1234');
        $qrCode = (new Writer(new ImageRenderer(new RendererStyle(150), new SvgImageBackEnd)))
            ->writeString($transaction->kode_transaksi);

        $this->actingAs($this->konsumenUser)
            ->get(route('pesanan.show', $transaction->kode_transaksi))
            ->assertOk()
            ->assertSee($qrCode, false);
    }

    public function test_struk_hanya_dapat_dilihat_pemilik_mitra_terkait_atau_admin(): void
    {
        $transaction = $this->buatTransaksi($this->product, 'BS-20261213-POLICY');
        $mitraLain = MitraProfile::create([
            'nama_usaha' => 'Mitra Policy Lain',
            'alamat' => 'Jl. Riau',
            'status_verifikasi' => 'verified',
        ]);
        $userMitraLain = User::create([
            'nama' => 'Manager Lain',
            'email' => 'mitra-lain@test.com',
            'password' => bcrypt('password123'),
            'role' => 'mitra_manager',
            'mitra_profile_id' => $mitraLain->id,
        ]);
        $konsumenLain = User::create([
            'nama' => 'Pelanggan Lain',
            'email' => 'pelanggan-lain@test.com',
            'password' => bcrypt('password123'),
            'role' => 'konsumen',
        ]);

        $this->actingAs($this->konsumenUser)
            ->get(route('pesanan.show', $transaction->kode_transaksi))
            ->assertOk();
        $this->actingAs($this->mitraUser)
            ->get(route('pesanan.show', $transaction->kode_transaksi))
            ->assertOk();
        $this->actingAs($this->admin)
            ->get(route('pesanan.show', $transaction->kode_transaksi))
            ->assertOk();
        $this->actingAs($userMitraLain)
            ->get(route('pesanan.show', $transaction->kode_transaksi))
            ->assertForbidden();
        $this->actingAs($konsumenLain)
            ->get(route('pesanan.show', $transaction->kode_transaksi))
            ->assertForbidden();
        $this->actingAs($userMitraLain)
            ->patch(route('mitra.transactions.updateStatus', $transaction), [
                'status_pengambilan' => 'sudah_diambil',
            ])
            ->assertForbidden();
    }

    public function test_mitra_hanya_dapat_mengelola_produk_milik_profilnya(): void
    {
        $mitraLain = MitraProfile::create([
            'nama_usaha' => 'Mitra Produk Lain',
            'alamat' => 'Jl. Riau',
            'status_verifikasi' => 'verified',
        ]);
        $userMitraLain = User::create([
            'nama' => 'Manager Produk Lain',
            'email' => 'mitra-produk-lain@test.com',
            'password' => bcrypt('password123'),
            'role' => 'mitra_manager',
            'mitra_profile_id' => $mitraLain->id,
        ]);

        $this->actingAs($userMitraLain)
            ->get(route('mitra.products.edit', $this->product))
            ->assertForbidden();
    }

    public function test_upload_foto_produk_dan_profil_divalidasi_dan_foto_lama_dibersihkan(): void
    {
        Storage::fake('public');
        $fotoLamaProduk = 'products/foto-lama.jpg';
        Storage::disk('public')->put($fotoLamaProduk, 'foto-lama');
        $this->product->update(['foto' => $fotoLamaProduk]);

        $dataProduk = [
            'nama_produk' => $this->product->nama_produk,
            'kategori' => $this->product->kategori,
            'stok' => $this->product->stok,
            'harga_asli' => $this->product->harga_asli,
            'harga_diskon' => $this->product->harga_diskon,
            'titik_penjemputan' => $this->product->titik_penjemputan,
            'batas_waktu_konsumsi' => Carbon::now()->addHours(2)->format('Y-m-d H:i:s'),
            'status' => 'tersedia',
        ];

        $this->actingAs($this->mitraUser)
            ->put(route('mitra.products.update', $this->product), $dataProduk)
            ->assertRedirect();
        Storage::disk('public')->assertExists($fotoLamaProduk);

        $response = $this->put(route('mitra.products.update', $this->product), [
            ...$dataProduk,
            'foto' => UploadedFile::fake()->image('foto-baru.jpg'),
        ]);
        $response->assertRedirect();
        $fotoBaruProduk = $this->product->fresh()->foto;
        $this->assertNotSame($fotoLamaProduk, $fotoBaruProduk);
        Storage::disk('public')->assertMissing($fotoLamaProduk);
        Storage::disk('public')->assertExists($fotoBaruProduk);
        $this->assertNotSame('foto-baru.jpg', basename($fotoBaruProduk));

        $this->delete(route('mitra.products.destroy', $this->product))->assertRedirect();
        Storage::disk('public')->assertMissing($fotoBaruProduk);

        $fotoLamaProfil = 'mitra/foto-lama.jpg';
        Storage::disk('public')->put($fotoLamaProfil, 'foto-lama');
        $this->mitra->update(['foto_usaha' => $fotoLamaProfil]);
        $this->put(route('mitra.profile.update'), [
            'nama_usaha' => $this->mitra->nama_usaha,
            'alamat' => $this->mitra->alamat,
            'foto_usaha' => UploadedFile::fake()->image('usaha-baru.jpg'),
        ])->assertRedirect();
        $fotoBaruProfil = $this->mitra->fresh()->foto_usaha;
        Storage::disk('public')->assertMissing($fotoLamaProfil);
        Storage::disk('public')->assertExists($fotoBaruProfil);
        $this->assertNotSame('usaha-baru.jpg', basename($fotoBaruProfil));
    }

    public function test_upload_foto_menolak_format_ukuran_dan_dimensi_invalid(): void
    {
        Storage::fake('public');
        $data = [
            'nama_produk' => 'Foto Tidak Valid',
            'kategori' => 'nasi',
            'stok' => 1,
            'harga_asli' => 10000,
            'harga_diskon' => 5000,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => Carbon::now()->addHours(2)->format('Y-m-d H:i:s'),
            'status' => 'tersedia',
        ];

        foreach ([
            UploadedFile::fake()->create('vektor.svg', 20, 'image/svg+xml'),
            UploadedFile::fake()->image('terlalu-besar.jpg')->size(2049),
            UploadedFile::fake()->image('dimensi-besar.jpg', 2049, 2049),
        ] as $foto) {
            $this->actingAs($this->mitraUser)
                ->post(route('mitra.products.store'), [...$data, 'foto' => $foto])
                ->assertSessionHasErrors('foto');
        }
    }

    public function test_kasir_memvalidasi_kepemilikan_dan_konfirmasi_pengambilan_idempoten(): void
    {
        $transaction = $this->buatTransaksi($this->product, 'BS-20261213-VALID1');
        $kasir = $this->actingAs($this->mitraUser);

        $kasir->post(route('mitra.kasir.verifikasi'), [
            'kode_transaksi' => $transaction->kode_transaksi,
        ])->assertOk()
            ->assertSee('VALID')
            ->assertSee('Pelanggan Uji')
            ->assertSee('Nasi Rendang Komplit')
            ->assertSee('2');

        $kasir->post(route('mitra.kasir.konfirmasi'), [
            'kode_transaksi' => $transaction->kode_transaksi,
        ])->assertOk()->assertSee('PENGAMBILAN DIKONFIRMASI');

        $waktuDiambil = $transaction->fresh()->diambil_pada;
        $this->assertNotNull($waktuDiambil);
        $this->assertSame('sudah_diambil', $transaction->fresh()->status_pengambilan);

        $kasir->post(route('mitra.kasir.konfirmasi'), [
            'kode_transaksi' => $transaction->kode_transaksi,
        ])->assertOk()->assertSee('SUDAH DIAMBIL');

        $this->assertSame(
            $waktuDiambil->toISOString(),
            $transaction->fresh()->diambil_pada->toISOString()
        );
    }

    public function test_kasir_menolak_transaksi_mitra_lain_dan_transaksi_belum_dibayar(): void
    {
        $mitraLain = MitraProfile::create([
            'nama_usaha' => 'Warung Mitra Lain',
            'alamat' => 'Jl. Riau',
            'status_verifikasi' => 'verified',
        ]);
        $produkMitraLain = Product::create([
            'mitra_profile_id' => $mitraLain->id,
            'nama_produk' => 'Roti Uji',
            'kategori' => 'roti_kue',
            'stok' => 3,
            'harga_asli' => 10000,
            'harga_diskon' => 5000,
            'titik_penjemputan' => 'Kasir',
            'batas_waktu_konsumsi' => Carbon::now()->addHour(),
            'status' => 'tersedia',
        ]);
        $transaksiMitraLain = $this->buatTransaksi($produkMitraLain, 'BS-20261213-OTHER1');
        $transaksiBelumDibayar = $this->buatTransaksi($this->product, 'BS-20261213-UNPAID', 'pending');
        $kasir = $this->actingAs($this->mitraUser);

        $kasir->post(route('mitra.kasir.verifikasi'), [
            'kode_transaksi' => $transaksiMitraLain->kode_transaksi,
        ])->assertOk()->assertSee('BUKAN MILIK MITRA INI');

        $kasir->post(route('mitra.kasir.konfirmasi'), [
            'kode_transaksi' => $transaksiMitraLain->kode_transaksi,
        ])->assertOk()->assertSee('BUKAN MILIK MITRA INI');

        $kasir->post(route('mitra.kasir.verifikasi'), [
            'kode_transaksi' => 'BS-20261213-MISSING',
        ])->assertOk()->assertSee('TIDAK DITEMUKAN');

        $kasir->post(route('mitra.kasir.verifikasi'), [
            'kode_transaksi' => $transaksiBelumDibayar->kode_transaksi,
        ])->assertOk()->assertSee('BELUM DIBAYAR');

        $kasir->post(route('mitra.kasir.konfirmasi'), [
            'kode_transaksi' => $transaksiBelumDibayar->kode_transaksi,
        ])->assertOk()->assertSee('BELUM DIBAYAR');

        $this->assertSame('belum_diambil', $transaksiBelumDibayar->fresh()->status_pengambilan);
        $this->assertNull($transaksiBelumDibayar->fresh()->diambil_pada);
    }

    public function test_perubahan_status_manual_mencatat_waktu_pengambilan(): void
    {
        $transaction = $this->buatTransaksi($this->product, 'BS-20261213-MANUAL');
        $unpaidTransaction = $this->buatTransaksi($this->product, 'BS-20261213-MANUALU', 'pending');

        $this->actingAs($this->mitraUser)
            ->patch(route('mitra.transactions.updateStatus', $transaction), [
                'status_pengambilan' => 'sudah_diambil',
            ])
            ->assertRedirect();

        $this->assertNotNull($transaction->fresh()->diambil_pada);

        $this->actingAs($this->mitraUser)
            ->patch(route('mitra.transactions.updateStatus', $unpaidTransaction), [
                'status_pengambilan' => 'sudah_diambil',
            ])
            ->assertSessionHas('error');

        $this->assertSame('belum_diambil', $unpaidTransaction->fresh()->status_pengambilan);
        $this->assertNull($unpaidTransaction->fresh()->diambil_pada);
    }

    /**
     * Buat transaksi minimal agar skenario kasir memakai data model sesungguhnya.
     */
    private function buatTransaksi(Product $product, string $code, string $paymentStatus = 'paid'): Transaction
    {
        return Transaction::create([
            'user_id' => $this->konsumenUser->id,
            'product_id' => $product->id,
            'jumlah' => 2,
            'total_harga' => 30000,
            'status_bayar' => $paymentStatus,
            'kode_transaksi' => $code,
            'status_pengambilan' => 'belum_diambil',
        ]);
    }
}
