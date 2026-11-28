<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonInterface;
use GdImage;

class ImageGeoTagService
{
    /**
     * Mencetak banner watermark geo-tag (tipe, lokasi, manpower, waktu WIB, koordinat GPS)
     * pada bagian bawah file gambar dan mengembalikan binary gambar hasil proses.
     * Mengembalikan null jika ekstensi GD tidak tersedia atau gambar gagal diproses.
     */
    public function stampFile(
        string $filePath,
        string $typeLabel,
        ?string $locationName,
        string $manpowerName,
        CarbonInterface $capturedAt,
        ?float $latitude,
        ?float $longitude,
        ?string $extension = null,
    ): ?string {
        if (! extension_loaded('gd') || ! is_file($filePath)) {
            return null;
        }

        $rawBinary = file_get_contents($filePath);
        if ($rawBinary === false || $rawBinary === '') {
            return null;
        }

        $detectedExtension = $this->resolveExtension($filePath, $extension);
        if ($detectedExtension === null) {
            return null;
        }

        $image = @imagecreatefromstring($rawBinary);
        if (! $image instanceof GdImage) {
            return null;
        }

        if ($detectedExtension === 'jpeg') {
            $image = $this->normalizeJpegOrientation($image, $filePath);
        }

        imagealphablending($image, true);
        imagesavealpha($image, true);

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width <= 0 || $height <= 0) {
            return null;
        }

        $normalizedType = strtoupper(trim($typeLabel));
        $resolvedLocation = ($locationName !== null && trim($locationName) !== '')
            ? trim($locationName)
            : 'Lokasi tidak ditentukan';
        $resolvedManpower = trim($manpowerName) !== '' ? trim($manpowerName) : 'Manpower';

        $formattedTime = $capturedAt
            ->copy()
            ->timezone('Asia/Jakarta')
            ->translatedFormat('d M Y, H:i:s').' WIB';

        $gpsText = ($latitude !== null && $longitude !== null)
            ? sprintf('GPS: %s, %s', number_format($latitude, 6, '.', ''), number_format($longitude, 6, '.', ''))
            : 'GPS: Tidak tersedia';

        $fontPath = $this->findSystemFont();

        if ($fontPath !== null && function_exists('imagettftext')) {
            $lines = [
                "[{$normalizedType}] • {$resolvedLocation} • {$resolvedManpower}",
                $formattedTime,
                $gpsText,
            ];

            $this->drawTtfWatermark($image, $width, $height, $fontPath, $lines);
        } else {
            $lines = [
                "[{$normalizedType}] | {$resolvedLocation} | {$resolvedManpower}",
                $formattedTime,
                $gpsText,
            ];

            $this->drawFallbackWatermark($image, $width, $height, $lines);
        }

