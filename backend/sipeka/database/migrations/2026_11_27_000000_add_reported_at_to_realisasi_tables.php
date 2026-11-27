<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('realisasi_fisik', function (Blueprint $table) {
            // Null untuk data lama: periode tersebut tidak akan dinilai SPK,
            // karena waktu pelaporan aktualnya memang tidak tersedia.
            $table->timestamp('dilaporkan_pada')->nullable()->after('nilai')->index();
        });

        Schema::table('realisasi_anggaran', function (Blueprint $table) {
            $table->timestamp('dilaporkan_pada')->nullable()->after('nilai')->index();
        });
    }

    public function down(): void
    {
        Schema::table('realisasi_anggaran', function (Blueprint $table) {
            $table->dropIndex(['dilaporkan_pada']);
            $table->dropColumn('dilaporkan_pada');
        });

        Schema::table('realisasi_fisik', function (Blueprint $table) {
            $table->dropIndex(['dilaporkan_pada']);
            $table->dropColumn('dilaporkan_pada');
        });
    }
};
