<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HomeController extends Controller
{
    public function index()
    {
        $featuredProducts = Product::aktif()
            ->select([
                'id',
                'mitra_profile_id',
                'nama_produk',
                'stok',
                'harga_asli',
                'harga_diskon',
                'batas_waktu_konsumsi',
            ])
            ->with('mitraProfile:id,nama_usaha,alamat,koordinat')
            ->whereHas('mitraProfile', fn ($query) => $query->where('status_verifikasi', 'verified'))
            ->orderBy('batas_waktu_konsumsi')
            ->limit(6)
            ->get();
        $mapDeals = $featuredProducts
            ->unique('mitra_profile_id')
            ->map(function (Product $product) {
                $coordinates = $this->validCoordinates($product->mitraProfile?->koordinat);
                if ($coordinates === null) {
                    return null;
                }

                return [
                    'lat' => $coordinates[0],
                    'lng' => $coordinates[1],
                    'merchant' => $product->mitraProfile->nama_usaha,
                    'address' => $product->mitraProfile->alamat,
                    'product' => $product->nama_produk,
                    'price' => (float) $product->harga_diskon,
                ];
            })
            ->filter()
            ->values();

        $stats = Cache::remember('dashboard.home.stats', 60, function () {
            $aggregate = DB::table('transactions')
                ->selectRaw(
                    'COALESCE(SUM(CASE WHEN status_bayar = ? THEN jumlah ELSE 0 END), 0) as paid_portions,
                     COALESCE(SUM(CASE WHEN status_bayar = ? THEN total_harga ELSE 0 END), 0) as paid_total',
                    ['paid', 'paid']
                )
                ->first();

            $portions = (int) $aggregate->paid_portions + 12840;

            return [
                'porsi_terselamatkan' => $portions,
                'kg_terselamatkan' => (int) round($portions * 0.25),
                'hemat_jt' => (int) round(((float) $aggregate->paid_total + 190000000) / 1000000),
            ];
        });

        return view('public.home', compact('featuredProducts', 'stats', 'mapDeals'));
    }

    public function katalog(Request $request)
    {
        $kategori = ['nasi', 'roti_kue', 'seafood', 'minuman', 'mie', 'lainnya'];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:60'],
            'kat' => ['nullable', Rule::in($kategori)],
            'urut' => ['nullable', Rule::in(['berakhir', 'termurah', 'diskon', 'terdekat'])],
            'lat' => ['required_if:urut,terdekat', 'nullable', 'numeric', 'between:-90,90'],
            'lng' => ['required_if:urut,terdekat', 'nullable', 'numeric', 'between:-180,180'],
        ]);
        $filters['q'] = trim($filters['q'] ?? '');
        $filters['urut'] ??= 'berakhir';

        $query = Product::query()
            ->join('mitra_profiles', 'mitra_profiles.id', '=', 'products.mitra_profile_id')
            ->where('mitra_profiles.status_verifikasi', 'verified')
            ->aktif()
            ->select([
                'products.id',
                'products.mitra_profile_id',
                'products.nama_produk',
                'products.kategori',
                'products.stok',
                'products.harga_asli',
                'products.harga_diskon',
                'products.titik_penjemputan',
                'products.deskripsi',
                'products.foto',
                'products.batas_waktu_konsumsi',
            ])
            ->with('mitraProfile:id,nama_usaha,alamat,koordinat');

        if ($filters['q'] !== '') {
            $query->where(function ($search) use ($filters) {
                $search->where('products.nama_produk', 'like', '%'.$filters['q'].'%')
                    ->orWhere('mitra_profiles.nama_usaha', 'like', '%'.$filters['q'].'%');
            });
        }

        $categoryCounts = (clone $query)
            ->reorder()
            ->select('products.kategori')
            ->selectRaw('COUNT(products.id) as total')
            ->groupBy('products.kategori')
            ->pluck('total', 'kategori');

        if (! empty($filters['kat'])) {
            $query->where('products.kategori', $filters['kat']);
        }

        if ($filters['urut'] === 'termurah') {
            $query->orderBy('products.harga_diskon');
        } elseif ($filters['urut'] === 'diskon') {
            $query->orderByRaw('(products.harga_asli - products.harga_diskon) / NULLIF(products.harga_asli, 0) DESC');
        } elseif ($filters['urut'] === 'terdekat') {
            $koordinat = "COALESCE(NULLIF(mitra_profiles.koordinat, ''), '0.5071,101.4478')";
            $pemisah = "INSTR({$koordinat}, ',')";
            $lintang = "CAST(SUBSTR({$koordinat}, 1, {$pemisah} - 1) AS DECIMAL(10,6))";
            $bujur = "CAST(SUBSTR({$koordinat}, {$pemisah} + 1) AS DECIMAL(10,6))";
            $skalaBujur = cos(deg2rad((float) $filters['lat'])) ** 2;

            // Jarak bidang lokal cukup akurat untuk urutan lokasi di sekitar Pekanbaru dan portabel di MySQL/SQLite.
            $query->orderByRaw(
                "(($lintang - ?) * ($lintang - ?) + (($bujur - ?) * ($bujur - ?)) * ?) ASC",
                [$filters['lat'], $filters['lat'], $filters['lng'], $filters['lng'], $skalaBujur]
            );
        } else {
            $query->orderBy('products.batas_waktu_konsumsi');
        }

        $products = $query->orderBy('products.id')->paginate(12)->withQueryString();
        $catalogStats = (array) DB::table('products')
            ->join('mitra_profiles', 'mitra_profiles.id', '=', 'products.mitra_profile_id')
            ->where('mitra_profiles.status_verifikasi', 'verified')
            ->where('products.status', 'tersedia')
            ->where('products.stok', '>', 0)
            ->where('products.batas_waktu_konsumsi', '>', now())
            ->selectRaw(
                'COUNT(products.id) as deals,
                 COALESCE(MAX(ROUND(100 * (products.harga_asli - products.harga_diskon) / NULLIF(products.harga_asli, 0))), 0) as max_discount,
                 COUNT(DISTINCT products.mitra_profile_id) as mitra_count'
            )
            ->first();

        $productsJson = $products->getCollection()->map(function (Product $product) {
            $coordinates = $this->validCoordinates($product->mitraProfile?->koordinat);
            [$latitude, $longitude] = $coordinates ?? [0.5071, 101.4478];

            return [
                'm' => [
                    $product->mitraProfile?->nama_usaha ?? 'Mitra BiteSavr',
                    $product->mitraProfile?->alamat ?? 'Pekanbaru',
                    $latitude,
                    $longitude,
                ],
                'coordinates_valid' => $coordinates !== null,
                'id' => $product->id,
                'nama' => $product->nama_produk,
                'kategori' => $product->kategori ?: 'lainnya',
                'stok' => $product->stok,
                'asli' => (float) $product->harga_asli,
                'diskon' => (float) $product->harga_diskon,
                'jemput' => $product->titik_penjemputan,
                'menit' => max(1, (int) now()->diffInMinutes($product->batas_waktu_konsumsi, false)),
                'foto' => $product->foto ? asset('storage/'.$product->foto) : null,
            ];
        });
        $mapDeals = $productsJson
            ->filter(fn (array $product) => $product['coordinates_valid'])
            ->map(fn (array $product) => [
                'lat' => $product['m'][2],
                'lng' => $product['m'][3],
                'merchant' => $product['m'][0],
                'address' => $product['m'][1],
                'product' => $product['nama'],
                'price' => $product['diskon'],
            ])
            ->values();

        if ($request->expectsJson()) {
            return response()->json([
                'products' => $productsJson->values(),
                'mapDeals' => $mapDeals,
                'categoryCounts' => $categoryCounts->toArray(),
                'pagination' => [
                    'total' => $products->total(),
                    'currentPage' => $products->currentPage(),
                    'lastPage' => $products->lastPage(),
                ],
                'filters' => [
                    'q' => $filters['q'],
                    'k' => $filters['kat'] ?? '',
                    'u' => $filters['urut'],
                    'pos' => isset($filters['lat'], $filters['lng']),
                ],
                'position' => [(float) ($filters['lat'] ?? 0.5071), (float) ($filters['lng'] ?? 101.4478)],
            ]);
        }

        $categories = [
            'nasi' => 'Nasi & Lauk',
            'roti_kue' => 'Roti & Kue',
            'seafood' => 'Seafood',
            'minuman' => 'Minuman',
            'mie' => 'Mie & Pasta',
            'lainnya' => 'Lainnya',
        ];

        return view('public.katalog', compact('products', 'productsJson', 'mapDeals', 'catalogStats', 'categoryCounts', 'categories', 'filters'));
    }

    /**
     * Abaikan koordinat yang kosong atau berada di luar rentang lintang dan bujur.
     */
    private function validCoordinates(?string $coordinates): ?array
    {
        $parts = array_map('trim', explode(',', $coordinates ?? ''));
        if (count($parts) !== 2 || ! is_numeric($parts[0]) || ! is_numeric($parts[1])) {
            return null;
        }

        $latitude = (float) $parts[0];
        $longitude = (float) $parts[1];

        return abs($latitude) <= 90 && abs($longitude) <= 180
            ? [$latitude, $longitude]
            : null;
    }
}
