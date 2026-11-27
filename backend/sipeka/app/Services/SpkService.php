<?php

namespace App\Services;

use App\Models\Bidang;
use App\Models\Kegiatan;
use App\Models\RealisasiFisik;
use App\Models\SpkHasil;
use App\Models\SpkPeriode;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menghasilkan snapshot SAW untuk bidang/seksi setelah triwulan selesai.
 * Bobot adalah ketetapan sistem, bukan data yang dapat diubah pengguna.
 */
class SpkService
{
    public const BOBOT_C1 = 0.35;
    public const BOBOT_C2 = 0.30;
    public const BOBOT_C3 = 0.20;
    public const BOBOT_C4 = 0.15;

    /** Finalisasi semua periode yang sudah berakhir dan belum memiliki snapshot. */
    public function finalisasiPeriodeYangJatuhTempo(): void
    {
        $hariIni = now('Asia/Makassar')->startOfDay();
        $tahunTersedia = Kegiatan::query()->distinct()->orderBy('tahun')->pluck('tahun');

        foreach ($tahunTersedia as $tahun) {
            for ($triwulan = 1; $triwulan <= 4; $triwulan++) {
                $tanggalAkhir = $this->tanggalAkhir((int) $tahun, $triwulan);
                if ($tanggalAkhir->lt($hariIni)) {
                    $this->finalisasi((int) $tahun, $triwulan);
                }
            }
        }
    }

    /**
     * Membuat satu snapshot. Periode yang sudah ada tidak pernah dihitung ulang.
     * Mengembalikan null jika ada data lama tanpa waktu pelaporan.
     */
    public function finalisasi(int $tahun, int $triwulan): ?SpkPeriode
    {
        if (SpkPeriode::where('tahun', $tahun)->where('triwulan', $triwulan)->exists()) {
            return SpkPeriode::where('tahun', $tahun)->where('triwulan', $triwulan)->first();
        }

        $tanggalAkhir = $this->tanggalAkhir($tahun, $triwulan);
        $bulanAkhir = $triwulan * 3;

        // Pilihan bisnis: tanpa jejak waktu input fisik, C2 tidak sah dan
        // periode tersebut tidak ditampilkan sebagai hasil SPK.
        $memilikiDataLama = RealisasiFisik::query()
            ->join('kegiatan', 'kegiatan.id', '=', 'realisasi_fisik.kegiatan_id')
            ->where('kegiatan.tahun', $tahun)
            ->where('realisasi_fisik.bulan', '<=', $bulanAkhir)
            ->whereNull('realisasi_fisik.dilaporkan_pada')
            ->exists();

        if ($memilikiDataLama) {
            return null;
        }

        $namaBidang = Kegiatan::query()
            ->where('tahun', $tahun)
            ->whereNotNull('bidang')
            ->where('bidang', '!=', '')
            ->distinct()
            ->orderBy('bidang')
            ->pluck('bidang');

        $alternatif = $namaBidang->map(function (string $nama) use ($tahun, $bulanAkhir, $tanggalAkhir) {
            return $this->nilaiBidang($nama, $tahun, $bulanAkhir, $tanggalAkhir);
        })->filter()->values();

        if ($alternatif->isEmpty()) {
            return null;
        }

        return DB::transaction(function () use ($tahun, $triwulan, $tanggalAkhir, $alternatif) {
            $periode = SpkPeriode::create([
                'tahun' => $tahun,
                'triwulan' => $triwulan,
                'tanggal_akhir' => $tanggalAkhir->toDateString(),
                'dihitung_pada' => now('Asia/Makassar'),
            ]);

            $maksC1 = max(0.000001, (float) $alternatif->max('nilai_c1'));
            $maksC2 = max(0.000001, (float) $alternatif->max('nilai_c2'));
            $maksC4 = max(0.000001, (float) $alternatif->max('nilai_c4'));
            $minC3 = (float) $alternatif->min('nilai_c3');

            $hasil = $alternatif->map(function (array $item) use ($maksC1, $maksC2, $maksC4, $minC3) {
                $item['normalisasi_c1'] = $item['nilai_c1'] / $maksC1;
                $item['normalisasi_c2'] = $item['nilai_c2'] / $maksC2;
                $item['normalisasi_c3'] = $item['nilai_c3'] == 0.0
                    ? 1.0
                    : $minC3 / $item['nilai_c3'];
                $item['normalisasi_c4'] = $item['nilai_c4'] / $maksC4;
                $item['skor_akhir'] = (
                    $item['normalisasi_c1'] * self::BOBOT_C1 +
                    $item['normalisasi_c2'] * self::BOBOT_C2 +
                    $item['normalisasi_c3'] * self::BOBOT_C3 +
                    $item['normalisasi_c4'] * self::BOBOT_C4
                );
                $item['kategori'] = $this->kategori($item['skor_akhir']);

                return $item;
            })->sortByDesc('skor_akhir')->values();

            foreach ($hasil as $index => $item) {
                SpkHasil::create([
                    'spk_periode_id' => $periode->id,
                    'bidang_id' => Bidang::where('nama', $item['nama_bidang'])->value('id'),
                    'nama_bidang' => $item['nama_bidang'],
                    'nilai_c1' => $item['nilai_c1'], 'nilai_c2' => $item['nilai_c2'],
                    'nilai_c3' => $item['nilai_c3'], 'nilai_c4' => $item['nilai_c4'],
                    'normalisasi_c1' => $item['normalisasi_c1'],
                    'normalisasi_c2' => $item['normalisasi_c2'],
                    'normalisasi_c3' => $item['normalisasi_c3'],
                    'normalisasi_c4' => $item['normalisasi_c4'],
                    'bobot_c1' => self::BOBOT_C1, 'bobot_c2' => self::BOBOT_C2,
                    'bobot_c3' => self::BOBOT_C3, 'bobot_c4' => self::BOBOT_C4,
                    'skor_akhir' => $item['skor_akhir'],
                    'peringkat' => $index + 1,
                    'kategori' => $item['kategori'],
                ]);
            }

            $this->lengkapiCatatan($periode);

            return $periode;
        });
    }

