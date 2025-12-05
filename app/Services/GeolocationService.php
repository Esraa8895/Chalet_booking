<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeolocationService
{
  public static function getCoordinatesFromLocation($location)
{
 $url = 'https://nominatim.openstreetmap.org/search';

        $response = Http::withHeaders([
    'User-Agent' => 'LaravelApp/1.0 (shehabesraa03@gmail.com)'
])->get($url, [
    'q' => $location,
    'format' => 'json',
    'limit' => 1,
]);

        if ($response->successful() && count($response->json()) > 0) {
            $data = $response->json()[0];
            return [
                'latitude' => $data['lat'],
                'longitude' => $data['lon'],
            ];
        }

        return null;
    }

}
