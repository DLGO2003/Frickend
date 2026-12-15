<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\MediaItem;
use Illuminate\Support\Facades\Http;

/**
 * Extrae el color dominante de una carátula para el efecto Ambient Glow.
 *
 * Algoritmo: reescala a 24x24, cuantiza los píxeles en buckets de 12 bits,
 * descarta buckets casi grises o demasiado oscuros/claros y devuelve el más
 * frecuente como color hexadecimal. Sin GD o sin imagen válida, devuelve el
 * color de respaldo del sistema.
 */
final class DominantColorService
{
    public const string DEFAULT_COLOR = MediaItem::DEFAULT_GLOW_COLOR;

    private const int SAMPLE_SIZE = 24;

    private const int MIN_CHANNEL_BRIGHTNESS = 40;

    private const int MAX_CHANNEL_BRIGHTNESS = 235;

    private const float MIN_SATURATION = 0.18;

    public function fromImageUrl(?string $imageUrl): string
    {
        if ($imageUrl === null || $imageUrl === '' || ! extension_loaded('gd')) {
            return self::DEFAULT_COLOR;
        }

        try {
            $response = Http::timeout(3)->get($imageUrl);
        } catch (\Throwable) {
            return self::DEFAULT_COLOR;
        }

        if ($response->failed()) {
            return self::DEFAULT_COLOR;
        }

        return $this->fromBinaryString((string) $response->body());
    }

    public function fromBinaryString(string $binary): string
    {
        if ($binary === '' || ! extension_loaded('gd')) {
            return self::DEFAULT_COLOR;
        }

        $image = @imagecreatefromstring($binary);

        if ($image === false) {
            return self::DEFAULT_COLOR;
        }

        try {
            return $this->extract($image) ?? self::DEFAULT_COLOR;
        } finally {
            imagedestroy($image);
        }
    }

    private function extract(\GdImage $image): ?string
    {
        $scaled = imagescale($image, self::SAMPLE_SIZE, self::SAMPLE_SIZE);

        if ($scaled === false) {
            return null;
        }

        /** @var array<string, array{count: int, r: int, g: int, b: int}> $buckets */
        $buckets = [];
        /** @var array<string, array{count: int, r: int, g: int, b: int}> $fallbackBuckets */
        $fallbackBuckets = [];

        for ($y = 0; $y < self::SAMPLE_SIZE; $y++) {
            for ($x = 0; $x < self::SAMPLE_SIZE; $x++) {
                $rgb = imagecolorat($scaled, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                $key = sprintf('%d_%d_%d', $r >> 4, $g >> 4, $b >> 4);

                if (! isset($fallbackBuckets[$key])) {
                    $fallbackBuckets[$key] = ['count' => 0, 'r' => 0, 'g' => 0, 'b' => 0];
                }

                $fallbackBuckets[$key]['count']++;
                $fallbackBuckets[$key]['r'] += $r;
                $fallbackBuckets[$key]['g'] += $g;
                $fallbackBuckets[$key]['b'] += $b;

                $max = max($r, $g, $b);
                $min = min($r, $g, $b);
                $saturation = $max > 0 ? ($max - $min) / $max : 0.0;

                if ($max < self::MIN_CHANNEL_BRIGHTNESS
                    || $max > self::MAX_CHANNEL_BRIGHTNESS
                    || $saturation < self::MIN_SATURATION
                ) {
                    continue;
                }

                if (! isset($buckets[$key])) {
                    $buckets[$key] = ['count' => 0, 'r' => 0, 'g' => 0, 'b' => 0];
                }

                $buckets[$key]['count']++;
                $buckets[$key]['r'] += $r;
                $buckets[$key]['g'] += $g;
                $buckets[$key]['b'] += $b;
            }
        }

        imagedestroy($scaled);

        $winner = $this->mostFrequent($buckets) ?? $this->mostFrequent($fallbackBuckets);

        if ($winner === null) {
            return null;
        }

        return sprintf(
            '#%02x%02x%02x',
            (int) round($winner['r'] / $winner['count']),
            (int) round($winner['g'] / $winner['count']),
            (int) round($winner['b'] / $winner['count']),
        );
    }

    /**
     * @param  array<string, array{count: int, r: int, g: int, b: int}>  $buckets
     * @return array{count: int, r: int, g: int, b: int}|null
     */
    private function mostFrequent(array $buckets): ?array
    {
        $winner = null;

        foreach ($buckets as $bucket) {
            if ($winner === null || $bucket['count'] > $winner['count']) {
                $winner = $bucket;
            }
        }

        return $winner;
    }
}
