class SpkPeriodeModel {
  final int id;
  final int tahun;
  final int triwulan;
  final String tanggalAkhir;
  final String? dihitungPada;

  const SpkPeriodeModel({
    required this.id,
    required this.tahun,
    required this.triwulan,
    required this.tanggalAkhir,
    this.dihitungPada,
  });

  factory SpkPeriodeModel.fromJson(Map<String, dynamic> json) =>
      SpkPeriodeModel(
        id: _integer(json['id']),
        tahun: _integer(json['tahun']),
        triwulan: _integer(json['triwulan']),
        tanggalAkhir: json['tanggal_akhir']?.toString() ?? '',
        dihitungPada: json['dihitung_pada']?.toString(),
      );
}

class SpkHasilModel {
  final String bidang;
  final int peringkat;
  final String kategori;
  final double c1;
  final double c2;
  final double c3;
  final double c4;
  final double n1;
  final double n2;
  final double n3;
  final double n4;
  final double skor;
  final String? catatanOtomatis;

  const SpkHasilModel({
    required this.bidang,
    required this.peringkat,
    required this.kategori,
    required this.c1,
    required this.c2,
    required this.c3,
    required this.c4,
    required this.n1,
    required this.n2,
    required this.n3,
    required this.n4,
    required this.skor,
    this.catatanOtomatis,
  });

  factory SpkHasilModel.fromJson(Map<String, dynamic> json) => SpkHasilModel(
        bidang: json['nama_bidang']?.toString() ?? '-',
        peringkat: _integer(json['peringkat']),
        kategori: json['kategori']?.toString() ?? '-',
        c1: _decimal(json['nilai_c1']),
        c2: _decimal(json['nilai_c2']),
        c3: _decimal(json['nilai_c3']),
        c4: _decimal(json['nilai_c4']),
        n1: _decimal(json['normalisasi_c1']),
        n2: _decimal(json['normalisasi_c2']),
        n3: _decimal(json['normalisasi_c3']),
        n4: _decimal(json['normalisasi_c4']),
        skor: _decimal(json['skor_akhir']),
        catatanOtomatis: json['catatan_otomatis']?.toString(),
      );
}

double _decimal(dynamic value) => value is num
    ? value.toDouble()
    : double.tryParse(value?.toString() ?? '') ?? 0;

int _integer(dynamic value) =>
    value is int ? value : int.tryParse(value?.toString() ?? '') ?? 0;
