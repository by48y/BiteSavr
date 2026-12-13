<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\OptimizedImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Product::class, 'product');
    }

    private function getMitra()
    {
        return Auth::user()->mitraProfile()->first() ?? abort(403);
    }

    public function index(Request $request)
    {
        $mitra = $this->getMitra();
        $query = $mitra->products();

        if ($request->filled('search')) {
            $query->where('nama_produk', 'like', '%'.$request->search.'%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $products = $query->latest()->paginate(10)->withQueryString();

        return view('mitra.products.index', compact('products', 'mitra'));
    }

    public function create()
    {
        return view('mitra.products.create');
    }

    public function store(Request $request)
    {
        $mitra = $this->getMitra();

        $data = $request->validate([
            'nama_produk' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'in:nasi,roti_kue,seafood,minuman,mie,lainnya'],
            'stok' => ['required', 'integer', 'min:1'],
            'harga_asli' => ['required', 'numeric', 'min:0'],
            'harga_diskon' => ['required', 'numeric', 'min:0', 'lt:harga_asli'],
            'titik_penjemputan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'batas_waktu_konsumsi' => ['required', 'date', 'after:now'],
            'status' => ['required', 'in:tersedia,habis,kadaluarsa,nonaktif'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = app(OptimizedImageStorage::class)->storeWebp($request->file('foto'), 'products');
        }

        $mitra->products()->create($data);

        return redirect()->route('mitra.products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        return view('mitra.products.edit', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'nama_produk' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'in:nasi,roti_kue,seafood,minuman,mie,lainnya'],
            'stok' => ['required', 'integer', 'min:0'],
            'harga_asli' => ['required', 'numeric', 'min:0'],
            'harga_diskon' => ['required', 'numeric', 'min:0', 'lt:harga_asli'],
            'titik_penjemputan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'batas_waktu_konsumsi' => ['required', 'date'],
            'status' => ['required', 'in:tersedia,habis,kadaluarsa,nonaktif'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
        ]);

        $fotoLama = $product->foto;
        if ($request->hasFile('foto')) {
            $data['foto'] = app(OptimizedImageStorage::class)->storeWebp($request->file('foto'), 'products');
        }

        $product->update($data);
        if (isset($data['foto'])) {
            $this->hapusFoto($fotoLama);
        }

        return redirect()->route('mitra.products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $foto = $product->foto;
        $product->delete();
        $this->hapusFoto($foto);

        return redirect()->route('mitra.products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }

    /**
     * Hapus foto lama setelah perubahan data berhasil dan catat bila disk gagal.
     */
    private function hapusFoto(?string $path): void
    {
        $disk = Storage::disk('public');
        if ($path && $disk->exists($path) && ! $disk->delete($path)) {
            Log::warning('Foto produk lama tidak dapat dihapus.', ['path' => $path]);
        }
    }
}
