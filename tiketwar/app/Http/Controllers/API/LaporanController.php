<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;

class LaporanController extends Controller
{
    public function index(): JsonResponse
    {
        $jumlahPesanan = Pesanan::count();

        $totalPendapatan = (int) Pesanan::where('status', 'lunas')->sum('total');

        $perStatus = Pesanan::selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status')
            ->map(fn ($jumlah) => (int) $jumlah);

        return response()->json([
            'data' => [
                'jumlah_pesanan' => $jumlahPesanan,
                'total_pendapatan' => $totalPendapatan,
                'per_status' => $perStatus,
            ],
        ]);
    }
}