        return $this->encodeImage($image, $detectedExtension);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function drawTtfWatermark(
        GdImage $image,
        int $width,
        int $height,
        string $fontPath,
        array $lines,
    ): void {
        $fontSize = max(11.0, min(26.0, round($width * 0.022, 1)));
        $paddingX = max(14, (int) round($width * 0.025));
        $paddingY = max(10, (int) round($height * 0.018));
        $lineGap = max(6, (int) round($fontSize * 0.45));

        $maxAvailableWidth = max(100, $width - ($paddingX * 2));

        // Perkecil ukuran font jika baris terpanjang masih melebihi lebar gambar
        while ($fontSize > 9.0) {
            $maxLineWidth = 0;
            foreach ($lines as $line) {
                $box = imagettfbbox($fontSize, 0, $fontPath, $line);
                if ($box !== false) {
                    $lineWidth = (int) abs($box[2] - $box[0]);
                    $maxLineWidth = max($maxLineWidth, $lineWidth);
                }
            }

            if ($maxLineWidth <= $maxAvailableWidth) {
                break;
            }

            $fontSize -= 1.0;
        }

        $lineHeight = (int) ceil($fontSize * 1.35);
        $bannerHeight = ($paddingY * 2) + (count($lines) * $lineHeight) + ((count($lines) - 1) * $lineGap);
        $bannerTop = max(0, $height - $bannerHeight);

        $bgColor = imagecolorallocatealpha($image, 15, 23, 42, 42);
        if ($bgColor !== false) {
            imagefilledrectangle($image, 0, $bannerTop, $width, $height, $bgColor);
        }

        $yellow = imagecolorallocate($image, 250, 204, 21) ?: 0;
        $white = imagecolorallocate($image, 255, 255, 255) ?: 0;
        $softYellow = imagecolorallocate($image, 253, 224, 71) ?: $white;

        $colors = [$yellow, $white, $softYellow];

        $currentY = $bannerTop + $paddingY + (int) ceil($fontSize);
        foreach ($lines as $index => $line) {
            $color = $colors[$index] ?? $white;
            imagettftext($image, $fontSize, 0, $paddingX, $currentY, $color, $fontPath, $line);
            $currentY += $lineHeight + $lineGap;
        }
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function drawFallbackWatermark(
        GdImage $image,
        int $width,
        int $height,
        array $lines,
    ): void {
        $font = $width >= 500 ? 5 : 4;
        $charHeight = imagefontheight($font);
        $paddingX = 12;
        $paddingY = 10;
        $lineGap = 5;

        $bannerHeight = ($paddingY * 2) + (count($lines) * $charHeight) + ((count($lines) - 1) * $lineGap);
        $bannerTop = max(0, $height - $bannerHeight);

        $bgColor = imagecolorallocatealpha($image, 15, 23, 42, 42);
        if ($bgColor !== false) {
            imagefilledrectangle($image, 0, $bannerTop, $width, $height, $bgColor);
        }

        $yellow = imagecolorallocate($image, 250, 204, 21) ?: 0;
        $white = imagecolorallocate($image, 255, 255, 255) ?: 0;
        $softYellow = imagecolorallocate($image, 253, 224, 71) ?: $white;
        $colors = [$yellow, $white, $softYellow];

        $currentY = $bannerTop + $paddingY;
        foreach ($lines as $index => $line) {
            $color = $colors[$index] ?? $white;
            $safeLine = $this->toAscii($line);
            imagestring($image, $font, $paddingX, $currentY, $safeLine, $color);
            $currentY += $charHeight + $lineGap;
        }
    }

    private function resolveExtension(string $filePath, ?string $extension): ?string
    {
        $ext = strtolower(trim((string) ($extension ?? pathinfo($filePath, PATHINFO_EXTENSION))));

        return match ($ext) {
            'jpg', 'jpeg' => 'jpeg',
            'png' => 'png',
            'webp' => 'webp',
            default => null,
        };
    }

    private function findSystemFont(): ?string
    {
        $candidates = [
            'C:\\Windows\\Fonts\\arial.ttf',
            'C:\\Windows\\Fonts\\segoeui.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
            '/usr/share/fonts/TTF/DejaVuSans.ttf',
            '/System/Library/Fonts/Supplemental/Arial.ttf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    private function normalizeJpegOrientation(GdImage $image, string $filePath): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($filePath);
        if (! is_array($exif) || ! isset($exif['Orientation'])) {
            return $image;
        }

        $rotated = match ((int) $exif['Orientation']) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => false,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function encodeImage(GdImage $image, string $format): ?string
    {
        ob_start();
        $ok = match ($format) {
            'jpeg' => imagejpeg($image, null, 88),
            'png' => imagepng($image, null, 6),
            'webp' => function_exists('imagewebp') ? imagewebp($image, null, 88) : false,
            default => false,
        };
        $binary = ob_get_clean();

        if (! $ok || ! is_string($binary) || $binary === '') {
            return null;
        }

        return $binary;
    }

    private function toAscii(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

        return is_string($converted) && $converted !== '' ? $converted : $text;
    }
}
