import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/constants/app_constants.dart';
import '../../core/theme/app_theme.dart';
import '../../models/spk_model.dart';
import '../../providers/spk_provider.dart';
import '../../widgets/custom_drawer.dart';

class SpkRankingScreen extends StatefulWidget {
  const SpkRankingScreen({super.key});

  @override
  State<SpkRankingScreen> createState() => _SpkRankingScreenState();
}

class _SpkRankingScreenState extends State<SpkRankingScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<SpkProvider>().load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final spk = context.watch<SpkProvider>();
    return Scaffold(
      appBar: AppBar(title: const Text(AppStrings.spk)),
      drawer: const CustomDrawer(),
      body: spk.isLoading && spk.periode == null
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: () => spk.load(
                tahun: spk.periode?.tahun,
                triwulan: spk.periode?.triwulan,
              ),
              child: ListView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(16),
                children: [
                  const _InfoBanner(),
                  const SizedBox(height: 16),
                  if (spk.periodeTersedia.isNotEmpty)
                    _PeriodePicker(
                      current: spk.periode,
                      periods: spk.periodeTersedia,
                      onSelected: (periode) => spk.load(
                        tahun: periode.tahun,
                        triwulan: periode.triwulan,
                      ),
                    ),
                  if (spk.error != null) ...[
                    const SizedBox(height: 40),
                    _EmptyState(
                      icon: Icons.cloud_off_rounded,
                      title: 'Data tidak dapat dimuat',
                      message: spk.error!,
                    ),
                  ] else if (spk.periode == null) ...[
                    const SizedBox(height: 40),
                    _EmptyState(
                      icon: Icons.schedule_rounded,
                      title: 'Belum ada hasil SPK',
                      message: spk.message ??
                          'Hasil akan tersedia otomatis setelah triwulan selesai.',
                    ),
                  ] else ...[
                    const SizedBox(height: 18),
                    _PeriodHeader(periode: spk.periode!),
                    const SizedBox(height: 12),
                    if (spk.hasil.isNotEmpty &&
                        (spk.hasil.first.catatanOtomatis?.trim().isNotEmpty ??
                            false))
                      _CatatanTerbaik(hasil: spk.hasil.first),
                    const SizedBox(height: 12),
                    const Text(
                      'Urutan peringkat menunjukkan kinerja tertinggi. Ketuk kartu untuk melihat rincian nilai.',
                      style: TextStyle(
                        fontSize: 12,
                        height: 1.45,
                        color: AppColors.textMuted,
                      ),
                    ),
                    const SizedBox(height: 12),
                    ...spk.hasil.map((hasil) => Padding(
                          padding: const EdgeInsets.only(bottom: 10),
                          child: _HasilCard(
                            hasil: hasil,
                            onTap: () => _showDetail(context, hasil),
                          ),
                        )),
                  ],
                  const SizedBox(height: 20),
                ],
              ),
            ),
    );
  }

  void _showDetail(BuildContext context, SpkHasilModel hasil) {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _DetailSheet(hasil: hasil),
    );
  }
}

class _InfoBanner extends StatelessWidget {
  const _InfoBanner();

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.primaryLight,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AppColors.primary.withOpacity(0.18)),
        ),
        child: const Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(Icons.verified_rounded, color: AppColors.primary, size: 21),
            SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Hasil resmi periode selesai',
                      style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                          color: AppColors.primaryDark)),
                  SizedBox(height: 3),
                  Text(
                    'Ranking dihitung otomatis setelah akhir triwulan. Periode yang masih berjalan tidak ditampilkan.',
                    style: TextStyle(
                      fontSize: 12,
                      height: 1.4,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
}

class _PeriodePicker extends StatelessWidget {
  final SpkPeriodeModel? current;
  final List<SpkPeriodeModel> periods;
  final ValueChanged<SpkPeriodeModel> onSelected;

  const _PeriodePicker({
    required this.current,
    required this.periods,
    required this.onSelected,
  });

  @override
  Widget build(BuildContext context) => DropdownButtonFormField<int>(
        value: current?.id,
        isExpanded: true,
        decoration: const InputDecoration(
          labelText: 'Periode penilaian',
          prefixIcon: Icon(Icons.calendar_month_rounded),
        ),
        items: periods
            .map((periode) => DropdownMenuItem<int>(
                  value: periode.id,
                  child:
                      Text('Triwulan ${periode.triwulan} · ${periode.tahun}'),
                ))
            .toList(),
        onChanged: (id) {
          for (final item in periods) {
            if (item.id == id) {
              onSelected(item);
              break;
            }
          }
        },
      );
}

class _PeriodHeader extends StatelessWidget {
  final SpkPeriodeModel periode;
  const _PeriodHeader({required this.periode});

  @override
  Widget build(BuildContext context) => Row(
        children: [
          Expanded(
            child: Text(
              'Peringkat TW ${periode.triwulan} ${periode.tahun}',
              style: TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.w700,
                color: AppTheme.textPrimaryOf(context),
              ),
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
            decoration: BoxDecoration(
              color: AppColors.successLight,
              borderRadius: BorderRadius.circular(20),
            ),
            child: const Text('Final',
                style: TextStyle(
                    color: AppColors.success,
                    fontSize: 11,
                    fontWeight: FontWeight.w700)),
          ),
        ],
      );
}

class _HasilCard extends StatelessWidget {
  final SpkHasilModel hasil;
  final VoidCallback onTap;
  const _HasilCard({required this.hasil, required this.onTap});

  Color get _categoryColor {
    if (hasil.kategori == 'Sangat Baik' || hasil.kategori == 'Baik') {
      return AppColors.success;
    }
    if (hasil.kategori == 'Cukup') return AppColors.warning;
    return AppColors.danger;
  }

  @override
  Widget build(BuildContext context) => Material(
        color: AppTheme.surfaceOf(context),
        borderRadius: BorderRadius.circular(12),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(12),
          child: Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppTheme.borderOf(context), width: 0.7),
            ),
            child: Row(
              children: [
                Container(
                  width: 42,
                  height: 42,
                  alignment: Alignment.center,
                  decoration: BoxDecoration(
                    color: _categoryColor.withOpacity(0.12),
                    shape: BoxShape.circle,
                  ),
                  child: Text('#${hasil.peringkat}',
                      style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                          color: _categoryColor)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(hasil.bidang,
                          style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.textPrimaryOf(context))),
                      const SizedBox(height: 4),
                      Text(hasil.kategori,
                          style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: _categoryColor)),
                    ],
                  ),
                ),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    Text(hasil.skor.toStringAsFixed(4),
                        style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.textPrimaryOf(context))),
                    const SizedBox(height: 2),
                    const Text('Skor SAW',
                        style: TextStyle(
                            fontSize: 10, color: AppColors.textMuted)),
                  ],
                ),
              ],
            ),
          ),
        ),
      );
}

