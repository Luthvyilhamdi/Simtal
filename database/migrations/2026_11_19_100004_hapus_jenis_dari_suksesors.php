<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suksesors', function (Blueprint $table) {
            $table->dropColumn('jenis');
        });
    }

    public function down(): void
    {
        Schema::table('suksesors', function (Blueprint $table) {
            $table->enum('jenis', ['promosi', 'rotasi'])->nullable()->after('periode');
        });
    }
};
