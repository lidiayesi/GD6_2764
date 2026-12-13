<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KonserResource;
use App\Models\Konser;
use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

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

    private function aturan(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'kota' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'integer', 'min:0'],
            'sisa' => ['required', 'integer', 'min:0'],
            'tanggal' => ['required', 'date'],
            'promotor_id' => ['required', 'exists:App\Models\Promotor,id'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $konser = Konser::create($request->validate($this->aturan()));

        return (new KonserResource($konser->load('promotor')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Konser $konser): KonserResource
    {
        $konser->update($request->validate($this->aturan()));

        return new KonserResource($konser->load('promotor'));
    }

    public function destroy(Konser $konser): JsonResponse|Response
    {
        if (Pesanan::where('konser_id', $konser->id)->exists()) {
            return response()->json([
                'message' => 'Konser tidak dapat dihapus karena sudah memiliki pesanan.',
            ], 409);
        }

        $konser->delete();

        return response()->noContent();
    }
}