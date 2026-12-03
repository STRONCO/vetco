<?php

namespace App\Core\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaOptimizerService
{
    private const MAX_DIMENSION = 1920;

    private const WEBP_QUALITY = 82;

    /**
     * Almacena un archivo en disco privado. Si es imagen (JPG/PNG/WEBP) y GD+WebP está disponible:
     * - Corrige orientación EXIF (fotos de celular)
     * - Redimensiona proporcionalmente a máx. 1920 px
     * - Convierte a WebP (calidad 82%) eliminando metadatos GPS/EXIF
     *
     * @return array{file_path: string, original_name: string, mime_type: string, file_size: int, optimized: bool}
     */
    public function storeOptimized(UploadedFile $file, string $directory, string $disk = 'private'): array
    {
        $mime = strtolower((string) ($file->getMimeType() ?: 'application/octet-stream'));
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: 'bin'));

        if ($this->shouldOptimizeImage($mime, $ext)) {
            $webpBinary = $this->convertToWebp($file->getRealPath() ?: '', $mime);
            if ($webpBinary !== null) {
                $storedPath = trim($directory, '/').'/'.Str::uuid().'.webp';
                Storage::disk($disk)->put($storedPath, $webpBinary);

                $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'imagen';

                return [
                    'file_path' => $storedPath,
                    'original_name' => $baseName.'.webp',
                    'mime_type' => 'image/webp',
                    'file_size' => strlen($webpBinary),
                    'optimized' => true,
                ];
            }
        }

        $storedName = Str::uuid().'.'.$ext;
        $storedPath = $file->storeAs(trim($directory, '/'), $storedName, $disk);

        if ($storedPath === false || $storedPath === '') {
            throw new \RuntimeException('No se pudo almacenar el archivo en el servidor. Verifica permisos de almacenamiento.');
        }

        return [
            'file_path' => (string) $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $mime,
            'file_size' => (int) $file->getSize(),
            'optimized' => false,
        ];
    }

    /**
     * Convierte una imagen subida (PNG/JPG/WEBP) a un grabado cuadrado 480x480 WebP sobre fondo negro puro (#000000)
     * y la guarda en public/images/species/custom/clinic-{clinicId}/.
     *
     * Devuelve la ruta relativa a public/ (ej. "images/species/custom/clinic-1/golden-retriever-a1b2c3.webp").
     */
    public function storeSpeciesEngraving(UploadedFile $file, int $clinicId, string $slug, int $size = 480): string
    {
        $safeSlug = Str::slug($slug) ?: 'variante';
        $relativeDir = "images/species/custom/clinic-{$clinicId}";
        $absoluteDir = public_path($relativeDir);

        if (! is_dir($absoluteDir)) {
            @mkdir($absoluteDir, 0755, true);
        }

        $mime = strtolower((string) ($file->getMimeType() ?: ''));
        $realPath = $file->getRealPath() ?: '';
        $hash = Str::lower(Str::random(8));

        if ($realPath !== '' && is_file($realPath) && extension_loaded('gd') && function_exists('imagewebp')) {
            $source = match (true) {
                str_contains($mime, 'jpeg') || str_contains($mime, 'jpg') => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($realPath) : false,
                str_contains($mime, 'png') => function_exists('imagecreatefrompng') ? @imagecreatefrompng($realPath) : false,
                str_contains($mime, 'webp') => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
                default => @imagecreatefromstring((string) @file_get_contents($realPath)),
            };

            if ($source !== false) {
                if (! imageistruecolor($source) && function_exists('imagepalettetotruecolor')) {
                    imagepalettetotruecolor($source);
                }

                $srcW = max(1, imagesx($source));
                $srcH = max(1, imagesy($source));

                $canvas = imagecreatetruecolor($size, $size);
                if ($canvas !== false) {
                    $black = imagecolorallocate($canvas, 0, 0, 0);
                    imagefilledrectangle($canvas, 0, 0, $size, $size, $black);

                    $scale = min($size / $srcW, $size / $srcH);
                    $dstW = max(1, (int) round($srcW * $scale));
                    $dstH = max(1, (int) round($srcH * $scale));
                    $dstX = (int) floor(($size - $dstW) / 2);
                    $dstY = (int) floor(($size - $dstH) / 2);

                    imagecopyresampled($canvas, $source, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);

                    $filename = "{$safeSlug}-{$hash}.webp";
                    $absolutePath = $absoluteDir.DIRECTORY_SEPARATOR.$filename;

                    if (@imagewebp($canvas, $absolutePath, self::WEBP_QUALITY) && is_file($absolutePath)) {
                        return "{$relativeDir}/{$filename}";
                    }
                }
            }
        }

        // Respaldo si GD no está disponible en algún entorno
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: 'webp'));
        if (! in_array($ext, ['webp', 'png', 'jpg', 'jpeg'], true)) {
            $ext = 'webp';
        }
        $filename = "{$safeSlug}-{$hash}.{$ext}";
        $file->move($absoluteDir, $filename);

        return "{$relativeDir}/{$filename}";
    }

    /**
     * Elimina físicamente un grabado personalizado en public/images/species/custom/.
     */
    public function deletePublicSpeciesEngraving(?string $relativePath): void
    {
        $clean = ltrim((string) $relativePath, '/');
        if ($clean === '' || ! str_starts_with($clean, 'images/species/custom/')) {
            return;
        }

        $absolute = public_path($clean);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    private function shouldOptimizeImage(string $mime, string $ext): bool
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return false;
        }

        return in_array($mime, ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'], true)
            || in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    private function convertToWebp(string $realPath, string $mime): ?string
    {
        if ($realPath === '' || ! is_file($realPath)) {
            return null;
        }

        $image = match (true) {
            str_contains($mime, 'jpeg') || str_contains($mime, 'jpg') => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($realPath) : false,
            str_contains($mime, 'png') => function_exists('imagecreatefrompng') ? @imagecreatefrompng($realPath) : false,
            str_contains($mime, 'webp') => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            default => @imagecreatefromstring((string) @file_get_contents($realPath)),
        };

        if ($image === false) {
            return null;
        }

        // Auto-rotación EXIF para fotografías tomadas desde celular
        if ((str_contains($mime, 'jpeg') || str_contains($mime, 'jpg')) && function_exists('exif_read_data')) {
            $exif = @exif_read_data($realPath);
            $orientation = (int) ($exif['Orientation'] ?? 1);
            $rotated = match ($orientation) {
                3 => @imagerotate($image, 180, 0),
                6 => @imagerotate($image, -90, 0),
                8 => @imagerotate($image, 90, 0),
                default => false,
            };
            if ($rotated !== false) {
                $image = $rotated;
            }
        }

        // Convertir imágenes con paleta (ej. PNG-8) a truecolor para compatibilidad con WebP
        if (! imageistruecolor($image) && function_exists('imagepalettetotruecolor')) {
            imagepalettetotruecolor($image);
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            $ratio = min(self::MAX_DIMENSION / $width, self::MAX_DIMENSION / $height);
            $newW = max(1, (int) round($width * $ratio));
            $newH = max(1, (int) round($height * $ratio));

            $resized = imagecreatetruecolor($newW, $newH);
            if ($resized !== false) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
                imagecopyresampled($resized, $image, 0, 0, 0, 0, $newW, $newH, $width, $height);
                $image = $resized;
            }
        } else {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        ob_start();
        $ok = @imagewebp($image, null, self::WEBP_QUALITY);
        $binary = ob_get_clean();
        unset($image);

        if (! $ok || ! is_string($binary) || $binary === '') {
            return null;
        }

        return $binary;
    }
}
