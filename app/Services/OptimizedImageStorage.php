<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class OptimizedImageStorage
{
    public function storeWebp(UploadedFile $file, string $directory): string
    {
        $contents = file_get_contents($file->getRealPath());
        if ($contents === false || ! function_exists('imagewebp')) {
            throw new RuntimeException('GD dengan dukungan WebP diperlukan untuk mengoptimalkan foto.');
        }

        $source = imagecreatefromstring($contents);
        if ($source === false) {
            throw new RuntimeException('Foto tidak dapat dibaca untuk dikonversi.');
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = min(1, 1200 / max($sourceWidth, $sourceHeight));
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $resized = imagecreatetruecolor($width, $height);

        if ($resized === false) {
            imagedestroy($source);
            throw new RuntimeException('Ruang gambar tidak dapat dibuat.');
        }

        // Pertahankan transparansi PNG/WebP saat gambar diperkecil.
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
        imagecopyresampled($resized, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        ob_start();
        $encoded = imagewebp($resized, null, 82);
        $webp = ob_get_clean();
        imagedestroy($source);
        imagedestroy($resized);

        if (! $encoded || $webp === false) {
            throw new RuntimeException('Foto gagal dikonversi ke WebP.');
        }

        $path = trim($directory, '/').'/'.Str::random(40).'.webp';
        if (! Storage::disk('public')->put($path, $webp)) {
            throw new RuntimeException('Foto WebP gagal disimpan.');
        }

        return $path;
    }
}