    /**
     * Menyimpan penjelasan singkat yang seluruhnya berasal dari data snapshot.
     * Catatan tidak mengubah nilai, bobot, maupun peringkat.
     */
    public function lengkapiCatatan(SpkPeriode $periode): void
    {
        $hasil = $periode->hasil()->orderBy('peringkat')->get();
        if ($hasil->isEmpty()) {
            return;
        }

        $jumlahBidang = $hasil->count();
        $peringkatKriteria = [
            'c1' => $hasil->sortByDesc('nilai_c1')->values()->pluck('id')->flip(),
            'c2' => $hasil->sortByDesc('nilai_c2')->values()->pluck('id')->flip(),
            'c3' => $hasil->sortBy('nilai_c3')->values()->pluck('id')->flip(),
            'c4' => $hasil->sortByDesc('nilai_c4')->values()->pluck('id')->flip(),
        ];

        foreach ($hasil as $item) {
            if (filled($item->catatan_otomatis)) {
                continue;
            }

            $kontribusi = collect([
                ['kode' => 'C1', 'nilai' => $item->nilai_c1, 'normalisasi' => $item->normalisasi_c1, 'bobot' => $item->bobot_c1, 'peringkat' => $peringkatKriteria['c1'][$item->id] + 1, 'label' => 'capaian realisasi fisik', 'satuan' => '%'],
                ['kode' => 'C2', 'nilai' => $item->nilai_c2, 'normalisasi' => $item->normalisasi_c2, 'bobot' => $item->bobot_c2, 'peringkat' => $peringkatKriteria['c2'][$item->id] + 1, 'label' => 'ketepatan pencapaian target fisik', 'satuan' => 'poin'],
                ['kode' => 'C3', 'nilai' => $item->nilai_c3, 'normalisasi' => $item->normalisasi_c3, 'bobot' => $item->bobot_c3, 'peringkat' => $peringkatKriteria['c3'][$item->id] + 1, 'label' => 'deviasi fisik dan anggaran', 'satuan' => '%'],
                ['kode' => 'C4', 'nilai' => $item->nilai_c4, 'normalisasi' => $item->normalisasi_c4, 'bobot' => $item->bobot_c4, 'peringkat' => $peringkatKriteria['c4'][$item->id] + 1, 'label' => 'capaian realisasi anggaran', 'satuan' => '%'],
            ])->map(function (array $faktor) {
                $faktor['kontribusi'] = $faktor['normalisasi'] * $faktor['bobot'];
                return $faktor;
            })->sortByDesc('kontribusi')->take(2)->values();

            $faktorUtama = $kontribusi->map(function (array $faktor) use ($jumlahBidang) {
                return sprintf(
                    '%s berupa %s %s %s (peringkat %d dari %d bidang; kontribusi %s)',
                    $faktor['kode'],
                    $faktor['label'],
                    $this->angka($faktor['nilai']),
                    $faktor['satuan'],
                    $faktor['peringkat'],
                    $jumlahBidang,
                    $this->angka($faktor['kontribusi'], 4),
                );
            })->implode(' dan ');

            $pembuka = $item->peringkat === 1
                ? sprintf('%s menjadi bidang dengan kinerja terbaik pada TW %d %d.', $item->nama_bidang, $periode->triwulan, $periode->tahun)
                : sprintf('%s berada pada peringkat %d pada TW %d %d.', $item->nama_bidang, $item->peringkat, $periode->triwulan, $periode->tahun);

            $catatan = sprintf(
                '%s Bidang ini memperoleh skor SAW %s dan berada pada peringkat %d dari %d bidang. Faktor yang paling mendukung hasil tersebut adalah %s. Nilai lainnya: ketepatan pencapaian target fisik %s poin, deviasi fisik dan anggaran %s%%, serta serapan anggaran %s%%.',
                $pembuka,
                $this->angka($item->skor_akhir, 6),
                $item->peringkat,
                $jumlahBidang,
                $faktorUtama,
                $this->angka($item->nilai_c2),
                $this->angka($item->nilai_c3),
                $this->angka($item->nilai_c4),
            );

            $item->update(['catatan_otomatis' => $catatan]);
        }
    }

