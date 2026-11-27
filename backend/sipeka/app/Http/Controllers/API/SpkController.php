<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\SpkPeriode;
use App\Services\SpkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpkController extends Controller
{
    /**
     * Hanya mengembalikan snapshot yang sudah otomatis difinalisasi.
     * Tidak ada endpoint untuk menghitung maupun mengubah bobot secara manual.
     */
    public function index(Request $request, SpkService $spk): JsonResponse
    {
        $spk->finalisasiPeriodeYangJatuhTempo();

        $periodeQuery = SpkPeriode::query()->orderByDesc('tahun')->orderByDesc('triwulan');
        if ($request->filled('tahun')) {
            $periodeQuery->where('tahun', (int) $request->tahun);
        }
        if ($request->filled('triwulan')) {
            $periodeQuery->where('triwulan', (int) $request->triwulan);
        }

        $periode = $periodeQuery->first();
        $periodeTersedia = SpkPeriode::query()
            ->orderByDesc('tahun')->orderByDesc('triwulan')
            ->get(['id', 'tahun', 'triwulan', 'tanggal_akhir', 'dihitung_pada']);

        if (!$periode) {
            return response()->json([
                'success' => true,
                'data' => [],
                'periode' => null,
                'periode_tersedia' => $periodeTersedia,
                'message' => 'Belum ada hasil SPK. Hasil tersedia otomatis setelah triwulan berakhir dan data memiliki waktu pelaporan.',
            ]);
        }

        // Snapshot lama yang dibuat sebelum fitur catatan akan dilengkapi saat
        // pertama kali dibuka, tanpa mengubah nilai atau peringkatnya.
        $spk->lengkapiCatatan($periode);

        $hasil = $periode->hasil()->orderBy('peringkat');
        if ($request->filled('bidang')) {
            $hasil->where('nama_bidang', $request->string('bidang')->toString());
        }

        return response()->json([
            'success' => true,
            'periode' => [
                'id' => $periode->id,
                'tahun' => $periode->tahun,
                'triwulan' => $periode->triwulan,
                'tanggal_akhir' => $periode->tanggal_akhir?->toDateString(),
                'dihitung_pada' => $periode->dihitung_pada?->toIso8601String(),
            ],
            'periode_tersedia' => $periodeTersedia,
            'kriteria' => [
                ['kode' => 'C1', 'nama' => 'Capaian realisasi fisik', 'bobot' => SpkService::BOBOT_C1, 'jenis' => 'benefit'],
                ['kode' => 'C2', 'nama' => 'Ketepatan waktu pencapaian target fisik', 'bobot' => SpkService::BOBOT_C2, 'jenis' => 'benefit'],
                ['kode' => 'C3', 'nama' => 'Deviasi realisasi fisik dan anggaran', 'bobot' => SpkService::BOBOT_C3, 'jenis' => 'cost'],
                ['kode' => 'C4', 'nama' => 'Capaian realisasi anggaran', 'bobot' => SpkService::BOBOT_C4, 'jenis' => 'benefit'],
            ],
            'data' => $hasil->get(),
        ]);
    }
}
