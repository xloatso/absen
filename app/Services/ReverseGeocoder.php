<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ReverseGeocoder
{
    public function address(float $latitude, float $longitude): ?string
    {
        if (! config('services.geocoding.enabled', true)) {
            return null;
        }

        $cacheKey = sprintf('geocode:nominatim:%.4F,%.4F', $latitude, $longitude);

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $address = $this->fetchNominatim($latitude, $longitude);

        if ($address !== null) {
            Cache::put($cacheKey, $address, now()->addHours(12));
        }

        return $address;
    }

    private function fetchNominatim(float $latitude, float $longitude): ?string
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => config('app.name', 'AbsenPKL').'/1.0',
            ])
                ->acceptJson()
                ->withoutRedirecting()
                ->connectTimeout(2)
                ->timeout(3)
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'accept-language' => 'id',
                    'zoom' => 18,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $payload = $response->json();

            if (! is_array($payload)) {
                return null;
            }

            return $this->formatAddress($payload);
        } catch (\Throwable) {
            return null;
        }
    }

    private function formatAddress(array $payload): ?string
    {
        $parts = [];
        $address = $payload['address'] ?? null;

        if (is_array($address)) {
            $groups = [
                ['road', 'pedestrian', 'footway', 'amenity', 'building'],
                ['suburb', 'village', 'neighbourhood', 'hamlet', 'city_district'],
                ['city', 'town', 'municipality', 'county'],
            ];

            foreach ($groups as $keys) {
                $value = $this->firstNonEmpty($address, $keys);
                if ($value !== null && ! in_array($value, $parts, true)) {
                    $parts[] = $value;
                }
            }

            if (count($parts) < 3) {
                $state = $this->firstNonEmpty($address, ['state']);
                if ($state !== null && ! in_array($state, $parts, true)) {
                    $parts[] = $state;
                }
            }
        }

        if ($parts !== []) {
            return implode(', ', $parts);
        }

        $displayName = $payload['display_name'] ?? null;

        if (is_string($displayName)) {
            $cleaned = preg_replace('/\s+/', ' ', trim($displayName));

            return $cleaned !== '' ? $cleaned : null;
        }

        return null;
    }

    private function firstNonEmpty(array $source, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $source[$key] ?? null;
            if (is_string($value)) {
                $cleaned = preg_replace('/\s+/', ' ', trim($value));
                if ($cleaned !== '') {
                    return $cleaned;
                }
            }
        }

        return null;
    }
}
