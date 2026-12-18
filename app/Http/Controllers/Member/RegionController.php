<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RegionController extends Controller
{
    public function provinces(): JsonResponse
    {
        return $this->fetch('provinces.json');
    }

    public function regencies(string $province): JsonResponse
    {
        abort_unless((bool) preg_match('/^\d{2}$/', $province), 404);

        return $this->fetch("regencies/{$province}.json");
    }

    public function districts(string $regency): JsonResponse
    {
        abort_unless((bool) preg_match('/^\d{2}\.\d{2}$/', $regency), 404);

        return $this->fetch("districts/{$regency}.json");
    }

    public function villages(string $district): JsonResponse
    {
        abort_unless((bool) preg_match('/^\d{2}\.\d{2}\.\d{2}$/', $district), 404);

        return $this->fetch("villages/{$district}.json");
    }

    public function postalCode(string $postalCode): JsonResponse
    {
        abort_unless((bool) preg_match('/^\d{5}$/', $postalCode), 404);

        return $this->fetch("postal-codes/{$postalCode}.json");
    }

    private function fetch(string $path): JsonResponse
    {
        $baseUrl = rtrim(config('services.indonesia_regions.url'), '/');

        try {
            $data = Cache::remember(
                "indonesia-regions:{$path}",
                now()->addDay(),
                fn () => Http::acceptJson()
                    ->timeout(10)
                    ->retry(2, 200)
                    ->get("{$baseUrl}/{$path}")
                    ->throw()
                    ->json('data', [])
            );

            return response()->json(['data' => $data]);
        } catch (RequestException $exception) {
            if ($exception->response->notFound()) {
                return response()->json(['data' => []]);
            }

            return response()->json([
                'message' => 'Data wilayah sedang tidak dapat dimuat. Silakan coba kembali.',
            ], 503);
        } catch (ConnectionException) {
            return response()->json([
                'message' => 'Data wilayah sedang tidak dapat dimuat. Silakan coba kembali.',
            ], 503);
        }
    }
}
