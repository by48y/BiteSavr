<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Rules\Coordinates;
use App\Services\OptimizedImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit()
    {
        $mitra = Auth::user()->mitraProfile()->first() ?? abort(403);

        return view('mitra.profile.edit', compact('mitra'));
    }

    public function update(Request $request)
    {
        $mitra = Auth::user()->mitraProfile()->first() ?? abort(403);

        $data = $request->validate([
            'nama_usaha' => ['required', 'string', 'max:150'],
            'alamat' => ['required', 'string'],
            'no_telepon' => ['nullable', 'string', 'max:20'],
            'email_usaha' => ['nullable', 'email', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'jam_operasional' => ['nullable', 'string', 'max:100'],
            'koordinat' => ['nullable', 'string', 'max:100', new Coordinates],
            'foto_usaha' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
        ]);

        $fotoLama = $mitra->foto_usaha;
        if ($request->hasFile('foto_usaha')) {
            $data['foto_usaha'] = app(OptimizedImageStorage::class)->storeWebp($request->file('foto_usaha'), 'mitra');
        }

        $mitra->update($data);
        if (isset($data['foto_usaha'])) {
            $disk = Storage::disk('public');
            if ($fotoLama && $disk->exists($fotoLama) && ! $disk->delete($fotoLama)) {
                Log::warning('Foto usaha lama tidak dapat dihapus.', ['path' => $fotoLama]);
            }
        }

        return redirect()->route('mitra.profile.edit')
            ->with('success', 'Profil usaha berhasil diperbarui.');
    }
}
