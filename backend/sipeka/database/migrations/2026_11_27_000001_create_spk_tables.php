<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spk_periode', function (Blueprint $table) {
            $table->id();
            $table->year('tahun');
            $table->unsignedTinyInteger('triwulan');
            $table->date('tanggal_akhir');
            $table->timestamp('dihitung_pada');
            $table->timestamps();

            $table->unique(['tahun', 'triwulan']);
        });

        Schema::create('spk_hasil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spk_periode_id')->constrained('spk_periode')->cascadeOnDelete();
            $table->foreignId('bidang_id')->nullable()->constrained('bidang')->nullOnDelete();
            $table->string('nama_bidang', 100);

            $table->decimal('nilai_c1', 12, 4)->default(0);
            $table->decimal('nilai_c2', 8, 4)->default(0);
            $table->decimal('nilai_c3', 12, 4)->default(0);
            $table->decimal('nilai_c4', 12, 4)->default(0);
            $table->decimal('normalisasi_c1', 12, 6)->default(0);
            $table->decimal('normalisasi_c2', 12, 6)->default(0);
            $table->decimal('normalisasi_c3', 12, 6)->default(0);
            $table->decimal('normalisasi_c4', 12, 6)->default(0);
            $table->decimal('bobot_c1', 6, 4)->default(0.35);
            $table->decimal('bobot_c2', 6, 4)->default(0.30);
            $table->decimal('bobot_c3', 6, 4)->default(0.20);
            $table->decimal('bobot_c4', 6, 4)->default(0.15);
            $table->decimal('skor_akhir', 12, 6)->default(0);
            $table->unsignedInteger('peringkat');
            $table->string('kategori', 50);
            $table->timestamps();

            $table->unique(['spk_periode_id', 'nama_bidang']);
            $table->index(['spk_periode_id', 'peringkat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_hasil');
        Schema::dropIfExists('spk_periode');
    }
};
