<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KonserResource;
use App\Models\Konser;
use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class KonserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $konser = Konser::with('promotor')
            ->when($request->query('kota'), fn ($q, $kota) => $q->where('kota', $kota))
            ->get();

        return KonserResource::collection($konser);
    }

    public function show(Konser $konser): KonserResource
    {
        return new KonserResource($konser->load('promotor'));
    }
}