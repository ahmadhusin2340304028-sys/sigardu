import 'package:flutter/foundation.dart';

import '../models/spk_model.dart';
import 'dio_provider.dart';

class SpkProvider extends ChangeNotifier {
  bool _isLoading = false;
  String? _error;
  String? _message;
  SpkPeriodeModel? _periode;
  List<SpkPeriodeModel> _periodeTersedia = [];
  List<SpkHasilModel> _hasil = [];

  bool get isLoading => _isLoading;
  String? get error => _error;
  String? get message => _message;
  SpkPeriodeModel? get periode => _periode;
  List<SpkPeriodeModel> get periodeTersedia =>
      List.unmodifiable(_periodeTersedia);
  List<SpkHasilModel> get hasil => List.unmodifiable(_hasil);

  Future<void> load({int? tahun, int? triwulan}) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    final response = await DioProvider().getSpkRanking(
      tahun: tahun,
      triwulan: triwulan,
    );
    if (response == null) {
      _error = 'Hasil perangkingan tidak dapat dimuat.';
    } else {
      try {
        final rawPeriode = response['periode'];
        _periode = rawPeriode is Map
            ? SpkPeriodeModel.fromJson(Map<String, dynamic>.from(rawPeriode))
            : null;
        final rawTersedia =
            response['periode_tersedia'] as List<dynamic>? ?? [];
        _periodeTersedia = rawTersedia
            .whereType<Map>()
            .map((item) =>
                SpkPeriodeModel.fromJson(Map<String, dynamic>.from(item)))
            .toList();
        final rawHasil = response['data'] as List<dynamic>? ?? [];
        _hasil = rawHasil
            .whereType<Map>()
            .map((item) =>
                SpkHasilModel.fromJson(Map<String, dynamic>.from(item)))
            .toList();
        _message = response['message']?.toString();
      } catch (_) {
        _error = 'Data perangkingan tidak dapat diproses.';
      }
    }

    _isLoading = false;
    notifyListeners();
  }
}
