<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Http;

use Digitalku\Modules\Shipping\Regions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Public JSON list of regions for address forms: /wilayah (provinces) or /wilayah?induk=32 (children). */
class RegionController
{
    public function __invoke(Request $request, Regions $regions): JsonResponse
    {
        $induk = $request->query('induk');
        $induk = is_string($induk) && preg_match('/^\d{2}(\.\d{2}){0,1}$/', $induk) === 1 ? $induk : null;
        $items = collect($regions->children($induk))->map(fn (string $nama, string $kode) => ['kode' => $kode, 'nama' => $nama])->values();

        return response()->json(['data' => $items])->setPublic()->setMaxAge(86400);
    }
}