    private function nilaiBidang(string $namaBidang, int $tahun, int $bulanAkhir, Carbon $tanggalAkhir): ?array
    {
        $kegiatan = Kegiatan::query()
            ->where('tahun', $tahun)
            ->where('bidang', $namaBidang)
            ->with([
                'realisasiFisik' => fn ($query) => $query
                    ->where('bulan', '<=', $bulanAkhir)
                    ->whereNotNull('dilaporkan_pada')
                    ->where('dilaporkan_pada', '<=', $tanggalAkhir->copy()->endOfDay())
                    ->orderBy('dilaporkan_pada')->orderBy('id'),
                'realisasiAnggaran' => fn ($query) => $query
                    ->where('bulan', '<=', $bulanAkhir)
                    ->whereNotNull('dilaporkan_pada')
                    ->where('dilaporkan_pada', '<=', $tanggalAkhir->copy()->endOfDay()),
            ])
            ->get();

        if ($kegiatan->isEmpty()) {
            return null;
        }

        // Ketetapan pengguna: agregasi dilakukan dari jumlah seluruh target dan
        // jumlah seluruh realisasi seksi, meskipun satuan kegiatan berbeda.
        $totalTarget = (float) $kegiatan->sum('target');
        $totalFisik = (float) $kegiatan->sum(fn (Kegiatan $item) => $item->realisasiFisik->sum('nilai'));
        $totalPagu = (float) $kegiatan->sum('pagu_anggaran');
        $totalAnggaran = (float) $kegiatan->sum(fn (Kegiatan $item) => $item->realisasiAnggaran->sum('nilai'));
        $c1 = $totalTarget > 0 ? ($totalFisik / $totalTarget) * 100 : 0.0;
        $c4 = $totalPagu > 0 ? ($totalAnggaran / $totalPagu) * 100 : 0.0;

        return [
            'nama_bidang' => $namaBidang,
            'nilai_c1' => round($c1, 4),
            'nilai_c2' => $this->nilaiKetepatanWaktu($kegiatan, $totalTarget, $bulanAkhir, $tanggalAkhir),
            'nilai_c3' => round(abs($c1 - $c4), 4),
            'nilai_c4' => round($c4, 4),
        ];
    }

    private function nilaiKetepatanWaktu(Collection $kegiatan, float $totalTarget, int $bulanAkhir, Carbon $tanggalAkhir): int
    {
        if ($totalTarget <= 0) {
            return 1;
        }

        $triwulan = (int) ceil($bulanAkhir / 3);
        $ambangTarget = $totalTarget * ($triwulan * 0.25);
        $ambangSebelumnya = $totalTarget * (($triwulan - 1) * 0.25);
        $laporanFisik = $kegiatan->flatMap(fn (Kegiatan $item) => $item->realisasiFisik)
            ->sortBy(fn ($item) => $item->dilaporkan_pada->getTimestamp() . '-' . $item->id)
            ->values();

        $akumulasi = 0.0;
        foreach ($laporanFisik as $laporan) {
            $akumulasi += (float) $laporan->nilai;
            if ($akumulasi >= $ambangTarget) {
                $bulanKe = ((int) $laporan->dilaporkan_pada->month - (($triwulan - 1) * 3));
                return match (true) {
                    $bulanKe <= 1 => 5,
                    $bulanKe === 2 => 4,
                    default => 3,
                };
            }
        }

        // Pada akhir periode, kegiatan yang belum mencapai target tetapi sudah
        // melampaui target kumulatif periode sebelumnya memperoleh poin 2.
        return $akumulasi > $ambangSebelumnya ? 2 : 1;
    }

    private function tanggalAkhir(int $tahun, int $triwulan): Carbon
    {
        return Carbon::create($tahun, $triwulan * 3, 1, 0, 0, 0, 'Asia/Makassar')->endOfMonth();
    }

    private function kategori(float $skor): string
    {
        return match (true) {
            $skor >= 0.80 => 'Sangat Baik',
            $skor >= 0.65 => 'Baik',
            $skor >= 0.50 => 'Cukup',
            $skor >= 0.35 => 'Perlu Perhatian',
            default => 'Prioritas Tindak Lanjut',
        };
    }

    private function angka(float $angka, int $desimal = 2): string
    {
        return number_format($angka, $desimal, ',', '.');
    }
}
