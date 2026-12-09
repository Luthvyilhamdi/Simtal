<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suksesors', function (Blueprint $table) {
            $table->dropColumn('kesiapan');
        });

        Schema::table('suksesors', function (Blueprint $table) {
            $table->enum('jenis', ['promosi', 'rotasi'])->nullable()->after('periode');
        });
    }

    public function down(): void
    {
        Schema::table('suksesors', function (Blueprint $table) {
            $table->dropColumn('jenis');
        });

        Schema::table('suksesors', function (Blueprint $table) {
            $table->enum('kesiapan', ['siap_sekarang', 'siap_1_2', 'siap_3_5'])
                ->default('siap_1_2')
                ->after('periode');
        });
    }
};