class _CatatanTerbaik extends StatelessWidget {
  final SpkHasilModel hasil;
  const _CatatanTerbaik({required this.hasil});

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: AppColors.warningLight,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: AppColors.warning.withOpacity(.22)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Row(
              children: [
                Icon(Icons.emoji_events_rounded,
                    color: AppColors.warning, size: 20),
                SizedBox(width: 8),
                Text('Mengapa terbaik?',
                    style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w800,
                        color: AppColors.textPrimary)),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              hasil.catatanOtomatis!,
              style: const TextStyle(
                fontSize: 12,
                height: 1.48,
                color: AppColors.textSecondary,
              ),
            ),
          ],
        ),
      );
}

class _DetailSheet extends StatelessWidget {
  final SpkHasilModel hasil;
  const _DetailSheet({required this.hasil});

  @override
  Widget build(BuildContext context) => Container(
        constraints:
            BoxConstraints(maxHeight: MediaQuery.of(context).size.height * .82),
        decoration: BoxDecoration(
          color: AppTheme.surfaceOf(context),
          borderRadius: const BorderRadius.vertical(top: Radius.circular(22)),
        ),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
          children: [
            Center(
              child: Container(
                width: 38,
                height: 4,
                decoration: BoxDecoration(
                  color: AppColors.borderMid,
                  borderRadius: BorderRadius.circular(3),
                ),
              ),
            ),
            const SizedBox(height: 18),
            Text(hasil.bidang,
                style: TextStyle(
                    fontSize: 19,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.textPrimaryOf(context))),
            const SizedBox(height: 4),
            Text('Peringkat ${hasil.peringkat} · ${hasil.kategori}',
                style:
                    const TextStyle(fontSize: 13, color: AppColors.textMuted)),
            if (hasil.catatanOtomatis?.trim().isNotEmpty ?? false) ...[
              const SizedBox(height: 16),
              const Text('Dasar penilaian',
                  style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800)),
              const SizedBox(height: 7),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.primaryLight,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  hasil.catatanOtomatis!,
                  style: const TextStyle(
                    fontSize: 12,
                    height: 1.48,
                    color: AppColors.textSecondary,
                  ),
                ),
              ),
            ],
            const SizedBox(height: 18),
            _MetricRow('C1', 'Capaian realisasi fisik', hasil.c1, '35%', '%'),
            _MetricRow('C2', 'Ketepatan pencapaian target fisik', hasil.c2,
                '30%', 'poin'),
            _MetricRow(
                'C3', 'Deviasi fisik dan anggaran', hasil.c3, '20%', '%'),
            _MetricRow(
                'C4', 'Capaian realisasi anggaran', hasil.c4, '15%', '%'),
            const Divider(height: 28),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text('Skor akhir SAW',
                    style:
                        TextStyle(fontSize: 14, fontWeight: FontWeight.w700)),
                Text(hasil.skor.toStringAsFixed(6),
                    style: const TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                        color: AppColors.primary)),
              ],
            ),
            const SizedBox(height: 12),
            const Text(
              'C1, C2, dan C4 dinilai sebagai benefit. C3 dinilai sebagai cost; deviasi yang lebih kecil menghasilkan nilai lebih baik.',
              style: TextStyle(
                  fontSize: 11.5, height: 1.45, color: AppColors.textMuted),
            ),
          ],
        ),
      );
}

class _MetricRow extends StatelessWidget {
  final String code;
  final String title;
  final double value;
  final String weight;
  final String suffix;
  const _MetricRow(this.code, this.title, this.value, this.weight, this.suffix);

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: AppColors.primaryLight,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(code,
                  style: const TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 12,
                      color: AppColors.primary)),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title,
                      style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.textPrimaryOf(context))),
                  Text('Bobot $weight',
                      style: const TextStyle(
                          fontSize: 11, color: AppColors.textMuted)),
                ],
              ),
            ),
            Text('${value.toStringAsFixed(2)} $suffix',
                style:
                    const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
          ],
        ),
      );
}

class _EmptyState extends StatelessWidget {
  final IconData icon;
  final String title;
  final String message;
  const _EmptyState(
      {required this.icon, required this.title, required this.message});

  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 28),
          child: Column(
            children: [
              Icon(icon, size: 48, color: AppColors.textHint),
              const SizedBox(height: 12),
              Text(title,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimaryOf(context))),
              const SizedBox(height: 6),
              Text(message,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                      fontSize: 12, height: 1.45, color: AppColors.textMuted)),
            ],
          ),
        ),
      );
}
